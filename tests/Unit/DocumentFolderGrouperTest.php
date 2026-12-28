<?php

namespace Tests\Unit;

use App\Models\Document;
use App\Support\DocumentFolderGrouper;
use PHPUnit\Framework\TestCase;

class DocumentFolderGrouperTest extends TestCase
{
    public function test_weekly_rh13_and_rh14_documents_are_grouped_into_their_own_folders(): void
    {
        $documents = collect([
            $this->document(['name' => 'Session 1', 'template_key' => 'support_session_record', 'reference_code' => 'RH13']),
            $this->document(['name' => 'Session 2', 'template_key' => 'support_session_record', 'reference_code' => 'RH13']),
            $this->document(['name' => 'Welfare check', 'template_key' => 'support_contact_log', 'reference_code' => 'RH14']),
        ]);

        $sections = DocumentFolderGrouper::sections($documents);

        $this->assertCount(1, $sections);
        $this->assertSame('RH1 to RH22', $sections[0]['label']);
        $this->assertSame(['RH13', 'RH14'], array_column($sections[0]['folders'], 'key'));
        $this->assertCount(2, $sections[0]['folders'][0]['documents']);
        $this->assertCount(1, $sections[0]['folders'][1]['documents']);
    }

    public function test_uploaded_additional_documents_go_into_named_folders(): void
    {
        $documents = collect([
            $this->document(['original_name' => 'housing-benefit.pdf', 'name' => 'Housing benefit scan']),
            $this->document(['original_name' => 'referral-pack.pdf', 'name' => 'Referral form']),
            $this->document(['original_name' => 'termination-letter.pdf']),
            $this->document(['original_name' => 'passport.pdf', 'name' => 'Passport']),
        ]);

        $sections = DocumentFolderGrouper::sections($documents);

        $this->assertCount(1, $sections);
        $this->assertSame('Additional documents', $sections[0]['label']);
        $this->assertSame(
            ['housing_benefit', 'referral_form', 'termination_letter', 'other'],
            array_column($sections[0]['folders'], 'key')
        );
    }

    private function document(array $attributes): Document
    {
        $document = new Document;
        $document->forceFill(array_merge([
            'original_name' => 'file.pdf',
            'name' => null,
            'template_key' => null,
            'reference_code' => null,
        ], $attributes));

        return $document;
    }
}
