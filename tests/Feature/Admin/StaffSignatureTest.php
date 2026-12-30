<?php

namespace Tests\Feature\Admin;

use App\Enums\DocumentTemplateKey;
use App\Models\Staff;
use App\Repositories\Contracts\AdminRepositoryInterface;
use App\Services\Admin\DocumentGenerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffSignatureTest extends TestCase
{
    use RefreshDatabase;

    private const SIGNATURE = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    public function test_staff_signature_is_saved_as_soon_as_it_is_signed(): void
    {
        $staff = Staff::query()->create([
            'name' => 'Sam Signer',
            'email' => 'sam@example.com',
            'password' => 'password',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($staff, 'staff')
            ->get(route('staff.profile.edit'))
            ->assertOk()
            ->assertSee(route('staff.profile.signature.store'), false);

        $this->postJson(route('staff.profile.signature.store'), ['signature' => self::SIGNATURE])
            ->assertOk()
            ->assertJsonPath('urls.drawn', self::SIGNATURE);

        $this->assertSame(self::SIGNATURE, $staff->profile()->first()->signature);
    }

    public function test_admin_signature_is_saved_without_touching_the_rest_of_the_profile(): void
    {
        $admin = app(AdminRepositoryInterface::class)->createWithProfile([
            'name' => 'Alex Admin',
            'email' => 'alex@example.com',
            'password' => 'password',
            'is_active' => true,
            'email_verified_at' => now(),
        ], ['phone' => '01234']);

        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.profile.signature.store'), ['signature' => self::SIGNATURE])
            ->assertOk();

        $this->assertSame(self::SIGNATURE, $admin->profile()->first()->signature);
        $this->assertSame('01234', $admin->profile()->first()->phone);
    }

    public function test_every_document_carries_the_completing_users_signature_once(): void
    {
        $admin = app(AdminRepositoryInterface::class)->createWithProfile([
            'name' => 'Alex Admin',
            'email' => 'alex@example.com',
            'password' => 'password',
            'is_active' => true,
            'email_verified_at' => now(),
        ], ['signature' => self::SIGNATURE]);
        $this->actingAs($admin, 'admin');
        $service = app(DocumentGenerationService::class);

        foreach (DocumentTemplateKey::cases() as $template) {
            // Letters read every defined field, so give each one an empty value.
            $fields = array_fill_keys(array_keys($service->fieldDefinitions($template)), '');
            $html = $service->renderHtml($template, $fields);

            $this->assertSame(1, substr_count($html, self::SIGNATURE), $template->value);
            $this->assertStringContainsString('Alex Admin', $html, $template->value);

            // A form with its own name box holds the name there, not under the signature.
            $nameBoxes = array_intersect(['support_worker_name', 'support_worker', 'completed_by', 'provider_signatory_name'], array_keys($fields));
            if ($nameBoxes !== []) {
                $this->assertStringNotContainsString('Alex Admin · ', $html, $template->value);
            }
        }
    }

    public function test_no_staff_signature_is_added_when_none_is_saved(): void
    {
        $html = app(DocumentGenerationService::class)->renderHtml(DocumentTemplateKey::IncidentReport, []);

        $this->assertStringNotContainsString('alt="Staff signature"', $html);
    }
}
