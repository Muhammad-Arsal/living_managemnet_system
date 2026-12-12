<?php

namespace App\Services\Diary;

use App\Contracts\PortalUser;
use App\Mail\TemplateMailable;
use App\Models\DiaryEntry;
use App\Services\EmailTemplateService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;

class DiaryMailService
{
    private const DATE_FORMAT = 'D j M Y, H:i';

    public function __construct(
        private readonly EmailTemplateService $emailTemplateService,
    ) {}

    public function sendAssigned(Model $recipient, DiaryEntry $entry, ?Model $creator): void
    {
        $this->sendTemplate(
            $recipient,
            $entry,
            $creator,
            (string) config('diary.email_types.assigned'),
            'Diary: '.$entry->eventType?->name.' on '.$entry->start_at->format(self::DATE_FORMAT),
            fn (array $r): string => $this->fallbackEventHtml(
                'Diary assignment',
                "You're on the diary",
                'Hello '.e($r['name']).', '.e($r['creator_name']).' added you to this event.',
                $r,
            ),
        );
    }

    public function sendReminder(Model $recipient, DiaryEntry $entry, ?Model $creator): void
    {
        $this->sendTemplate(
            $recipient,
            $entry,
            $creator,
            (string) config('diary.email_types.reminder'),
            'Reminder: '.$entry->eventType?->name.' at '.$entry->start_at->format(self::DATE_FORMAT),
            fn (array $r): string => $this->fallbackEventHtml(
                'Diary reminder',
                'Upcoming event',
                'Hello '.e($r['name']).', this is your reminder for the event below.',
                $r,
            ),
        );
    }

    /**
     * @param  array<string, string>  $r
     */
    private function fallbackEventHtml(string $kicker, string $title, string $lead, array $r): string
    {
        return '<p class="email-kicker">'.e($kicker).'</p>'
            .'<p class="email-title">'.e($title).'</p>'
            .'<p class="email-lead">'.$lead.'</p>'
            .'<div class="event-card">'
            .'<p class="event-card__type">'.e($r['event_type']).'</p>'
            .'<table role="presentation" class="event-meta" cellpadding="0" cellspacing="0" border="0">'
            .'<tr><td class="event-meta__label">Starts</td><td>'.e($r['start_at']).'</td></tr>'
            .'<tr><td class="event-meta__label">Ends</td><td>'.e($r['end_at']).'</td></tr>'
            .'<tr><td class="event-meta__label">From</td><td>'.e($r['creator_name']).'</td></tr>'
            .'</table>'
            .($r['note_block'] ?? '')
            .'</div>'
            .'<p><a class="btn" href="'.e($r['diary_url']).'">Open in diary</a></p>';
    }

    /**
     * @param  callable(array<string, string>): string  $fallbackContent
     */
    private function sendTemplate(
        Model $recipient,
        DiaryEntry $entry,
        ?Model $creator,
        string $emailType,
        string $fallbackSubject,
        callable $fallbackContent,
    ): void {
        $email = $recipient->email ?? null;

        if (! is_string($email) || $email === '') {
            return;
        }

        $replacements = $this->replacements($recipient, $entry, $creator);
        $rendered = $this->emailTemplateService->render($emailType, $replacements);

        Mail::to($email)->send(new TemplateMailable(
            $email,
            $rendered['subject'] ?? $fallbackSubject,
            $rendered['content'] ?? $fallbackContent($replacements),
        ));
    }

    public function diaryUrl(Model $recipient, DiaryEntry $entry): string
    {
        $panel = $recipient instanceof PortalUser ? $recipient->portalKey() : 'admin';

        // Private entries stay creator-only in the calendar. Assignees still get
        // this email with full details, but the deep link would 404 for them.
        $isCreator = $entry->creator_type === $recipient->getMorphClass()
            && (int) $entry->creator_id === (int) $recipient->getKey();

        if ($entry->is_private && ! $isCreator) {
            return route($panel.'.diary.index');
        }

        return route($panel.'.diary.show', $entry);
    }

    /**
     * @return array<string, string>
     */
    private function replacements(Model $recipient, DiaryEntry $entry, ?Model $creator): array
    {
        $note = trim(strip_tags((string) $entry->note));
        $noteExcerpt = e(mb_strimwidth($note, 0, 240, '…'));

        return [
            'name' => (string) ($recipient->name ?? ''),
            'creator_name' => (string) ($creator->name ?? 'A colleague'),
            'event_type' => (string) ($entry->eventType?->name ?? 'Event'),
            'start_at' => $entry->start_at->format(self::DATE_FORMAT),
            'end_at' => $entry->end_at->format(self::DATE_FORMAT),
            'note_excerpt' => $noteExcerpt,
            'note_block' => $note !== ''
                ? '<p class="event-note">'.$noteExcerpt.'</p>'
                : '',
            'diary_url' => $this->diaryUrl($recipient, $entry),
        ];
    }
}
