<?php

namespace Tests\Feature\Staff;

use App\Models\Staff;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffOperationalAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_dashboard_includes_operational_modules_and_hides_settings(): void
    {
        $staff = $this->makeStaff();

        $this->actingAs($staff, 'staff')
            ->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('Tenants')
            ->assertSee('Properties')
            ->assertSee('Referrals')
            ->assertSee(route('staff.referrals.organisations.index'), false)
            ->assertSee('Maintenance')
            ->assertSee(route('staff.maintenance.index'), false)
            ->assertSee('Council')
            ->assertSee('Support Tickets')
            ->assertSee(route('staff.tenants.index'), false)
            ->assertSee(route('staff.properties.index'), false)
            ->assertDontSee('Settings')
            ->assertDontSee(route('admin.settings.site-settings.index'), false);
    }

    public function test_staff_can_create_a_tenant_on_the_staff_panel(): void
    {
        $staff = $this->makeStaff();

        $this->actingAs($staff, 'staff')
            ->get(route('staff.tenants.create'))
            ->assertOk()
            ->assertSee('Create tenant');

        $this->actingAs($staff, 'staff')
            ->post(route('staff.tenants.store'), [
                'first_name' => 'Jane',
                'last_name' => 'Tenant',
                'mobile_number' => '07123456789',
                'email' => 'jane.tenant@example.com',
            ])
            ->assertRedirect(route('staff.tenants.index'));

        $this->assertDatabaseHas('tenants', [
            'email' => 'jane.tenant@example.com',
        ]);
    }

    public function test_staff_can_open_properties_staff_and_council_modules(): void
    {
        $staff = $this->makeStaff();

        $this->actingAs($staff, 'staff')
            ->get(route('staff.properties.index'))
            ->assertOk()
            ->assertSee('Properties');

        $this->actingAs($staff, 'staff')
            ->get(route('staff.properties.create'))
            ->assertOk()
            ->assertDontSee('Settings → Property Types')
            ->assertSee('An admin needs to add an active property type');

        $this->actingAs($staff, 'staff')
            ->get(route('staff.staff.index'))
            ->assertOk()
            ->assertSee($staff->name);

        $this->actingAs($staff, 'staff')
            ->get(route('staff.council.index'))
            ->assertOk();

        $this->actingAs($staff, 'staff')
            ->get(route('staff.staff.show', $staff))
            ->assertOk()
            ->assertSee($staff->name)
            ->assertDontSee('Update Staff')
            ->assertSee(route('staff.staff.edit', $staff), false)
            ->assertSee('Edit');

        $tenant = Tenant::query()->create([
            'first_name' => 'View',
            'last_name' => 'Only',
            'mobile_number' => '07000000000',
            'email' => 'view.only@example.com',
        ]);

        $this->actingAs($staff, 'staff')
            ->get(route('staff.tenants.show', $tenant))
            ->assertOk()
            ->assertSee('View Only')
            ->assertDontSee('Update Tenant')
            ->assertSee('Onboard to property');
    }

    public function test_staff_cannot_open_or_change_settings_routes(): void
    {
        $staff = $this->makeStaff();

        $this->actingAs($staff, 'staff')
            ->get(route('admin.settings.site-settings.index'))
            ->assertForbidden();

        $this->actingAs($staff, 'staff')
            ->postJson(route('admin.settings.ticket-types.store'), [
                'name' => 'Access',
                'is_active' => 1,
                'sort_order' => 4,
            ])
            ->assertForbidden();

        $this->actingAs($staff, 'staff')
            ->get(route('staff.settings.denied'))
            ->assertForbidden();

        $this->actingAs($staff, 'staff')
            ->post('/staff/settings/admins')
            ->assertForbidden();

        $this->assertDatabaseMissing('ticket_types', ['name' => 'Access']);
    }

    public function test_guests_are_still_sent_to_the_admin_login_for_settings(): void
    {
        $this->get(route('admin.settings.audit-logs.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_tenant_links_stay_on_the_admin_panel(): void
    {
        $admin = \App\Models\Admin::query()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $admin->profile()->create([]);

        $tenant = Tenant::query()->create([
            'first_name' => 'Alice',
            'last_name' => 'Harper',
            'mobile_number' => '07111111111',
            'email' => 'alice.harper@example.com',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.tenants.index'))
            ->assertOk()
            ->assertSee(route('admin.tenants.edit', $tenant), false)
            ->assertDontSee(route('staff.tenants.edit', $tenant), false);
    }

    private function makeStaff(): Staff
    {
        $staff = Staff::query()->create([
            'name' => 'Staff User',
            'email' => 'staff@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $staff->profile()->create([]);

        return $staff;
    }
}
