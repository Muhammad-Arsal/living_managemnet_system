<?php

namespace App\Notifications;

use App\Models\DiaryEntry;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DiaryAssignmentNotification extends Notification
{
    use Queueable;

    /**
     * @param  array{title: string, message: string, url: string, event: string}  $payload
     */
    public function __construct(
        public DiaryEntry $entry,
        public array $payload,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'diary_entry_id' => $this->entry->id,
            'event' => $this->payload['event'],
            'title' => $this->payload['title'],
            'message' => $this->payload['message'],
            'url' => $this->payload['url'],
        ];
    }
}
