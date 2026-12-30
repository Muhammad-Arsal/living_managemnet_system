<?php

namespace Tests\Feature\Admin;

use App\Enums\SupportDutyType;
use App\Models\Admin;
use App\Models\Document;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\Staff;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Services\Support\SupportDutyService;
use App\Services\Support\SupportSessionVisitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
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

        Storage::fake('local');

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
            'housing_checks_per_week' => 0,
            'support_plan_reviewed_on' => now()->toDateString(),
            'risk_assessment_reviewed_on' => now()->toDateString(),
            'resident_review_reviewed_on' => now()->toDateString(),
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
                'support_staff_id' => $this->supportWorkerId(),
                'tenant_id' => $tenant->id,
                'started_on' => now()->toDateString(),
                'visits_per_week' => 2,
                'housing_checks_per_week' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tenant_onboardings', [
            'tenant_id' => $tenant->id,
            'property_id' => $property->id,
            'visits_per_week' => 2,
            'housing_checks_per_week' => 1,
            'tenancy_id' => null,
        ]);
        $this->assertDatabaseCount('tenancies', 1);
    }

    public function test_dashboard_lists_due_support_visits_and_saving_document_clears_when_target_met(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Support visits due', false)
            ->assertSee('My support visits', false)
            ->assertSee('Company support visits', false)
            ->assertSee('Jane Resident', false);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.support-visits.complete.store', [$this->tenancy, SupportDutyType::SupportSession->value]), [
                'document' => UploadedFile::fake()->create('rh13-one.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect();

        $this->assertEquals(1, app(SupportDutyService::class)->countDue(SupportDutyType::SupportSession));
        $this->assertEquals(1, app(SupportSessionVisitService::class)->countDue());

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.support-visits.complete.store', [$this->tenancy, SupportDutyType::SupportSession->value]), [
                'document' => UploadedFile::fake()->create('rh13-two.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect();

        $this->assertEquals(0, app(SupportDutyService::class)->countDue(SupportDutyType::SupportSession));
        $this->assertEquals(0, app(SupportSessionVisitService::class)->countDue());
        $this->assertSame(2, Document::query()->where('documentable_id', $this->tenant->id)->count());
    }

    public function test_zero_times_a_week_and_review_tracking_are_shown(): void
    {
        $this->tenancy->forceFill([
            'visits_per_week' => 0,
            'housing_checks_per_week' => 0,
            'support_plan_reviewed_on' => now()->subMonths(3)->toDateString(),
            'risk_assessment_reviewed_on' => now()->subMonths(4)->toDateString(),
            'resident_review_reviewed_on' => now()->subMonths(3)->toDateString(),
        ])->save();

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.support-visits.index'))
            ->assertOk()
            ->assertSee('Support plan review (RH11)', false)
            ->assertSee('Risk assessment review (RH9 and RH10)', false)
            ->assertSee('Resident review (RH12)', false)
            ->assertDontSee('Support session (RH13)', false);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.tenants.edit', $this->tenant))
            ->assertOk()
            ->assertSee('0 times a week', false);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.tenants.show', $this->tenant))
            ->assertOk()
            ->assertSee('Resident review', false);
    }

    public function test_saving_review_requires_documents_and_clears_notification(): void
    {
        $this->tenancy->forceFill([
            'visits_per_week' => 0,
            'support_plan_reviewed_on' => now()->subMonths(3)->toDateString(),
        ])->save();

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.support-visits.complete.store', [$this->tenancy, SupportDutyType::SupportPlanReview->value]), [])
            ->assertSessionHasErrors('document');

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.support-visits.complete.store', [$this->tenancy, SupportDutyType::SupportPlanReview->value]), [
                'document' => UploadedFile::fake()->create('rh11.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect();

        $this->assertEquals(0, app(SupportDutyService::class)->countDue(SupportDutyType::SupportPlanReview));
        $this->tenancy->refresh();
        $this->assertSame(now()->toDateString(), $this->tenancy->support_plan_reviewed_on->toDateString());
    }

    public function test_saving_rh12_resident_review_clears_the_three_month_notification(): void
    {
        $this->tenancy->forceFill([
            'visits_per_week' => 0,
            'resident_review_reviewed_on' => now()->subMonths(3)->toDateString(),
        ])->save();

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Resident reviews', false)
            ->assertSee('Resident review (RH12)', false);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.support-visits.complete.store', [$this->tenancy, SupportDutyType::ResidentReview->value]), [])
            ->assertSessionHasErrors('document');

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.support-visits.complete.store', [$this->tenancy, SupportDutyType::ResidentReview->value]), [
                'document' => UploadedFile::fake()->create('rh12.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect();

        $this->assertEquals(0, app(SupportDutyService::class)->countDue(SupportDutyType::ResidentReview));
        $this->tenancy->refresh();
        $this->assertSame(now()->toDateString(), $this->tenancy->resident_review_reviewed_on->toDateString());
    }

    public function test_staff_can_open_own_and_company_support_visits(): void
    {
        $worker = $this->makeStaff('worker@example.com', 'Alex Worker');
        $other = $this->makeStaff('other@example.com', 'Sam Other');

        $this->tenancy->forceFill(['support_staff_id' => $worker->id])->save();

        $otherTenant = Tenant::query()->create([
            'first_name' => 'Other',
            'last_name' => 'Resident',
            'email' => 'other.resident@example.com',
            'mobile_number' => '07000000000',
        ]);
        $otherProperty = Property::query()->create([
            'property_type_id' => $this->propertyType->id,
            'rental_mode' => 'whole',
            'name' => 'Elm House',
            'address_line_1' => '3 Elm Road',
            'city' => 'Coventry',
            'postcode' => 'CV1 3CC',
            'country' => 'United Kingdom',
        ]);
        Tenancy::query()->create([
            'tenant_id' => $otherTenant->id,
            'property_id' => $otherProperty->id,
            'started_on' => now()->subWeek()->toDateString(),
            'visits_per_week' => 1,
            'housing_checks_per_week' => 0,
            'support_staff_id' => $other->id,
            'support_plan_reviewed_on' => now()->toDateString(),
            'risk_assessment_reviewed_on' => now()->toDateString(),
            'resident_review_reviewed_on' => now()->toDateString(),
        ]);

        $this->actingAs($worker, 'staff')
            ->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('My support visits', false)
            ->assertSee('Company support visits', false)
            ->assertSee('Support sessions', false);

        $this->actingAs($worker, 'staff')
            ->get(route('staff.support-visits.mine'))
            ->assertOk()
            ->assertSee('Jane Resident', false)
            ->assertDontSee('Other Resident', false);

        $this->actingAs($worker, 'staff')
            ->get(route('staff.support-visits.company'))
            ->assertOk()
            ->assertSee('Alex Worker', false)
            ->assertSee('Sam Other', false);

        $this->actingAs($worker, 'staff')
            ->get(route('staff.support-visits.worker', $other))
            ->assertOk()
            ->assertSee('Other Resident', false)
            ->assertDontSee('Jane Resident', false);
    }

    public function test_support_visit_reminder_command_marks_week_sent(): void
    {
        Mail::fake();

        Artisan::call('support-visits:send-reminders');

        $this->tenancy->refresh();
        $this->assertNotNull($this->tenancy->support_visit_reminder_week);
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
            'email' => 'admin-visits@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $admin->profile()->create([]);

        return $admin;
    }

    private function makeStaff(string $email, string $name): Staff
    {
        $staff = Staff::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
            'is_active' => true,
        ]);
        $staff->profile()->create([]);

        return $staff;
    }
}
