<?php

namespace App\Jobs;

use App\Notifications\DiaryAssignmentNotification;
use App\Repositories\Contracts\DiaryEntryRepositoryInterface;
use App\Services\Diary\DiaryAccessService;
use App\Services\Diary\DiaryMailService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Notifications\Notifiable;

class SendDiaryAssignmentNotificationsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @param  list<int>|null  $adminIds  Limit to these assigned admins (null = every assigned admin).
     * @param  list<int>|null  $staffIds  Limit to these assigned staff (null = every assigned staff member).
     */
    public function __construct(
        public readonly int $diaryEntryId,
        public readonly ?array $adminIds = null,
        public readonly ?array $staffIds = null,
    ) {}

    public function handle(
        DiaryEntryRepositoryInterface $diaryEntryRepository,
        DiaryMailService $diaryMailService,
        DiaryAccessService $diaryAccessService,
    ): void {
        $entry = $diaryEntryRepository->findById($this->diaryEntryId);

        if ($entry === null) {
            return;
        }

        $creator = $entry->creator;
        $creatorName = (string) ($creator->name ?? 'A colleague');
        $eventType = (string) ($entry->eventType?->name ?? 'Event');
        $when = $entry->start_at->format('D j M Y, H:i');

        $recipients = $entry->assignedAdmins
            ->filter(fn (Model $admin) => $this->adminIds === null || in_array((int) $admin->getKey(), $this->adminIds, true))
            ->concat($entry->assignedStaff
                ->filter(fn (Model $staff) => $this->staffIds === null || in_array((int) $staff->getKey(), $this->staffIds, true)));

        foreach ($recipients as $recipient) {
            if ($diaryAccessService->isCreator($recipient, $entry)) {
                continue;
            }

            if (in_array(Notifiable::class, class_uses_recursive($recipient), true)) {
                $recipient->notify(new DiaryAssignmentNotification($entry, [
                    'event' => 'assigned',
                    'title' => 'Diary event assigned to you',
                    'message' => $creatorName.' added you to '.$eventType.' on '.$when,
                    'url' => $diaryMailService->diaryUrl($recipient, $entry),
                ]));
            }

            $diaryMailService->sendAssigned($recipient, $entry, $creator);
        }
    }
}
