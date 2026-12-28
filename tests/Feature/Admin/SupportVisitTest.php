<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Services\Support\SupportSessionVisitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SupportVisitTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $admin;

    protected PropertyType $propertyType;

    protected Property $property;

    protected Tenant $tenant;

    protected Tenancy $tenancy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->makeAdmin();
        $this->propertyType = PropertyType::query()->create([
            'name' => 'Flat',
            'slug' => 'flat',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->property = Property::query()->create([
            'property_type_id' => $this->propertyType->id,
            'rental_mode' => 'whole',
            'name' => 'Oak House',
            'address_line_1' => '1 Oak Road',
            'city' => 'Coventry',
            'postcode' => 'CV1 1AA',
            'country' => 'United Kingdom',
        ]);

        $this->tenant = Tenant::query()->create([
            'first_name' => 'Jane',
            'last_name' => 'Resident',
            'email' => 'jane.visit@example.com',
            'mobile_number' => '07123456789',
        ]);

        $this->tenancy = Tenancy::query()->create([
            'tenant_id' => $this->tenant->id,
            'property_id' => $this->property->id,
            'room_id' => null,
            'started_on' => now()->subWeek()->toDateString(),
            'ended_on' => null,
            'visits_per_week' => 2,
        ]);
    }

    public function test_assigning_tenancy_stores_visit_frequency(): void
    {
        $tenant = Tenant::query()->create([
            'first_name' => 'Sam',
            'last_name' => 'New',
            'email' => 'sam.new@example.com',
            'mobile_number' => '07999999999',
        ]);

        $property = Property::query()->create([
            'property_type_id' => $this->propertyType->id,
            'rental_mode' => 'whole',
            'name' => 'Pine House',
            'address_line_1' => '2 Pine Road',
            'city' => 'Coventry',
            'postcode' => 'CV1 2BB',
            'country' => 'United Kingdom',
        ]);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.properties.tenancies.store', $property), [
                'tenant_id' => $tenant->id,
                'started_on' => now()->toDateString(),
                'visits_per_week' => 2,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tenant_onboardings', [
            'tenant_id' => $tenant->id,
            'property_id' => $property->id,
            'visits_per_week' => 2,
            'tenancy_id' => null,
        ]);
        $this->assertDatabaseCount('tenancies', 1);
    }

    public function test_dashboard_lists_due_support_visits_and_marking_clears_when_target_met(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Support visits due', false)
            ->assertSee('Jane Resident', false);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.support-visits.store', $this->tenancy))
            ->assertRedirect();

        $this->assertEquals(1, app(SupportSessionVisitService::class)->countDue());

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.support-visits.store', $this->tenancy))
            ->assertRedirect();

        $this->assertEquals(0, app(SupportSessionVisitService::class)->countDue());
    }

    public function test_support_visit_reminder_command_marks_week_sent(): void
    {
        Mail::fake();

        Artisan::call('support-visits:send-reminders');

        $this->tenancy->refresh();
        $this->assertNotNull($this->tenancy->support_visit_reminder_week);
    }

    private function makeAdmin(): Admin
    {
        $admin = Admin::query()->create([
            'name' => 'Admin User',
            'email' => 'admin-visits@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $admin->profile()->create([]);

        return $admin;
    }
}
