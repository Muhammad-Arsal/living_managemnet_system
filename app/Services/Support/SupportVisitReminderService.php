<?php

namespace App\Services\Support;

use App\Models\Admin;
use App\Models\Staff;
use App\Repositories\Contracts\SupportSessionVisitRepositoryInterface;
use Illuminate\Support\Carbon;

class SupportVisitReminderService
{
    public function __construct(
        private readonly SupportSessionVisitRepositoryInterface $visits,
        private readonly SupportVisitMailService $mail,
    ) {}

    public function sendDue(): int
    {
        $weekStart = SupportSessionVisitService::weekStart();
        $due = $this->visits->dueTenancies($weekStart);
        $recipients = $this->recipients();
        $sent = 0;

        foreach ($due as $tenancy) {
            $alreadySent = $tenancy->support_visit_reminder_week !== null
                && $tenancy->support_visit_reminder_week->toDateString() === $weekStart->toDateString();

            if ($alreadySent) {
                continue;
            }

            foreach ($recipients as $recipient) {
                $this->mail->sendDueReminder($recipient, $tenancy);
            }

            $this->visits->markReminderWeek($tenancy, $weekStart);
            $sent++;
        }

        return $sent;
    }

    /**
     * @return list<\Illuminate\Database\Eloquent\Model>
     */
    private function recipients(): array
    {
        $staff = Staff::query()
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->get();

        $admins = Admin::query()
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->get();

        return $staff->concat($admins)->all();
    }
}
