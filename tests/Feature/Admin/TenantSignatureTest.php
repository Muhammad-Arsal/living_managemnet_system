<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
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
