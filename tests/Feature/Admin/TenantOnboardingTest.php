<?php

namespace Tests\Feature\Admin;

use App\Enums\DocumentTemplateKey;
use App\Enums\OnboardingDocumentStatus;
use App\Enums\OnboardingStatus;
use App\Enums\SiteSettingKey;
use App\Models\Admin;
use App\Models\Council;
use App\Models\Document;
use App\Models\OnboardingDocumentSubmission;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\SiteSetting;
use App\Models\Staff;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\TenantOnboarding;
use App\Services\Admin\DocumentGenerationService;
use App\Support\OnboardingCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantOnboardingTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $admin;

    protected Property $property;

    protected Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->admin = $this->makeAdmin();
        $type = PropertyType::query()->create([
            'name' => 'Flat',
            'slug' => 'flat',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        SiteSetting::setValue(SiteSettingKey::SiteName->value, 'Rneyz Housing');
        SiteSetting::setValue(SiteSettingKey::Phone->value, '02400000000');

        $this->property = Property::query()->create([
            'property_type_id' => $type->id,
            'rental_mode' => 'whole',
            'name' => 'Alpha House',
            'address_line_1' => '12 High Street',
            'city' => 'Coventry',
            'postcode' => 'CV1 1AA',
            'country' => 'United Kingdom',
        ]);

        $this->tenant = Tenant::query()->create([
            'first_name' => 'Jane',
            'last_name' => 'Resident',
            'mobile_number' => '07123456789',
            'email' => 'jane.resident@example.com',
            'date_of_birth' => '1990-01-01',
        ]);

        $this->storeTenantSignature();
    }

    public function test_tenant_without_property_is_sent_to_onboard_to_property(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.tenants.index'))
            ->assertOk()
            ->assertSee('Onboarding')
            ->assertSee('Onboard to property')
            ->assertDontSee('Onboard Tenant');

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.tenants.onboarding.show', $this->tenant))
            ->assertRedirect(route('admin.tenants.edit', ['tenant' => $this->tenant, 'tab' => 'current']));

        $this->assertDatabaseCount('tenant_onboardings', 0);
    }

    public function test_onboarding_starts_from_property_selection_and_uses_the_required_sequence(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.tenancies.store', $this->tenant), [
                'support_staff_id' => $this->supportWorkerId(),
                'property_id' => $this->property->id,
                'started_on' => now()->toDateString(),
                'visits_per_week' => 1,
            ])
            ->assertRedirect(route('admin.tenants.onboarding.show', ['tenant' => $this->tenant, 'step' => 1]));

        $this->assertFalse($this->tenant->fresh()->isCurrent());
        $this->assertDatabaseCount('tenancies', 0);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.tenants.index'))
            ->assertOk()
            ->assertSee('In Progress')
            ->assertSee('Continue Onboarding');

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.tenants.onboarding.show', $this->tenant))
            ->assertOk()
            ->assertSeeInOrder([
                'RH22',
                'RH4',
                'RH1',
                'RH8, RH9, RH10',
                'RH2',
                'RH21',
                'RH3',
                'RH7',
                'RH6',
                'RH5',
                'RH19',
                'RH11',
            ])
            ->assertSee('ID Documents')
            ->assertDontSee('RH12')
            ->assertSee('Jane Resident');

        $this->assertDatabaseCount('tenant_onboardings', 1);
        $this->assertSame(14, OnboardingDocumentSubmission::query()->count());
    }

    public function test_partial_progress_is_saved_and_resume_restores_the_correct_step(): void
    {
        $this->assignProperty();
        $this->startOnboarding();

        $this->completeStep(1, 'RH22');
        $this->completeStep(2, 'RH4');

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => 3]), [
                'intent' => 'save',
                'documents' => [
                    'RH1' => [
                        'surname' => 'Resident',
                        'first_name' => 'Jane',
                        'completed_by' => 'Partial Saver',
                    ],
                ],
            ])
            ->assertRedirect();

        $onboarding = TenantOnboarding::query()->first();
        $this->assertSame(OnboardingStatus::InProgress, $onboarding->status);
        $this->assertSame(3, $onboarding->current_step);

        $rh1 = OnboardingDocumentSubmission::query()->where('document_code', 'RH1')->first();
        $this->assertSame(OnboardingDocumentStatus::InProgress, $rh1->status);
        $this->assertSame('Partial Saver', $rh1->form_data['completed_by']);
        $this->assertSame(OnboardingDocumentStatus::Completed, OnboardingDocumentSubmission::query()->where('document_code', 'RH22')->first()->status);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => 1]), [
                'intent' => 'save',
                'documents' => [
                    'RH22' => $this->fieldsFor('RH22'),
                ],
            ])
            ->assertRedirect();

        $this->assertSame(OnboardingDocumentStatus::Completed, OnboardingDocumentSubmission::query()->where('document_code', 'RH22')->first()->status);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => 3]), [
                'intent' => 'save',
                'documents' => [
                    'RH1' => [
                        'surname' => 'Resident',
                        'first_name' => 'Jane',
                        'completed_by' => 'Partial Saver',
                    ],
                ],
            ])
            ->assertRedirect();

        auth('admin')->logout();

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.tenants.index'))
            ->assertOk()
            ->assertSee('Continue Onboarding');

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.tenants.onboarding.show', $this->tenant))
            ->assertOk()
            ->assertSee('Partial Saver')
            ->assertSee('Resident Need Assessment')
            ->assertSee('In Progress');
    }

    public function test_onboarding_offers_the_same_include_signature_checkbox_as_document_generation(): void
    {
        $this->assignProperty();
        $this->startOnboarding();
        $this->completeStep(1, 'RH22');

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.tenants.onboarding.show', ['tenant' => $this->tenant, 'step' => 3]))
            ->assertOk()
            ->assertSee('data-signature-panel', false)
            ->assertSee(route('admin.tenants.signature.store', $this->tenant), false)
            ->assertDontSee('name="documents[RH1][resident_signature]"', false)
            ->assertDontSee('name="documents[RH1][support_worker_signature]"', false)
            ->assertSee('Include signature at the bottom of the document')
            ->assertSee('name="documents[RH1][include_signature]"', false);

        $this->assertIncludeBox('RH1', 3, checked: true, disabled: false);
        $this->assertIncludeBox('RH9', 4, checked: true, disabled: false);
        $this->assertIncludeBox('RH10', 4, checked: false, disabled: false);

        $this->tenant->update(['signature_path' => null]);

        $this->assertIncludeBox('RH1', 3, checked: false, disabled: true);

        $fields = $this->fieldsFor('RH4');
        $fields['include_signature'] = '1';

        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.tenants.onboarding.show', ['tenant' => $this->tenant, 'step' => 2]))
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => 2]), [
                'intent' => 'continue',
                'documents' => [
                    'RH4' => $fields,
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('documents.RH4.include_signature');

        $this->assertNotSame(
            OnboardingDocumentStatus::Completed,
            OnboardingDocumentSubmission::query()->where('document_code', 'RH4')->first()->status
        );

        $this->storeTenantSignature();
        $signed = $this->fieldsFor('RH1');
        $signed['include_signature'] = '1';

        $this->completeStep(1, 'RH22');
        $this->completeStep(2, 'RH4');

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => 3]), [
                'intent' => 'continue',
                'documents' => [
                    'RH1' => $signed,
                ],
            ])
            ->assertRedirect();

        $rh1 = OnboardingDocumentSubmission::query()->where('document_code', 'RH1')->first();
        $this->assertSame(OnboardingDocumentStatus::Completed, $rh1->status);
        $this->assertTrue((bool) $rh1->form_data['include_signature']);
        $this->assertNull($rh1->form_data['resident_signature']);
        $this->assertNull($rh1->form_data['support_worker_signature']);
    }

    public function test_signature_given_after_progress_was_saved_is_included_by_default(): void
    {
        $this->tenant->update(['signature_path' => null]);
        $this->assignProperty();
        $this->startOnboarding();
        $this->completeStep(1, 'RH22');
        $this->saveProgress('RH1', 3, ['surname' => 'Resident']);

        $this->storeTenantSignature();
        $this->assertIncludeBox('RH1', 3, checked: true, disabled: false);

        // Unticking it is remembered.
        $this->saveProgress('RH1', 3, ['surname' => 'Resident']);
        $this->assertIncludeBox('RH1', 3, checked: false, disabled: false);
    }

    public function test_new_signature_does_not_reopen_a_completed_document(): void
    {
        $this->tenant->update(['signature_path' => null]);
        $this->assignProperty();
        $this->startOnboarding();
        $this->completeStep(1, 'RH22');

        $this->storeTenantSignature();
        $this->assertIncludeBox('RH22', 1, checked: false, disabled: false);
        $this->saveProgress('RH22', 1, $this->fieldsFor('RH22'));

        $this->assertSame(
            OnboardingDocumentStatus::Completed,
            OnboardingDocumentSubmission::query()->where('document_code', 'RH22')->first()->status
        );
    }

    public function test_save_and_continue_requires_mandatory_fields(): void
    {
        $this->assignProperty();
        $this->startOnboarding();

        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.tenants.onboarding.show', ['tenant' => $this->tenant, 'step' => 1]))
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => 1]), [
                'intent' => 'continue',
                'documents' => [
                    'RH22' => [
                        'resident_name' => '',
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasErrors();

        $rh22 = OnboardingDocumentSubmission::query()->where('document_code', 'RH22')->first();
        $this->assertNotSame(OnboardingDocumentStatus::Completed, $rh22->status);
        $this->assertNull($rh22->document_id);
    }

    public function test_failed_save_and_continue_keeps_partially_entered_fields(): void
    {
        $this->assignProperty();
        $this->startOnboarding();

        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.tenants.onboarding.show', ['tenant' => $this->tenant, 'step' => 1]))
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => 1]), [
                'intent' => 'continue',
                'documents' => [
                    'RH22' => [
                        'previous_rp_landlord' => 'Kept Landlord',
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasErrors();

        $rh22 = OnboardingDocumentSubmission::query()->where('document_code', 'RH22')->first();
        $this->assertSame('Kept Landlord', $rh22->form_data['previous_rp_landlord']);
        $this->assertSame(OnboardingDocumentStatus::InProgress, $rh22->status);
    }

    public function test_rh22_cannot_continue_without_a_ticked_id_document_and_its_file(): void
    {
        $this->assignProperty();
        $this->startOnboarding();

        $fields = $this->fieldsFor('RH22');
        $fields['documents_completed'] = [];

        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.tenants.onboarding.show', ['tenant' => $this->tenant, 'step' => 1]))
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => 1]), [
                'intent' => 'continue',
                'documents' => [
                    'RH22' => $fields,
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('documents.RH22.documents_completed');

        $rh22 = OnboardingDocumentSubmission::query()->where('document_code', 'RH22')->first();
        $this->assertNotSame(OnboardingDocumentStatus::Completed, $rh22->status);
        $this->assertNull($rh22->document_id);
        $this->assertSame([], $rh22->attachments ?? []);
    }

    public function test_rh22_cannot_continue_until_ticked_id_documents_are_uploaded(): void
    {
        $this->assignProperty();
        $this->startOnboarding();

        $fields = $this->fieldsFor('RH22');
        $fields['documents_completed'] = ['ID-1', 'ID-3', 'ID-6'];

        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.tenants.onboarding.show', ['tenant' => $this->tenant, 'step' => 1]))
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => 1]), [
                'intent' => 'continue',
                'documents' => [
                    'RH22' => $fields,
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasErrors([
                'attachments.RH22.ID-1',
                'attachments.RH22.ID-3',
                'attachments.RH22.ID-6',
            ]);

        $rh22 = OnboardingDocumentSubmission::query()->where('document_code', 'RH22')->first();
        $this->assertNotSame(OnboardingDocumentStatus::Completed, $rh22->status);
        $this->assertNull($rh22->document_id);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => 1]), [
                'intent' => 'continue',
                'documents' => [
                    'RH22' => $fields,
                ],
                'attachments' => [
                    'RH22' => [
                        'ID-1' => UploadedFile::fake()->image('passport.jpg'),
                        'ID-3' => UploadedFile::fake()->create('income.pdf', 20, 'application/pdf'),
                        'ID-6' => UploadedFile::fake()->image('tenant-photo.jpg'),
                    ],
                ],
            ])
            ->assertRedirect();

        $rh22 = OnboardingDocumentSubmission::query()->where('document_code', 'RH22')->first();
        $this->assertSame(OnboardingDocumentStatus::Completed, $rh22->status);
        $this->assertNotNull($rh22->document_id);
        $this->assertArrayHasKey('ID-1', $rh22->attachments);
        $this->assertArrayHasKey('ID-3', $rh22->attachments);
        $this->assertArrayHasKey('ID-6', $rh22->attachments);
    }

    public function test_later_steps_stay_locked_until_rh22_is_complete(): void
    {
        $this->assignProperty();
        $this->startOnboarding();

        $stepOne = route('admin.tenants.onboarding.show', ['tenant' => $this->tenant, 'step' => 1]);
        $stepTwo = route('admin.tenants.onboarding.show', ['tenant' => $this->tenant, 'step' => 2]);

        $this->actingAs($this->admin, 'admin')
            ->get($stepOne)
            ->assertOk()
            ->assertSee('is-locked', false)
            ->assertDontSee('href="'.$stepTwo.'"', false);

        $this->actingAs($this->admin, 'admin')
            ->get($stepTwo)
            ->assertRedirect($stepOne)
            ->assertSessionHas('error');

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => 2]), [
                'intent' => 'save',
                'documents' => ['RH4' => $this->fieldsFor('RH4')],
            ])
            ->assertRedirect($stepOne)
            ->assertSessionHasErrors('onboarding');

        $this->completeStep(1, 'RH22');

        $this->actingAs($this->admin, 'admin')
            ->get($stepTwo)
            ->assertOk()
            ->assertDontSee('is-locked', false);
    }

    public function test_onboarding_cannot_start_without_a_support_worker(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.tenancies.store', $this->tenant), [
                'property_id' => $this->property->id,
                'started_on' => now()->toDateString(),
            ])
            ->assertSessionHasErrors('support_staff_id');

        $this->assertDatabaseCount('tenant_onboardings', 0);
    }

    public function test_rh5_shows_intro_wording_and_accepts_a_resident_photo(): void
    {
        $this->assignProperty();
        $this->startOnboarding();
        $this->completeStep(1, 'RH22');

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.tenants.onboarding.show', ['tenant' => $this->tenant, 'step' => 10]))
            ->assertOk()
            ->assertSee('As a service provider we have a duty to act if we have not been able to establish contact with you for a period of time.')
            ->assertSee('Please provide us with the following details as accurately as possible, to the best of your knowledge.')
            ->assertSee('name="attachments[RH5][resident_photo]"', false)
            ->assertDontSee('name="documents[RH5][resident_photo]"', false);

        $this->completeStep(1, 'RH22');

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => 10]), [
                'intent' => 'save',
                'documents' => [
                    'RH5' => $this->fieldsFor('RH5'),
                ],
                'attachments' => [
                    'RH5' => [
                        'resident_photo' => UploadedFile::fake()->image('resident.jpg'),
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $rh5 = OnboardingDocumentSubmission::query()->where('document_code', 'RH5')->first();
        $this->assertArrayHasKey('resident_photo', $rh5->attachments);
        Storage::disk('local')->assertExists($rh5->attachments['resident_photo']['path']);
    }

    public function test_rh5_reuses_the_rh22_id6_photo_when_no_new_file_is_uploaded(): void
    {
        $this->assignProperty();
        $this->startOnboarding();

        $fields = $this->fieldsFor('RH22');
        $fields['documents_completed'] = ['ID-1', 'ID-6'];

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => 1]), [
                'intent' => 'continue',
                'documents' => [
                    'RH22' => $fields,
                ],
                'attachments' => [
                    'RH22' => [
                        'ID-1' => UploadedFile::fake()->image('passport.jpg'),
                        'ID-6' => UploadedFile::fake()->image('tenant-photo.jpg'),
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => 10]), [
                'intent' => 'save',
                'documents' => [
                    'RH5' => $this->fieldsFor('RH5'),
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $rh5 = OnboardingDocumentSubmission::query()->where('document_code', 'RH5')->first();
        $this->assertArrayHasKey('resident_photo', $rh5->attachments);
        $this->assertSame('RH22 ID-6', $rh5->attachments['resident_photo']['source'] ?? null);
        Storage::disk('local')->assertExists($rh5->attachments['resident_photo']['path']);
        $this->assertSame(
            $rh5->attachments['resident_photo']['path'],
            $rh5->form_data['resident_photo'] ?? null
        );
    }

    public function test_rh8_is_guidance_only_and_rh10_and_rh6_are_conditional(): void
    {
        $this->assignProperty();
        $this->startOnboarding();
        $this->completeStep(1, 'RH22');

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.tenants.onboarding.show', ['tenant' => $this->tenant, 'step' => 1]))
            ->assertOk()
            ->assertDontSee('/onboarding/guidance', false)
            ->assertDontSee('id="rh8GuidancePanel"', false);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.tenants.onboarding.show', ['tenant' => $this->tenant, 'step' => 4]))
            ->assertOk()
            ->assertSee('View Guidance')
            ->assertSee('RISK ASSESSMENT GUIDANCE (RH - 8)')
            ->assertSee('Do you have concerns about the accuracy of the risk assessment information provided by the tenant?')
            ->assertDontSee('name="rh10_concerns" value="yes" checked', false)
            ->assertDontSee('<iframe', false);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.tenants.onboarding.guidance', $this->tenant))
            ->assertOk();

        $this->completeStep(1, 'RH22');
        $this->completeStep(2, 'RH4');
        $this->completeStep(3, 'RH1');

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => 4]), [
                'intent' => 'continue',
                'rh10_concerns' => 'no',
                'documents' => [
                    'RH9' => $this->fieldsFor('RH9'),
                ],
            ])
            ->assertRedirect();

        $this->assertSame(
            OnboardingDocumentStatus::NotApplicable,
            OnboardingDocumentSubmission::query()->where('document_code', 'RH10')->first()->status
        );
        $this->assertSame(
            OnboardingDocumentStatus::NotApplicable,
            OnboardingDocumentSubmission::query()->where('document_code', 'RH8')->first()->status
        );

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.tenants.onboarding.show', ['tenant' => $this->tenant, 'step' => 9]))
            ->assertOk()
            ->assertSee('Has the client had a month during which they received no benefit?');
    }

    public function test_full_onboarding_completion_creates_documents_that_can_be_edited_and_renamed(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.tenancies.store', $this->tenant), [
                'support_staff_id' => $this->supportWorkerId(),
                'property_id' => $this->property->id,
                'started_on' => now()->subDays(2)->toDateString(),
                'visits_per_week' => 2,
            ])
            ->assertRedirect();

        $this->assertFalse($this->tenant->fresh()->isCurrent());

        foreach ([1 => 'RH22', 2 => 'RH4', 3 => 'RH1'] as $step => $code) {
            $this->completeStep($step, $code);
        }

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => 4]), [
                'intent' => 'continue',
                'rh10_concerns' => 'no',
                'documents' => ['RH9' => $this->fieldsFor('RH9')],
            ])
            ->assertRedirect();

        foreach ([5 => 'RH2', 6 => 'RH21', 7 => 'RH3', 8 => 'RH7'] as $step => $code) {
            $this->completeStep($step, $code);
        }

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => 9]), [
                'intent' => 'continue',
                'rh6_no_benefit_month' => 'no',
            ])
            ->assertRedirect();

        foreach ([10 => 'RH5', 11 => 'RH19', 12 => 'RH11'] as $step => $code) {
            $this->completeStep($step, $code);
        }

        $onboarding = TenantOnboarding::query()->first();
        $this->assertSame(OnboardingStatus::Completed, $onboarding->status);
        $this->assertSame(100, $onboarding->progress_percent);
        $this->assertNotNull($onboarding->completed_at);
        $this->assertSame('Admin User', $onboarding->completed_by_name);

        $document = Document::query()->where('reference_code', 'RH22')->first();
        $this->assertNotNull($document);
        $originalPath = $document->path;
        $originalId = $document->id;

        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.tenants.documents.update', [$this->tenant, $document]), [
                'name' => 'Jane ID Checklist',
            ])
            ->assertRedirect();

        $this->assertSame('Jane ID Checklist', $document->fresh()->name);

        $updatedFields = $this->fieldsFor('RH22');
        $updatedFields['previous_rp_landlord'] = 'Updated Landlord';

        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.tenants.documents.generated.update', [$this->tenant, $document]), [
                'intent' => 'update',
                'lock_version' => $onboarding->fresh()->lock_version,
                'documents' => ['RH22' => $updatedFields],
            ])
            ->assertRedirect(route('admin.tenants.edit', ['tenant' => $this->tenant, 'tab' => 'documents']));

        $document->refresh();
        $this->assertSame($originalId, $document->id);
        $this->assertSame('Jane ID Checklist', $document->name);
        $this->assertNotSame($originalPath, $document->path);
        $this->assertSame(1, Document::query()->where('reference_code', 'RH22')->count());
        $this->assertSame('Updated Landlord', OnboardingDocumentSubmission::query()->where('document_code', 'RH22')->first()->form_data['previous_rp_landlord']);
        Storage::disk('local')->assertExists($document->path);
        Storage::disk('local')->assertMissing($originalPath);

        $this->assertTrue($this->tenant->fresh()->isCurrent());
        $this->assertNotNull($onboarding->fresh()->tenancy_id);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.tenants.edit', ['tenant' => $this->tenant, 'tab' => 'documents']))
            ->assertOk()
            ->assertSee('Jane ID Checklist')
            ->assertSee('RH22');
    }

    public function test_completing_onboarding_names_the_missing_document(): void
    {
        $this->assignProperty();
        $this->startOnboarding();

        foreach ([1 => 'RH22', 2 => 'RH4', 3 => 'RH1'] as $step => $code) {
            $this->completeStep($step, $code);
        }
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => 4]), [
                'intent' => 'continue',
                'rh10_concerns' => 'no',
                'documents' => ['RH9' => $this->fieldsFor('RH9')],
            ]);
        foreach ([5 => 'RH2', 6 => 'RH21', 7 => 'RH3', 10 => 'RH5', 11 => 'RH19'] as $step => $code) {
            $this->completeStep($step, $code);
        }
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => 9]), [
                'intent' => 'continue',
                'rh6_no_benefit_month' => 'no',
            ]);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => 12]), [
                'intent' => 'complete',
                'documents' => ['RH11' => $this->fieldsFor('RH11')],
            ])
            ->assertSessionHasErrors(['missing.8.RH7' => 'RH7 Weekly Service Charge is not completed.']);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => 8]), [
                'intent' => 'continue',
                'documents' => ['RH7' => []],
            ])
            ->assertSessionHasErrors(['documents.RH7.sort_code' => 'RH7: Sort code is required.']);

        $this->assertSame(
            'completed',
            OnboardingDocumentSubmission::query()->where('document_code', 'RH11')->first()->status->value,
        );
    }

    public function test_duplicate_onboarding_records_are_prevented_and_history_is_kept_after_a_move(): void
    {
        $this->assignProperty();
        $this->startOnboarding();
        $firstId = TenantOnboarding::query()->value('id');

        $this->startOnboarding();
        $this->assertSame(1, TenantOnboarding::query()->count());
        $this->assertSame($firstId, TenantOnboarding::query()->value('id'));

        $this->tenant->currentTenancy->update(['ended_on' => now()->toDateString()]);
        $this->tenant->update(['status' => 'past']);

        $nextProperty = Property::query()->create([
            'property_type_id' => $this->property->property_type_id,
            'rental_mode' => 'whole',
            'name' => 'Beta House',
            'address_line_1' => '8 Station Road',
            'city' => 'Coventry',
            'postcode' => 'CV2 2BB',
            'country' => 'United Kingdom',
        ]);

        Tenancy::query()->create([
            'property_id' => $nextProperty->id,
            'tenant_id' => $this->tenant->id,
            'started_on' => now()->toDateString(),
        ]);
        $this->tenant->update(['status' => 'current']);

        $this->startOnboarding();
        $this->assertSame(2, TenantOnboarding::query()->count());
        $this->assertDatabaseHas('tenant_onboardings', ['id' => $firstId]);
    }

    public function test_staff_can_onboard_and_council_or_guest_cannot_manage_onboarding(): void
    {
        $this->assignProperty();
        $staff = $this->makeStaff();
        $council = $this->makeCouncil();

        $this->actingAs($staff, 'staff')
            ->get(route('staff.tenants.onboarding.show', $this->tenant))
            ->assertOk()
            ->assertSee('ID Documents');

        $this->post(route('admin.tenants.onboarding.start', $this->tenant))
            ->assertRedirect();

        $this->actingAs($council, 'council')
            ->get(route('council.tenants.onboarding.show', $this->tenant))
            ->assertOk()
            ->assertSee('Onboarding');

        $this->actingAs($council, 'council')
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => 1]), [
                'intent' => 'save',
            ])
            ->assertRedirect();
    }

    public function test_changing_a_conditional_decision_recalculates_without_deleting_saved_answers(): void
    {
        $this->assignProperty();
        $this->startOnboarding();
        $this->completeStep(1, 'RH22');

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => 9]), [
                'intent' => 'save',
                'rh6_no_benefit_month' => 'yes',
                'documents' => [
                    'RH6' => [
                        'claimant_name' => 'Jane Resident',
                        'period_from' => now()->subMonth()->toDateString(),
                    ],
                ],
            ])
            ->assertRedirect();

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => 9]), [
                'intent' => 'save',
                'rh6_no_benefit_month' => 'no',
            ])
            ->assertRedirect();

        $submission = OnboardingDocumentSubmission::query()->where('document_code', 'RH6')->first();
        $this->assertSame(OnboardingDocumentStatus::NotApplicable, $submission->status);
        $this->assertSame('Jane Resident', $submission->form_data['claimant_name']);
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function saveProgress(string $code, int $step, array $fields): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => $step]), [
                'intent' => 'save',
                'documents' => [$code => $fields],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
    }

    private function assertIncludeBox(string $code, int $step, bool $checked, bool $disabled): void
    {
        $html = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.tenants.onboarding.show', ['tenant' => $this->tenant, 'step' => $step]))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, preg_match('/<input[^>]*id="include_signature_'.$code.'"[^>]*>/', $html, $match));
        $this->assertSame($checked, (bool) preg_match('/\schecked/', $match[0]), $code.' ticked');
        $this->assertSame($disabled, (bool) preg_match('/\sdisabled/', $match[0]), $code.' disabled');
    }

    private function storeTenantSignature(): void
    {
        $path = 'tenants/signatures/jane.png';
        Storage::disk('public')->put($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
        $this->tenant->update(['signature_path' => $path]);
        $this->tenant->refresh();
    }

    private function assignProperty(): void
    {
        Tenancy::query()->create([
            'property_id' => $this->property->id,
            'tenant_id' => $this->tenant->id,
            'started_on' => now()->subDays(2)->toDateString(),
        ]);
        $this->tenant->update(['status' => 'current']);
        $this->tenant->refresh();
    }

    private function startOnboarding(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.onboarding.start', $this->tenant))
            ->assertRedirect();
    }

    private function completeStep(int $step, string $code): void
    {
        $payload = [
            'intent' => 'continue',
            'documents' => [
                $code => $this->fieldsFor($code),
            ],
        ];

        if ($code === 'RH22') {
            $payload['attachments'] = [
                'RH22' => [
                    'ID-1' => UploadedFile::fake()->image('passport.jpg'),
                ],
            ];
        }

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.onboarding.save', ['tenant' => $this->tenant, 'step' => $step]), $payload)
            ->assertRedirect();
    }

    /**
     * @return array<string, mixed>
     */
    private function fieldsFor(string $code): array
    {
        $template = app(OnboardingCatalog::class)->templateKey($code);
        $this->assertInstanceOf(DocumentTemplateKey::class, $template);

        $fields = [];
        foreach (app(DocumentGenerationService::class)->fieldDefinitions($template) as $key => $definition) {
            $type = (string) ($definition['type'] ?? 'text');

            if ($type === 'signature' || $type === 'file') {
                continue;
            }

            if ($type === 'checkboxes') {
                $fields[$key] = [array_key_first($definition['options'] ?? ['yes' => 'Yes'])];
                continue;
            }

            if ($type === 'score_row') {
                $row = [];
                foreach (array_keys($definition['columns'] ?? []) as $column) {
                    $row[$column] = $column === 'initial' ? '3' : '';
                }
                $fields[$key] = $row;
                continue;
            }

            if (in_array($type, ['radio', 'select'], true)) {
                $fields[$key] = (string) array_key_first($definition['options'] ?? ['Yes' => 'Yes']);
                continue;
            }

            $fields[$key] = $type === 'date' ? now()->toDateString() : 'Completed '.$key;
        }

        return $fields;
    }

    private function supportWorkerId(): int
    {
        return (int) \App\Models\Staff::query()->firstOrCreate(
            ['email' => 'assigned.worker@example.com'],
            ['name' => 'Assigned Worker', 'password' => 'password', 'is_active' => true],
        )->id;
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

    private function makeStaff(): Staff
    {
        $staff = Staff::query()->create([
            'name' => 'Staff User',
            'email' => 'staff.onboard@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $staff->profile()->create([]);

        return $staff;
    }

    private function makeCouncil(): Council
    {
        $council = Council::query()->create([
            'name' => 'Council User',
            'email' => 'council.onboard@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $council->profile()->create([]);

        return $council;
    }
}
