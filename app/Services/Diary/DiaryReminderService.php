<?php

namespace App\Services\Diary;

use App\Models\DiaryEntry;
use App\Notifications\DiaryAssignmentNotification;
use App\Repositories\Contracts\DiaryEntryRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DiaryReminderService
{
    public function __construct(
        private readonly DiaryEntryRepositoryInterface $diaryEntryRepository,
        private readonly DiaryMailService $diaryMailService,
    ) {}

    /**
     * @return int Number of entries that had reminders sent.
     */
    public function sendDue(?CarbonInterface $now = null): int
    {
        $now ??= Carbon::now();
        $sent = 0;

        foreach ($this->diaryEntryRepository->dueForReminder($now) as $entry) {
            $this->sendForEntry($entry);
            $this->diaryEntryRepository->markReminderSent($entry, $now);
            $sent++;
        }

        return $sent;
    }

    public function sendForEntry(DiaryEntry $entry): void
    {
        $creator = $entry->creator;
        $eventType = (string) ($entry->eventType?->name ?? 'Event');
        $when = $entry->start_at->format('D j M Y, H:i');

        foreach ($this->recipients($entry) as $recipient) {
            if (in_array(Notifiable::class, class_uses_recursive($recipient), true)) {
                $recipient->notify(new DiaryAssignmentNotification($entry, [
                    'event' => 'reminder',
                    'title' => 'Diary reminder',
                    'message' => $eventType.' starts at '.$when,
                    'url' => $this->diaryMailService->diaryUrl($recipient, $entry),
                ]));
            }

            $this->diaryMailService->sendReminder($recipient, $entry, $creator instanceof Model ? $creator : null);
        }
    }

    /**
     * Creator + assignees (unique).
     *
     * @return Collection<int, Model>
     */
    private function recipients(DiaryEntry $entry): Collection
    {
        $people = collect([$entry->creator])
            ->concat($entry->assignedAdmins)
            ->concat($entry->assignedStaff)
            ->filter(fn ($person) => $person instanceof Model)
            ->unique(fn (Model $person) => $person->getMorphClass().':'.$person->getKey())
            ->values();

        /** @var Collection<int, Model> $people */
        return $people;
    }
}
