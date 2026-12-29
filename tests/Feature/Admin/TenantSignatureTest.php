<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Staff;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantSignatureTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->withHeader('X-Requested-With', 'XMLHttpRequest');
        $this->admin = $this->makeAdmin();
    }

    public function test_admin_can_upload_a_tenant_signature_when_creating_a_tenant(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.store'), [
                'first_name' => 'Jane',
                'last_name' => 'Tenant',
                'mobile_number' => '07123456789',
                'email' => 'jane.tenant@example.com',
                'status' => 'looking',
                'signature' => UploadedFile::fake()->image('signature.png'),
            ])
            ->assertRedirect(route('admin.tenants.index'));

        $tenant = Tenant::query()->where('email', 'jane.tenant@example.com')->first();

        $this->assertNotNull($tenant);
        $this->assertNotNull($tenant->signature_path);
        Storage::disk('public')->assertExists($tenant->signature_path);
        $this->assertTrue($tenant->hasSignature());
    }

    public function test_admin_can_replace_and_remove_a_tenant_signature(): void
    {
        $tenant = Tenant::query()->create([
            'first_name' => 'Jane',
            'last_name' => 'Tenant',
            'mobile_number' => '07123456789',
            'email' => 'jane.tenant@example.com',
            'status' => 'looking',
        ]);

        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.tenants.update', $tenant), [
                'first_name' => 'Jane',
                'last_name' => 'Tenant',
                'mobile_number' => '07123456789',
                'email' => 'jane.tenant@example.com',
                'status' => 'looking',
                'signature' => UploadedFile::fake()->image('first.png'),
            ])
            ->assertRedirect(route('admin.tenants.edit', ['tenant' => $tenant, 'tab' => 'overview']));

        $tenant->refresh();
        $firstPath = $tenant->signature_path;
        $this->assertNotNull($firstPath);
        Storage::disk('public')->assertExists($firstPath);

        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.tenants.update', $tenant), [
                'first_name' => 'Jane',
                'last_name' => 'Tenant',
                'mobile_number' => '07123456789',
                'email' => 'jane.tenant@example.com',
                'status' => 'looking',
                'signature' => UploadedFile::fake()->image('second.png'),
            ])
            ->assertRedirect();

        $tenant->refresh();
        $this->assertNotSame($firstPath, $tenant->signature_path);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($tenant->signature_path);

        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.tenants.update', $tenant), [
                'first_name' => 'Jane',
                'last_name' => 'Tenant',
                'mobile_number' => '07123456789',
                'email' => 'jane.tenant@example.com',
                'status' => 'looking',
                'remove_signature' => '1',
            ])
            ->assertRedirect();

        $tenant->refresh();
        $this->assertNull($tenant->signature_path);
    }

    public function test_tenant_edit_and_show_pages_display_the_signature_upload(): void
    {
        $tenant = Tenant::query()->create([
            'first_name' => 'Jane',
            'last_name' => 'Tenant',
            'mobile_number' => '07123456789',
            'email' => 'jane.tenant@example.com',
            'status' => 'looking',
        ]);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.tenants.edit', $tenant))
            ->assertOk()
            ->assertSee('Signature image')
            ->assertSee('name="signature"', false);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.tenants.show', $tenant))
            ->assertOk()
            ->assertSee('Signature');
    }

    public function test_signing_on_screen_keeps_the_uploaded_signature_and_either_can_be_used(): void
    {
        $tenant = $this->makeTenant();
        Storage::disk('public')->put('tenants/signatures/upload.png', 'uploaded');
        $tenant->update(['signature_path' => 'tenants/signatures/upload.png']);

        $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.tenants.signature.store', $tenant), ['signature' => $this->drawnSignature()])
            ->assertOk()
            ->assertJson(['has_signature' => true, 'source' => 'drawn'])
            ->assertJsonPath('urls.upload', '/storage/tenants/signatures/upload.png');

        $tenant->refresh();
        $drawnPath = $tenant->drawn_signature_path;
        Storage::disk('public')->assertExists([$drawnPath, 'tenants/signatures/upload.png']);
        $this->assertSame('/storage/'.$drawnPath, $tenant->signature_url);

        $this->actingAs($this->admin, 'admin')
            ->putJson(route('admin.tenants.signature.update', $tenant), ['source' => 'upload'])
            ->assertOk()
            ->assertJsonPath('source', 'upload');
        $this->assertSame('/storage/tenants/signatures/upload.png', $tenant->refresh()->signature_url);

        // Signing again replaces the earlier drawing only.
        $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.tenants.signature.store', $tenant), ['signature' => $this->drawnSignature()])
            ->assertOk();
        Storage::disk('public')->assertMissing($drawnPath);
        Storage::disk('public')->assertExists('tenants/signatures/upload.png');
    }

    public function test_staff_can_save_a_signature_and_guests_cannot(): void
    {
        $tenant = $this->makeTenant();
        $this->postJson(route('admin.tenants.signature.store', $tenant), ['signature' => $this->drawnSignature()])
            ->assertUnauthorized();

        $staff = Staff::query()->create([
            'name' => 'Staff User',
            'email' => 'staff@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $staff->profile()->create([]);

        $this->actingAs($staff, 'staff')
            ->postJson(route('staff.tenants.signature.store', $tenant), ['signature' => $this->drawnSignature()])
            ->assertOk();
        $this->assertTrue($tenant->refresh()->hasSignature());
    }

    public function test_only_a_real_png_is_accepted_as_a_drawn_signature(): void
    {
        $tenant = $this->makeTenant();

        foreach ([
            '',
            'data:image/png;base64,'.base64_encode('<script>alert(1)</script>'),
            'data:image/svg+xml;base64,'.base64_encode('<svg/>'),
            'data:image/png;base64,***',
        ] as $signature) {
            $this->actingAs($this->admin, 'admin')
                ->postJson(route('admin.tenants.signature.store', $tenant), ['signature' => $signature])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('signature');
        }

        $this->actingAs($this->admin, 'admin')
            ->putJson(route('admin.tenants.signature.update', $tenant), ['source' => 'drawn'])
            ->assertUnprocessable();
        $this->assertFalse($tenant->refresh()->hasSignature());
    }

    public function test_tenant_can_be_created_with_a_drawn_signature_and_it_can_be_removed(): void
    {
        $details = [
            'first_name' => 'Jane',
            'last_name' => 'Tenant',
            'mobile_number' => '07123456789',
            'email' => 'jane.tenant@example.com',
            'status' => 'looking',
        ];

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.store'), $details + ['drawn_signature' => $this->drawnSignature()])
            ->assertRedirect(route('admin.tenants.index'));

        $tenant = Tenant::query()->where('email', 'jane.tenant@example.com')->firstOrFail();
        $path = $tenant->drawn_signature_path;
        Storage::disk('public')->assertExists($path);

        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.tenants.update', $tenant), $details + ['remove_drawn_signature' => '1'])
            ->assertRedirect();
        $this->assertFalse($tenant->refresh()->hasSignature());
        Storage::disk('public')->assertMissing($path);
    }

    private function makeTenant(): Tenant
    {
        return Tenant::query()->create([
            'first_name' => 'Jane',
            'last_name' => 'Tenant',
            'mobile_number' => '07123456789',
            'email' => 'jane.tenant@example.com',
            'status' => 'looking',
        ]);
    }

    private function drawnSignature(): string
    {
        return 'data:image/png;base64,'.base64_encode(UploadedFile::fake()->image('drawn.png', 300, 100)->getContent());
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
