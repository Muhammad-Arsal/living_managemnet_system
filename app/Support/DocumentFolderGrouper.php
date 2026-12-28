<?php

namespace App\Support;

use App\Enums\DocumentTemplateKey;
use App\Models\Document;
use Illuminate\Support\Collection;

class DocumentFolderGrouper
{
    /**
     * @param  Collection<int, Document>|iterable<int, Document>  $documents
     * @return list<array{key: string, label: string, folders: list<array{key: string, label: string, documents: Collection<int, Document>}>}>
     */
    public static function sections(iterable $documents): array
    {
        $rhFolders = [];
        foreach (range(1, 22) as $number) {
            $rhFolders['RH'.$number] = collect();
        }

        $additionalFolders = [];
        foreach (self::additionalFolderLabels() as $key => $label) {
            $additionalFolders[$key] = collect();
        }

        foreach ($documents as $document) {
            if (! $document instanceof Document) {
                continue;
            }

            $rhCode = self::rhCodeFor($document);
            if ($rhCode !== null) {
                $rhFolders[$rhCode]->push($document);

                continue;
            }

            $additionalFolders[self::additionalKeyFor($document)]->push($document);
        }

        $sections = [];

        $rhItems = [];
        foreach ($rhFolders as $code => $folderDocuments) {
            if ($folderDocuments->isEmpty()) {
                continue;
            }

            $template = DocumentTemplateKey::fromRhCode($code);
            $rhItems[] = [
                'key' => $code,
                'label' => $template?->rhFolderLabel() ?? $code,
                'documents' => $folderDocuments,
            ];
        }

        if ($rhItems !== []) {
            $sections[] = [
                'key' => 'rh',
                'label' => 'RH1 to RH22',
                'folders' => $rhItems,
            ];
        }

        $additionalItems = [];
        foreach (self::additionalFolderLabels() as $key => $label) {
            if ($additionalFolders[$key]->isEmpty()) {
                continue;
            }

            $additionalItems[] = [
                'key' => $key,
                'label' => $label,
                'documents' => $additionalFolders[$key],
            ];
        }

        if ($additionalItems !== []) {
            $sections[] = [
                'key' => 'additional',
                'label' => 'Additional documents',
                'folders' => $additionalItems,
            ];
        }

        return $sections;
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
