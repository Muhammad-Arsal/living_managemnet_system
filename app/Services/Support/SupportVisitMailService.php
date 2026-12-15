<?php

namespace App\Services\Support;

use App\Mail\TemplateMailable;
use App\Models\Tenancy;
use App\Services\EmailTemplateService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;

class SupportVisitMailService
{
    public function __construct(
        private readonly EmailTemplateService $emailTemplateService,
    ) {}

    public function sendDueReminder(Model $recipient, Tenancy $tenancy): void
    {
        $email = $recipient->email ?? null;

        if (! is_string($email) || $email === '') {
            return;
        }

        $name = (string) ($recipient->name ?? 'Team');
        $tenantName = $tenancy->tenant?->full_name ?? 'Tenant';
        $propertyLabel = $tenancy->property?->name ?? 'Property';
        $location = $tenancy->locationLabel();
        $required = (int) $tenancy->visits_per_week;
        $completed = (int) ($tenancy->visits_completed_this_week ?? 0);
        $remaining = max(0, $required - $completed);
        $dashboardUrl = url('/admin');

        $replacements = [
            'name' => $name,
            'tenant_name' => $tenantName,
            'property_name' => $propertyLabel,
            'location' => $location,
            'visits_per_week' => (string) $required,
            'visits_completed' => (string) $completed,
            'visits_remaining' => (string) $remaining,
            'dashboard_url' => $dashboardUrl,
        ];

        $type = (string) config('support_visits.email_types.due');
        $fallbackSubject = 'Support visit due: '.$tenantName;
        $fallbackHtml = '<p class="email-kicker">Support visits</p>'
            .'<p class="email-title">Weekly support visit due</p>'
            .'<p class="email-lead">Hello '.e($name).', a tenant still needs support visits this week.</p>'
            .'<div class="event-card">'
            .'<p class="event-card__type">'.e($tenantName).'</p>'
            .'<table role="presentation" class="event-meta" cellpadding="0" cellspacing="0" border="0">'
            .'<tr><td class="event-meta__label">Property</td><td>'.e($propertyLabel).' ('.e($location).')</td></tr>'
            .'<tr><td class="event-meta__label">Required</td><td>'.e((string) $required).' time(s) this week</td></tr>'
            .'<tr><td class="event-meta__label">Completed</td><td>'.e((string) $completed).'</td></tr>'
            .'<tr><td class="event-meta__label">Remaining</td><td>'.e((string) $remaining).'</td></tr>'
            .'</table>'
            .'</div>'
            .'<p><a class="btn" href="'.e($dashboardUrl).'">Open dashboard</a></p>';

        $rendered = $this->emailTemplateService->render($type, $replacements);

        Mail::to($email)->send(new TemplateMailable(
            $email,
            $rendered['subject'] ?? $fallbackSubject,
            $rendered['content'] ?? $fallbackHtml,
        ));
    }
}
