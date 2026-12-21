<?php

namespace App\Services\Diary;

use App\Enums\DiaryCalendarMode;
use App\Enums\DiaryEditScope;
use App\Enums\DiaryNotificationPreference;
use App\Enums\DiaryRecurrenceFrequency;
use App\Jobs\SendDiaryAssignmentNotificationsJob;
use App\Models\Admin;
use App\Models\DiaryEntry;
use App\Models\Staff;
use App\Repositories\Contracts\AdminRepositoryInterface;
use App\Repositories\Contracts\DiaryEntryRepositoryInterface;
use App\Repositories\Contracts\EventTypeRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DiaryService
{
    public function __construct(
        private readonly DiaryEntryRepositoryInterface $diaryEntryRepository,
        private readonly EventTypeRepositoryInterface $eventTypeRepository,
        private readonly AdminRepositoryInterface $adminRepository,
        private readonly StaffRepositoryInterface $staffRepository,
        private readonly DiaryRecurrenceService $recurrenceService,
        private readonly DiaryAccessService $diaryAccessService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function formOptions(): array
    {
        return [
            'eventTypes' => $this->eventTypeRepository->listActive(),
            'admins' => $this->adminRepository->listActive(),
            'staffMembers' => $this->staffRepository->listActive(),
            'notificationOptions' => DiaryNotificationPreference::options(),
            'frequencyOptions' => DiaryRecurrenceFrequency::options(),
        ];
    }

    /**
     * FullCalendar event objects. Datetimes are wall-clock strings without an offset.
     *
     * @return list<array<string, mixed>>
     */
    public function calendarEvents(Model $viewer, DiaryCalendarMode $mode, ?string $start, ?string $end): array
    {
        $rangeStart = $start !== null ? $this->wallClock($start) : now()->startOfWeek();
        $rangeEnd = $end !== null ? $this->wallClock($end) : $rangeStart->copy()->addWeek();

        return $this->diaryEntryRepository
            ->visibleTo($viewer, $mode, $rangeStart, $rangeEnd)
            ->map(fn (DiaryEntry $entry) => $this->toCalendarEvent($entry, $viewer))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function details(DiaryEntry $entry, bool $canUpdate, bool $canDelete): array
    {
        $entry = $this->diaryEntryRepository->loadDetails($entry);
        $eventType = $entry->eventType;

        return [
            'id' => $entry->id,
            'event_type_id' => $entry->event_type_id,
            'event_type' => [
                'id' => $eventType?->id,
                'name' => $eventType?->name,
                'is_active' => (bool) $eventType?->is_active,
            ],
            'start_at' => $entry->start_at->format('Y-m-d\TH:i'),
            'end_at' => $entry->end_at->format('Y-m-d\TH:i'),
            'note' => $entry->note,
            'is_private' => $entry->is_private,
            'notification' => $entry->notification?->value ?? DiaryNotificationPreference::None->value,
            'is_recurring' => $entry->is_recurring,
            'recurrence_frequency' => $entry->recurrence_frequency?->value,
            'repeat_until' => $entry->repeat_until?->toDateString(),
            'in_series' => $entry->series_uuid !== null,
            'is_exception' => $entry->is_exception,
            'assigned_admin_ids' => $entry->assignedAdmins->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
            'assigned_staff_ids' => $entry->assignedStaff->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
            'assigned_admins' => $entry->assignedAdmins->map(fn (Model $admin) => ['id' => $admin->getKey(), 'name' => $admin->name])->values()->all(),
            'assigned_staff' => $entry->assignedStaff->map(fn (Model $staff) => ['id' => $staff->getKey(), 'name' => $staff->name])->values()->all(),
            'creator' => [
                'name' => $entry->creator?->name,
                'panel' => $entry->creator_type,
            ],
            'can_update' => $canUpdate,
            'can_delete' => $canDelete,
        ];
    }

    public function create(Model $creator, array $data): DiaryEntry
    {
        [$adminIds, $staffIds] = $this->assigneeInput($data);

        return DB::transaction(function () use ($creator, $data, $adminIds, $staffIds) {
            $attributes = $this->entryAttributes($data) + [
                'creator_type' => $creator->getMorphClass(),
                'creator_id' => $creator->getKey(),
            ];

            $first = $this->persistOccurrences($attributes, $data, $adminIds, $staffIds);

            if ($adminIds !== [] || $staffIds !== []) {
                SendDiaryAssignmentNotificationsJob::dispatch($first->id)->afterCommit();
            }

            return $first;
        });
    }

    public function update(DiaryEntry $entry, array $data, DiaryEditScope $scope): DiaryEntry
    {
        [$adminIds, $staffIds] = $this->assigneeInput($data);
        $before = $this->diaryEntryRepository->assigneeIds($entry);
        $wantsRecurring = (bool) ($data['is_recurring'] ?? false);
        $inSeries = $entry->series_uuid !== null;

        return DB::transaction(function () use ($entry, $data, $scope, $adminIds, $staffIds, $before, $wantsRecurring, $inSeries) {
            if (($inSeries && $scope === DiaryEditScope::Series) || (! $inSeries && $wantsRecurring)) {
                $updated = $this->rebuildSeriesFrom($entry, $data, $adminIds, $staffIds);
            } else {
                $updated = $this->diaryEntryRepository->update($entry, $this->entryAttributes($data, $entry) + [
                    'is_exception' => $inSeries,
                ]);
                $this->diaryEntryRepository->syncAssignees($updated, $adminIds, $staffIds);
            }

            $newAdminIds = array_values(array_diff($adminIds, $before['admins']));
            $newStaffIds = array_values(array_diff($staffIds, $before['staff']));

            if ($newAdminIds !== [] || $newStaffIds !== []) {
                SendDiaryAssignmentNotificationsJob::dispatch($updated->id, $newAdminIds, $newStaffIds)->afterCommit();
            }

            return $updated;
        });
    }

    /**
     * @return int Number of entries removed.
     */
    public function delete(DiaryEntry $entry, DiaryEditScope $scope): int
    {
        if ($entry->series_uuid === null || $scope === DiaryEditScope::Occurrence) {
            $this->diaryEntryRepository->delete($entry);

            return 1;
        }

        return DB::transaction(function () use ($entry) {
            $this->diaryEntryRepository->truncateSeriesBefore($entry->series_uuid, $entry->start_at);

            return $this->diaryEntryRepository->deleteSeriesFrom($entry->series_uuid, $entry->start_at);
        });
    }

    /**
     * Splits the series at $entry: earlier occurrences end the day before, and
     * this + future occurrences are regenerated from the submitted data.
     *
     * @param  list<int>  $adminIds
     * @param  list<int>  $staffIds
     */
    private function rebuildSeriesFrom(DiaryEntry $entry, array $data, array $adminIds, array $staffIds): DiaryEntry
    {
        if ($entry->series_uuid !== null) {
            $this->diaryEntryRepository->truncateSeriesBefore($entry->series_uuid, $entry->start_at);
            $this->diaryEntryRepository->deleteSeriesFrom($entry->series_uuid, $entry->start_at, $entry->id);
        }

        $attributes = $this->entryAttributes($data, $entry) + [
            'creator_type' => $entry->creator_type,
            'creator_id' => $entry->creator_id,
        ];

        return $this->persistOccurrences($attributes, $data, $adminIds, $staffIds, $entry);
    }

    /**
     * Creates (or reuses $existing for) the first occurrence and materialises the rest.
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<int>  $adminIds
     * @param  list<int>  $staffIds
     */
    private function persistOccurrences(array $attributes, array $data, array $adminIds, array $staffIds, ?DiaryEntry $existing = null): DiaryEntry
    {
        if (! ($data['is_recurring'] ?? false)) {
            $single = $attributes + [
                'is_recurring' => false,
                'recurrence_frequency' => null,
                'repeat_until' => null,
                'series_uuid' => null,
                'is_exception' => false,
            ];

            $entry = $existing
                ? $this->diaryEntryRepository->update($existing, $single)
                : $this->diaryEntryRepository->create($single);

            $this->diaryEntryRepository->syncAssignees($entry, $adminIds, $staffIds);

            return $entry;
        }

        $frequency = DiaryRecurrenceFrequency::from($data['recurrence_frequency']);
        $repeatUntil = Carbon::parse($data['repeat_until'])->startOfDay();
        $seriesUuid = (string) Str::uuid();

        $occurrences = $this->recurrenceService->occurrences(
            $attributes['start_at'],
            $attributes['end_at'],
            $frequency,
            $repeatUntil,
        );

        if ($occurrences === []) {
            $occurrences = [['start' => $attributes['start_at'], 'end' => $attributes['end_at']]];
        }

        $first = null;

        foreach ($occurrences as $index => $occurrence) {
            $row = [
                ...$attributes,
                'start_at' => $occurrence['start'],
                'end_at' => $occurrence['end'],
                'is_recurring' => true,
                'recurrence_frequency' => $frequency->value,
                'repeat_until' => $repeatUntil->toDateString(),
                'series_uuid' => $seriesUuid,
                'is_exception' => false,
            ];

            $entry = ($index === 0 && $existing)
                ? $this->diaryEntryRepository->update($existing, $row)
                : $this->diaryEntryRepository->create($row);

            $this->diaryEntryRepository->syncAssignees($entry, $adminIds, $staffIds);
            $first ??= $entry;
        }

        return $first;
    }

    /**
     * @return array<string, mixed>
     */
    private function entryAttributes(array $data, ?DiaryEntry $existing = null): array
    {
        $note = isset($data['note']) ? trim((string) $data['note']) : '';
        $notification = DiaryNotificationPreference::tryFrom((string) ($data['notification'] ?? DiaryNotificationPreference::None->value))
            ?? DiaryNotificationPreference::None;
        $startAt = Carbon::parse($data['start_at']);
        $remindAt = $notification->remindAt($startAt);

        $attributes = [
            'event_type_id' => (int) $data['event_type_id'],
            'start_at' => $startAt,
            'end_at' => Carbon::parse($data['end_at']),
            'note' => $note !== '' ? $note : null,
            'is_private' => (bool) ($data['is_private'] ?? false),
            'notification' => $notification->value,
            'remind_at' => $remindAt,
        ];

        if ($existing === null || ! $this->sameMoment($existing->remind_at, $remindAt)) {
            $attributes['reminder_sent_at'] = null;
        }

        return $attributes;
    }

    private function sameMoment(?Carbon $left, mixed $right): bool
    {
        if ($left === null && $right === null) {
            return true;
        }

        if ($left === null || $right === null) {
            return false;
        }

        return $left->equalTo(Carbon::parse($right));
    }

    /**
     * @return array{0: list<int>, 1: list<int>}
     */
    private function assigneeInput(array $data): array
    {
        $normalise = fn (mixed $ids): array => array_values(array_unique(array_map('intval', array_filter((array) $ids))));

        return [
            $normalise($data['assigned_admin_ids'] ?? []),
            $normalise($data['assigned_staff_ids'] ?? []),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function toCalendarEvent(DiaryEntry $entry, Model $viewer): array
    {
        $eventTypeName = $entry->eventType?->name ?? 'Event';
        $note = trim((string) $entry->note);
        $notePreview = $note !== '' ? Str::limit(Str::before($note, "\n"), 160) : null;
        $color = $this->calendarColorFor($entry);

        return [
            'id' => (string) $entry->id,
            // Prefer the note so it is visible on the chip without opening the modal.
            'title' => $notePreview ?: $eventTypeName,
            'start' => $entry->start_at->format('Y-m-d\TH:i:s'),
            'end' => $entry->end_at->format('Y-m-d\TH:i:s'),
            'backgroundColor' => $color,
            'borderColor' => $color,
            'textColor' => $this->readableTextColor($color),
            'extendedProps' => [
                'event_type_id' => $entry->event_type_id,
                'event_type' => $eventTypeName,
                'note' => $notePreview,
                'is_private' => $entry->is_private,
                'in_series' => $entry->series_uuid !== null,
                'creator_name' => $entry->creator?->name,
                'is_own' => $this->diaryAccessService->isCreator($viewer, $entry),
                'can_edit' => $this->diaryAccessService->canMutateVisible($viewer, $entry),
            ],
        ];
    }

    /**
     * Diary colours follow the creator. Staff-created events keep the staff colour;
     * admin-created events use the admin colour. Assigned staff are only a fallback.
     */
    private function calendarColorFor(DiaryEntry $entry): string
    {
        $creator = $entry->creator;

        if ($creator instanceof Admin || $creator instanceof Staff) {
            return $this->diaryColorFor($creator);
        }

        $entry->loadMissing('assignedStaff.profile');
        $staff = $entry->assignedStaff->first();

        if ($staff instanceof Staff) {
            return $this->diaryColorFor($staff);
        }

        return '#64748B';
    }

    private function diaryColorFor(Admin|Staff $person): string
    {
        $person->loadMissing('profile');
        $color = strtoupper(trim((string) ($person->profile?->diary_color ?? '')));

        if (preg_match('/^#[0-9A-F]{6}$/', $color) === 1) {
            return $color;
        }

        return $this->defaultDiaryColor((int) $person->getKey());
    }

    private function defaultDiaryColor(int $personId): string
    {
        $palette = [
            '#2563EB',
            '#0EA5E9',
            '#10B981',
            '#F59E0B',
            '#EF4444',
            '#8B5CF6',
            '#EC4899',
            '#14B8A6',
        ];

        return $palette[($personId - 1) % count($palette)];
    }

    private function readableTextColor(string $hex): string
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) !== 6 || ! ctype_xdigit($hex)) {
            return '#FFFFFF';
        }

        $channel = function (string $pair): float {
            $value = hexdec($pair) / 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        };

        $luminance = 0.2126 * $channel(substr($hex, 0, 2))
            + 0.7152 * $channel(substr($hex, 2, 2))
            + 0.0722 * $channel(substr($hex, 4, 2));

        return $luminance > 0.45 ? '#1F2937' : '#FFFFFF';
    }

    /**
     * FullCalendar sends range bounds with the browser offset; the diary stores wall-clock times.
     */
    private function wallClock(string $value): Carbon
    {
        $withoutOffset = preg_replace('/(Z|[+-]\d{2}:?\d{2})$/', '', trim($value)) ?? $value;

        return Carbon::parse($withoutOffset);
    }
}
