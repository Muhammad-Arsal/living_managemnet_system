<?php

namespace Tests\Feature\Admin;

use App\Enums\DocumentTemplateKey;
use App\Models\Admin;
use App\Models\Document;
use App\Models\Tenant;
use App\Support\DocumentFolderGrouper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantDocumentFolderTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_documents_are_listed_in_rh_and_additional_folders(): void
    {
        $admin = $this->makeAdmin();
        $tenant = Tenant::query()->create([
            'first_name' => 'Jane',
            'last_name' => 'Resident',
            'mobile_number' => '07123456789',
            'email' => 'jane.resident@example.com',
        ]);

        Document::query()->create([
            'documentable_type' => $tenant->getMorphClass(),
            'documentable_id' => $tenant->id,
            'original_name' => 'Support-Session-Record-RH-13-Jane-Resident.pdf',
            'name' => 'Week 1 session',
            'disk' => 'local',
            'path' => 'documents/tenant/'.$tenant->id.'/rh13-a.pdf',
            'mime_type' => 'application/pdf',
            'size' => 120,
            'template_key' => DocumentTemplateKey::SupportSessionRecord->value,
            'reference_code' => 'RH13',
        ]);
        Document::query()->create([
            'documentable_type' => $tenant->getMorphClass(),
            'documentable_id' => $tenant->id,
            'original_name' => 'Support-Session-Record-RH-13-Jane-Resident-2.pdf',
            'name' => 'Week 2 session',
            'disk' => 'local',
            'path' => 'documents/tenant/'.$tenant->id.'/rh13-b.pdf',
            'mime_type' => 'application/pdf',
            'size' => 120,
            'template_key' => DocumentTemplateKey::SupportSessionRecord->value,
            'reference_code' => 'RH13',
        ]);
        Document::query()->create([
            'documentable_type' => $tenant->getMorphClass(),
            'documentable_id' => $tenant->id,
            'original_name' => 'housing-benefit.pdf',
            'name' => 'Housing benefit letter',
            'disk' => 'local',
            'path' => 'documents/tenant/'.$tenant->id.'/hb.pdf',
            'mime_type' => 'application/pdf',
            'size' => 80,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.tenants.edit', ['tenant' => $tenant, 'tab' => 'documents']))
            ->assertOk()
            ->assertSeeInOrder(['Onboarding', 'Weekly support sessions and housing management', 'Quarterly reviews (every 3 months)', 'Additional documents'])
            ->assertDontSee('RH1 to RH22')
            ->assertSee('RH13 · Weekly Support Session')
            ->assertSee('Week 1 session')
            ->assertSee('Week 2 session')
            ->assertSee('Additional documents')
            ->assertSee('Housing benefit document')
            ->assertSee('Housing benefit letter');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.tenants.show', $tenant))
            ->assertOk()
            ->assertSee('RH13 · Weekly Support Session')
            ->assertSee('Housing benefit document');
    }

    public function test_documents_are_sorted_into_the_four_categories(): void
    {
        $document = static fn (string $code, ?int $submission = null): Document => new Document([
            'original_name' => 'file.pdf',
            'reference_code' => $code,
            'onboarding_submission_id' => $submission,
        ]);

        $sections = DocumentFolderGrouper::sections([
            $document('RH11', 1), $document('RH22'),
            $document('RH14'),
            $document('RH11'), $document('RH12'),
            $document('RH15'), $document('RH20'),
        ]);

        $this->assertSame(
            ['onboarding' => ['RH22', 'RH11'], 'weekly' => ['RH14'], 'quarterly' => ['RH11', 'RH12'], 'additional' => ['RH15', 'RH20']],
            array_map(
                static fn (array $section): array => array_column($section['folders'], 'key'),
                array_column($sections, null, 'key'),
            ),
        );
    }

    public function test_generated_document_stores_folder_keys(): void
    {
        Storage::fake('local');

        $admin = $this->makeAdmin();
        $tenant = Tenant::query()->create([
            'first_name' => 'Jane',
            'last_name' => 'Resident',
            'mobile_number' => '07123456789',
            'email' => 'jane.resident@example.com',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.tenants.documents.generate.store', $tenant), [
                'template' => DocumentTemplateKey::SupportSessionRecord->value,
                'fields' => [
                    'resident_name' => 'Jane Resident',
                    'address' => '12 High Street, Coventry, CV1 1AA, United Kingdom',
                    'session_date' => now()->toDateString(),
                    'support_worker_name' => 'Sam Support',
                    'support_delivered' => ['In person'],
                    'previous_follow_up' => 'Yes',
                    'previous_follow_up_details' => 'Called the GP',
                    'support_goal' => 'Maintain tenancy',
                    'goal_not_relevant_reason' => '',
                    'support_summary' => 'Budgeting support',
                    'resident_happy' => 'Yes',
                    'resident_happy_reason' => 'Helpful session',
                    'can_be_evidenced' => 'Yes',
                    'session_duration' => '2 hours',
                ],
            ])
            ->assertRedirect();

        $document = Document::query()->where('documentable_id', $tenant->id)->first();
        $this->assertNotNull($document);
        $this->assertSame(DocumentTemplateKey::SupportSessionRecord->value, $document->template_key);
        $this->assertSame('RH13', $document->reference_code);
    }

    private function makeAdmin(): Admin
    {
        $admin = Admin::query()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $admin->profile()->create([]);

        return $admin;
    }
}
