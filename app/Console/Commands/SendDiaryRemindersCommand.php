<?php

namespace App\Console\Commands;

use App\Services\Diary\DiaryReminderService;
use Illuminate\Console\Command;

class SendDiaryRemindersCommand extends Command
{
    protected $signature = 'diary:send-reminders';

    protected $description = 'Send due diary event reminder emails and in-app notifications';

    public function handle(DiaryReminderService $diaryReminderService): int
    {
        $sent = $diaryReminderService->sendDue();

        $label = $sent === 1 ? 'entry' : 'entries';
        $this->info("Sent reminders for {$sent} diary {$label}.");

        return self::SUCCESS;
    }
}
