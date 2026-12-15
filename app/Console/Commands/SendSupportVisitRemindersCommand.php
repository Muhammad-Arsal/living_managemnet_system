<?php

namespace App\Console\Commands;

use App\Services\Support\SupportVisitReminderService;
use Illuminate\Console\Command;

class SendSupportVisitRemindersCommand extends Command
{
    protected $signature = 'support-visits:send-reminders';

    protected $description = 'Email staff/admins about tenants with outstanding weekly support visits';

    public function handle(SupportVisitReminderService $reminders): int
    {
        $sent = $reminders->sendDue();

        $label = $sent === 1 ? 'tenancy' : 'tenancies';
        $this->info("Sent support visit reminders for {$sent} {$label}.");

        return self::SUCCESS;
    }
}
