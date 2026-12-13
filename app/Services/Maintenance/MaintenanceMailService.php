<?php

namespace App\Services\Maintenance;

use App\Contracts\PortalUser;
use App\Mail\TemplateMailable;
use App\Models\MaintenanceJob;
use App\Services\EmailTemplateService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;

class MaintenanceMailService
{
    public function __construct(
        private readonly EmailTemplateService $emailTemplateService,
    ) {}

    public function sendAssigned(Model $recipient, MaintenanceJob $job, ?Model $assigner): void
    {
        $email = $recipient->email ?? null;

        if (! is_string($email) || $email === '') {
            return;
        }

        $job->loadMissing(['property']);
        $replacements = $this->replacements($recipient, $job, $assigner);
        $rendered = $this->emailTemplateService->render(
            (string) config('maintenance.email_types.assigned'),
            $replacements,
        );

        Mail::to($email)->send(new TemplateMailable(
            $email,
            $rendered['subject'] ?? 'Maintenance '.$job->reference.' assigned to you',
            $rendered['content'] ?? $this->fallbackHtml($replacements),
        ));
    }

    /**
     * @param  array<string, string>  $r
     */
    private function fallbackHtml(array $r): string
    {
        return '<p class="email-kicker">Maintenance</p>'
            .'<p class="email-title">A job has been assigned to you</p>'
            .'<p class="email-lead">Hello '.$r['name'].', '.$r['assigner_name'].' assigned you this repair.</p>'
            .'<div class="event-card">'
            .'<p class="event-card__type">'.$r['reference'].' · '.$r['property_name'].'</p>'
            .'<table role="presentation" class="event-meta" cellpadding="0" cellspacing="0" border="0">'
            .'<tr><td class="event-meta__label">Address</td><td>'.$r['property_address'].'</td></tr>'
            .'<tr><td class="event-meta__label">Priority</td><td>'.$r['priority'].'</td></tr>'
            .'<tr><td class="event-meta__label">Issue</td><td>'.$r['description_excerpt'].'</td></tr>'
            .'</table>'
            .'</div>'
            .'<p><a class="btn" href="'.$r['job_url'].'">Open the job</a></p>';
    }

    /**
     * @return array<string, string>
     */
    private function replacements(Model $recipient, MaintenanceJob $job, ?Model $assigner): array
    {
        $property = $job->property;

        return [
            'name' => e((string) ($recipient->name ?? '')),
            'assigner_name' => e((string) ($assigner->name ?? 'A colleague')),
            'reference' => e((string) $job->reference),
            'property_name' => e((string) ($property->name ?? '')),
            'property_address' => e($property?->formattedAddress() ?? ''),
            'priority' => e($job->priority->label()),
            'description_excerpt' => e(mb_strimwidth(trim(strip_tags((string) $job->description)), 0, 240, '…')),
            'job_url' => e($this->jobUrl($recipient, $job)),
        ];
    }

    private function jobUrl(Model $recipient, MaintenanceJob $job): string
    {
        $panel = $recipient instanceof PortalUser ? $recipient->portalKey() : 'admin';

        return route($panel.'.maintenance.show', [$job->property_id, $job]);
    }
}
