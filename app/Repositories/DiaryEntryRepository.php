<?php

namespace App\Repositories;

use App\Enums\DiaryCalendarMode;
use App\Models\Admin;
use App\Models\DiaryEntry;
use App\Models\Staff;
use App\Repositories\Contracts\DiaryEntryRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class DiaryEntryRepository implements DiaryEntryRepositoryInterface
{
    private const DETAIL_RELATIONS = [
        'eventType',
        'creator.profile',
        'assignedAdmins:id,name,email',
        'assignedStaff.profile',
    ];

    public function visibleTo(Model $viewer, DiaryCalendarMode $mode, CarbonInterface $start, CarbonInterface $end): Collection
    {
        return $this->visibleQuery($viewer, $mode)
            ->where('start_at', '<', $end)
            ->where('end_at', '>=', $start)
            ->with(self::DETAIL_RELATIONS)
            ->orderBy('start_at')
            ->get();
    }

    public function isVisibleTo(DiaryEntry $entry, Model $viewer): bool
    {
        return $this->visibleQuery($viewer, DiaryCalendarMode::Branch)
            ->whereKey($entry->getKey())
            ->exists();
    }

    public function findById(int $id): ?DiaryEntry
    {
        return DiaryEntry::query()->with(self::DETAIL_RELATIONS)->find($id);
    }

    public function loadDetails(DiaryEntry $entry): DiaryEntry
    {
        return $entry->load(self::DETAIL_RELATIONS);
    }

    public function create(array $data): DiaryEntry
    {
        return DiaryEntry::query()->create($data);
    }

    public function update(DiaryEntry $entry, array $data): DiaryEntry
    {
        $entry->update($data);

        return $entry->refresh();
    }

    public function delete(DiaryEntry $entry): void
    {
        $entry->delete();
    }

    public function syncAssignees(DiaryEntry $entry, array $adminIds, array $staffIds): void
    {
        $entry->assignedAdmins()->sync(array_values(array_unique(array_map('intval', $adminIds))));
        $entry->assignedStaff()->sync(array_values(array_unique(array_map('intval', $staffIds))));
    }

    public function assigneeIds(DiaryEntry $entry): array
    {
        return [
            'admins' => $entry->assignedAdmins()->pluck('admins.id')->map(fn ($id) => (int) $id)->all(),
            'staff' => $entry->assignedStaff()->pluck('staff.id')->map(fn ($id) => (int) $id)->all(),
        ];
    }

    public function deleteSeriesFrom(string $seriesUuid, CarbonInterface $from, ?int $exceptId = null): int
    {
        $entries = DiaryEntry::query()
            ->where('series_uuid', $seriesUuid)
            ->where('start_at', '>=', $from)
            ->when($exceptId !== null, fn (Builder $query) => $query->whereKeyNot($exceptId))
            ->get();

        $entries->each(fn (DiaryEntry $entry) => $entry->delete());

        return $entries->count();
    }

    public function truncateSeriesBefore(string $seriesUuid, CarbonInterface $before): void
    {
        $repeatUntil = $before->copy()->subDay()->toDateString();

        DiaryEntry::query()
            ->where('series_uuid', $seriesUuid)
            ->where('start_at', '<', $before)
            ->get()
            ->each(fn (DiaryEntry $entry) => $entry->update(['repeat_until' => $repeatUntil]));
    }

    public function dueForReminder(CarbonInterface $now): Collection
    {
        return DiaryEntry::query()
            ->whereNotNull('remind_at')
            ->whereNull('reminder_sent_at')
            ->where('remind_at', '<=', $now)
            ->where('end_at', '>=', $now)
            ->with(self::DETAIL_RELATIONS)
            ->orderBy('remind_at')
            ->get();
    }

    public function markReminderSent(DiaryEntry $entry, CarbonInterface $sentAt): void
    {
        $entry->update(['reminder_sent_at' => $sentAt]);
    }

    /**
     * Visibility matrix (server-side):
     * - Private: creator only (assignees still get create emails, but cannot see the entry).
     * - Non-private Staff-created: Admins + creator + explicitly assigned users.
     * - Non-private Admin-created: Admins; Staff only if explicitly assigned.
     * Personal mode further limits to own + assigned (non-private) entries.
     * Branch (Admin) adds every non-private Admin/Staff entry.
     * Branch (Staff) matches personal — colleagues stay hidden unless assigned to a non-private entry.
     */
    private function visibleQuery(Model $viewer, DiaryCalendarMode $mode): Builder
    {
        $query = DiaryEntry::query();

        if (! $viewer instanceof Admin && ! $viewer instanceof Staff) {
            return $query->whereRaw('1 = 0');
        }

        $assignedRelation = $viewer instanceof Admin ? 'assignedAdmins' : 'assignedStaff';

        return $query->where(function (Builder $visible) use ($viewer, $mode, $assignedRelation) {
            // Always: own entries (private or not).
            $visible->where(function (Builder $own) use ($viewer) {
                $own->where('creator_type', $viewer->getMorphClass())
                    ->where('creator_id', $viewer->getKey());
            });

            // Assigned users see non-private entries only (private = email notification, not calendar).
            $visible->orWhere(function (Builder $assignedVisible) use ($viewer, $assignedRelation) {
                $assignedVisible
                    ->where('is_private', false)
                    ->whereHas($assignedRelation, function (Builder $assigned) use ($viewer) {
                        $assigned->where($viewer->getQualifiedKeyName(), $viewer->getKey());
                    });
            });

            if ($mode === DiaryCalendarMode::Branch && $viewer instanceof Admin) {
                $visible->orWhere(function (Builder $shared) {
                    $shared->where('is_private', false)
                        ->whereIn('creator_type', [(new Admin)->getMorphClass(), (new Staff)->getMorphClass()]);
                });
            }
        });
    }
}
