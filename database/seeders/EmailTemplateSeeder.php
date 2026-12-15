<?php

namespace Database\Seeders;

use App\Models\EmailTemplate;
use Illuminate\Database\Seeder;

class EmailTemplateSeeder extends Seeder
{
    public function run(): void
    {
        foreach (array_keys(config('portals', [])) as $portal) {
            foreach ($this->templatesForPortal($portal) as $data) {
                EmailTemplate::query()->updateOrCreate(
                    ['email_type' => $data['email_type']],
                    $data
                );
            }
        }

        $this->seedTicketTemplates();
        $this->seedDiaryTemplates();
        $this->seedMaintenanceTemplates();
        $this->seedSupportVisitTemplates();
    }

    /**
     * @return list<array{email_type: string, subject: string, status: bool, html_content: string}>
     */
    protected function templatesForPortal(string $portal): array
    {
        $config = config("portals.{$portal}", []);
        $label = strtolower((string) ($config['label'] ?? $portal));
        $templates = $config['templates'] ?? [];

        return [
            [
                'email_type' => $templates['welcome'],
                'subject' => 'Set your password – {{name}}',
                'status' => true,
                'html_content' => '<p>Hello {{name}},</p>'
                    .'<p>A '.$label.' account has been created for you. Please set your password by clicking the link below:</p>'
                    .'<p><a href="{{reset_link}}" style="color: #059669;">Set your password</a></p>'
                    .'<p>If you did not expect this email, you can ignore it.</p>'
                    .'<p>This link will expire in 60 minutes.</p>',
            ],
            [
                'email_type' => $templates['password_setup'],
                'subject' => 'Set your password – {{name}}',
                'status' => true,
                'html_content' => '<p>Hello {{name}},</p>'
                    .'<p>Please set a password for your '.$label.' account ({{email}}) using the link below:</p>'
                    .'<p><a href="{{reset_link}}" style="color: #059669;">Set your password</a></p>'
                    .'<p>This link will expire in 60 minutes.</p>',
            ],
            [
                'email_type' => $templates['password_reset'],
                'subject' => 'Reset your password – {{name}}',
                'status' => true,
                'html_content' => '<p>Hello {{name}},</p>'
                    .'<p>You are receiving this email because we received a password reset request for your '.$label.' account.</p>'
                    .'<p><a href="{{reset_link}}" style="color: #059669;">Reset your password</a></p>'
                    .'<p>If you did not request a password reset, you can ignore this email.</p>'
                    .'<p>This link will expire in 60 minutes.</p>',
            ],
            [
                'email_type' => $templates['email_verification'],
                'subject' => 'Verify your '.$label.' portal email address – {{name}}',
                'status' => true,
                'html_content' => '<p>Hello {{name}},</p>'
                    .'<p>Please verify your email address ({{email}}) for your '.$label.' portal account:</p>'
                    .'<p><a href="{{verification_link}}" style="color: #059669;">Verify email address</a></p>'
                    .'<p>If you did not expect this email, you can ignore it.</p>',
            ],
        ];
    }

    protected function seedTicketTemplates(): void
    {
        $templates = [
            [
                'email_type' => config('tickets.email_types.created'),
                'subject' => 'New ticket assigned: {{ticket_reference}}',
                'status' => true,
                'html_content' => '<p>Hello {{name}},</p>'
                    .'<p>{{sender_name}} created ticket <strong>{{ticket_reference}}</strong> ({{ticket_subject}}).</p>'
                    .'<p>Type: {{ticket_type}} · Priority: {{ticket_priority}}</p>'
                    .'<p>{{message_excerpt}}</p>'
                    .'<p><a href="{{ticket_url}}" style="color: #059669;">View ticket</a></p>',
            ],
            [
                'email_type' => config('tickets.email_types.replied'),
                'subject' => 'New reply on {{ticket_reference}}',
                'status' => true,
                'html_content' => '<p>Hello {{name}},</p>'
                    .'<p>{{sender_name}} replied to ticket <strong>{{ticket_reference}}</strong> ({{ticket_subject}}).</p>'
                    .'<p>{{message_excerpt}}</p>'
                    .'<p><a href="{{ticket_url}}" style="color: #059669;">View ticket</a></p>',
            ],
        ];

        foreach ($templates as $data) {
            EmailTemplate::query()->updateOrCreate(
                ['email_type' => $data['email_type']],
                $data
            );
        }
    }

    public function seedMaintenanceTemplates(): void
    {
        EmailTemplate::query()->updateOrCreate(
            ['email_type' => config('maintenance.email_types.assigned')],
            [
                'email_type' => config('maintenance.email_types.assigned'),
                'subject' => 'Maintenance {{reference}} assigned to you',
                'status' => true,
                'html_content' => '<p class="email-kicker">Maintenance</p>'
                    .'<p class="email-title">A job has been assigned to you</p>'
                    .'<p class="email-lead">Hello {{name}}, {{assigner_name}} assigned you this repair.</p>'
                    .'<div class="event-card">'
                    .'<p class="event-card__type">{{reference}} · {{property_name}}</p>'
                    .'<table role="presentation" class="event-meta" cellpadding="0" cellspacing="0" border="0">'
                    .'<tr><td class="event-meta__label">Address</td><td>{{property_address}}</td></tr>'
                    .'<tr><td class="event-meta__label">Priority</td><td>{{priority}}</td></tr>'
                    .'<tr><td class="event-meta__label">Issue</td><td>{{description_excerpt}}</td></tr>'
                    .'</table>'
                    .'</div>'
                    .'<p><a class="btn" href="{{job_url}}">Open the job</a></p>',
            ]
        );
    }

    public function seedSupportVisitTemplates(): void
    {
        EmailTemplate::query()->updateOrCreate(
            ['email_type' => config('support_visits.email_types.due')],
            [
                'email_type' => config('support_visits.email_types.due'),
                'subject' => 'Support visit due: {{tenant_name}}',
                'status' => true,
                'html_content' => '<p class="email-kicker">Support visits</p>'
                    .'<p class="email-title">Weekly support visit due</p>'
                    .'<p class="email-lead">Hello {{name}}, a tenant still needs support visits this week.</p>'
                    .'<div class="event-card">'
                    .'<p class="event-card__type">{{tenant_name}}</p>'
                    .'<table role="presentation" class="event-meta" cellpadding="0" cellspacing="0" border="0">'
                    .'<tr><td class="event-meta__label">Property</td><td>{{property_name}} ({{location}})</td></tr>'
                    .'<tr><td class="event-meta__label">Required</td><td>{{visits_per_week}} time(s) this week</td></tr>'
                    .'<tr><td class="event-meta__label">Completed</td><td>{{visits_completed}}</td></tr>'
                    .'<tr><td class="event-meta__label">Remaining</td><td>{{visits_remaining}}</td></tr>'
                    .'</table>'
                    .'</div>'
                    .'<p><a class="btn" href="{{dashboard_url}}">Open dashboard</a></p>',
            ]
        );
    }

    protected function seedDiaryTemplates(): void
    {
        $eventCard = '<div class="event-card">'
            .'<p class="event-card__type">{{event_type}}</p>'
            .'<table role="presentation" class="event-meta" cellpadding="0" cellspacing="0" border="0">'
            .'<tr><td class="event-meta__label">Starts</td><td>{{start_at}}</td></tr>'
            .'<tr><td class="event-meta__label">Ends</td><td>{{end_at}}</td></tr>'
            .'<tr><td class="event-meta__label">From</td><td>{{creator_name}}</td></tr>'
            .'</table>'
            .'{{note_block}}'
            .'</div>';

        EmailTemplate::query()->updateOrCreate(
            ['email_type' => config('diary.email_types.assigned')],
            [
                'email_type' => config('diary.email_types.assigned'),
                'subject' => 'Diary: {{event_type}} on {{start_at}}',
                'status' => true,
                'html_content' => '<p class="email-kicker">Diary assignment</p>'
                    .'<p class="email-title">You\'re on the diary</p>'
                    .'<p class="email-lead">Hello {{name}}, {{creator_name}} added you to this event.</p>'
                    .$eventCard
                    .'<p><a class="btn" href="{{diary_url}}">Open in diary</a></p>',
            ]
        );

        EmailTemplate::query()->updateOrCreate(
            ['email_type' => config('diary.email_types.reminder')],
            [
                'email_type' => config('diary.email_types.reminder'),
                'subject' => 'Reminder: {{event_type}} at {{start_at}}',
                'status' => true,
                'html_content' => '<p class="email-kicker">Diary reminder</p>'
                    .'<p class="email-title">Upcoming event</p>'
                    .'<p class="email-lead">Hello {{name}}, this is your reminder for the event below.</p>'
                    .$eventCard
                    .'<p><a class="btn" href="{{diary_url}}">Open in diary</a></p>',
            ]
        );
    }
}
