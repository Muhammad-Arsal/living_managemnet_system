<?php

namespace App\Support;

use App\Enums\DocumentTemplateKey;
use App\Models\Document;
use Illuminate\Support\Collection;

class DocumentFolderGrouper
{
    /** Onboarding forms, in the order they are completed. */
    private const ONBOARDING_CODES = ['RH22', 'RH4', 'RH1', 'RH8', 'RH9', 'RH10', 'RH2', 'RH21', 'RH3', 'RH7', 'RH6', 'RH5', 'RH19', 'RH11'];

    private const WEEKLY_CODES = ['RH13', 'RH14'];

    private const QUARTERLY_CODES = ['RH11', 'RH9', 'RH10', 'RH12'];

    /** RH9 to RH11 are first done at onboarding; later copies are reviews. */
    private const REVIEWED_CODES = ['RH9', 'RH10', 'RH11'];

    private const ADDITIONAL_CODES = ['RH15', 'RH16', 'RH17', 'RH18', 'RH20'];

    /**
     * Every category is returned, even when empty, so staff can see where things go.
     *
     * @param  Collection<int, Document>|iterable<int, Document>  $documents
     * @return list<array{key: string, label: string, folders: list<array{key: string, label: string, documents: Collection<int, Document>}>}>
     */
    public static function sections(iterable $documents): array
    {
        $grouped = ['onboarding' => [], 'weekly' => [], 'quarterly' => [], 'additional' => []];

        foreach ($documents as $document) {
            if (! $document instanceof Document) {
                continue;
            }

            $folder = self::rhCodeFor($document) ?? self::additionalKeyFor($document);
            $grouped[self::categoryFor($document, $folder)][$folder][] = $document;
        }

        $categories = [
            'onboarding' => ['Onboarding', self::ONBOARDING_CODES],
            'weekly' => ['Weekly support sessions and housing management', self::WEEKLY_CODES],
            'quarterly' => ['Quarterly reviews (every 3 months)', self::QUARTERLY_CODES],
            'additional' => ['Additional documents', [...self::ADDITIONAL_CODES, ...array_keys(self::additionalFolderLabels())]],
        ];

        $sections = [];
        foreach ($categories as $key => [$label, $order]) {
            $folders = [];
            foreach ($order as $folder) {
                if (! isset($grouped[$key][$folder])) {
                    continue;
                }

                $folders[] = [
                    'key' => $folder,
                    'label' => self::additionalFolderLabels()[$folder]
                        ?? DocumentTemplateKey::fromRhCode($folder)?->rhFolderLabel()
                        ?? $folder,
                    'documents' => collect($grouped[$key][$folder]),
                ];
            }

            $sections[] = ['key' => $key, 'label' => $label, 'folders' => $folders];
        }

        return $sections;
    }

    private static function categoryFor(Document $document, string $folder): string
    {
        if (in_array($folder, self::WEEKLY_CODES, true)) {
            return 'weekly';
        }

        if ($folder === 'RH12' || (in_array($folder, self::REVIEWED_CODES, true) && ! $document->isOnboardingGenerated())) {
            return 'quarterly';
        }

        return in_array($folder, self::ONBOARDING_CODES, true) ? 'onboarding' : 'additional';
    }

    /**
     * @return array<string, string>
     */
    public static function additionalFolderLabels(): array
    {
        return [
            'incident_report' => 'Incident report',
            'housing_benefit' => 'Housing benefit document',
            'missed_meeting' => 'Missed meeting',
            'referral_form' => 'Referral form',
            'resident_left' => 'Resident left document',
            'termination_letter' => 'Termination letter',
            'warning_letter' => 'Warning letter',
            'checklist' => 'Table of contents - checklist',
            'other' => 'Other uploads',
        ];
    }

    public static function rhCodeFor(Document $document): ?string
    {
        $fromReference = DocumentTemplateKey::normalizeRhCode($document->reference_code);
        if ($fromReference !== null) {
            return $fromReference;
        }

        $template = self::templateFor($document);
        if ($template?->rhCode()) {
            return $template->rhCode();
        }

        $haystack = self::haystack($document);
        if (preg_match('/\bRH[\s\-]?(\d{1,2})\b/i', $haystack, $matches)) {
            return DocumentTemplateKey::normalizeRhCode('RH'.$matches[1]);
        }

        foreach (DocumentTemplateKey::cases() as $case) {
            $prefix = $case->filenamePrefix();
            if ($prefix !== '' && str_contains($haystack, strtolower($prefix))) {
                return $case->rhCode();
            }
        }

        return null;
    }

    public static function additionalKeyFor(Document $document): string
    {
        $template = self::templateFor($document);
        if ($template === DocumentTemplateKey::ReferralForm) {
            return 'referral_form';
        }

        $haystack = self::haystack($document);

        $needles = [
            'incident_report' => ['incident'],
            'housing_benefit' => ['housing benefit', 'housing-benefit', 'housing_benefit'],
            'missed_meeting' => ['missed meeting', 'missed-meeting', 'missed_meeting'],
            'referral_form' => ['referral'],
            'resident_left' => ['resident left', 'resident-left', 'resident exit', 'resident-exit', 'exit form'],
            'termination_letter' => ['termination'],
            'warning_letter' => ['warning'],
            'checklist' => ['table of contents', 'checklist', 'check list', 'id check'],
        ];

        foreach ($needles as $key => $words) {
            foreach ($words as $word) {
                if (str_contains($haystack, $word)) {
                    return $key;
                }
            }
        }

        return 'other';
    }

    private static function templateFor(Document $document): ?DocumentTemplateKey
    {
        $key = is_string($document->template_key) ? $document->template_key : '';

        return $key !== '' ? DocumentTemplateKey::tryFrom($key) : null;
    }

    private static function haystack(Document $document): string
    {
        return strtolower(trim($document->displayName().' '.$document->original_name.' '.(string) $document->template_key.' '.(string) $document->reference_code));
    }
}
