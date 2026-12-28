<?php

namespace Tests\Feature\Maintenance;

use App\Mail\TemplateMailable;
use App\Models\Admin;
use App\Models\Council;
use App\Models\MaintenanceJob;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MaintenanceJobTest extends TestCase
{
    use RefreshDatabase;

    private PropertyType $propertyType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->propertyType = PropertyType::query()->create([
            'name' => 'House',
            'slug' => 'house',
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    public function test_admin_records_a_job_and_completing_it_clears_the_outstanding_list(): void
    {
        Storage::fake('local');
        $admin = $this->makeAdmin();
        $property = $this->createProperty();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.maintenance.store', $property), [
                'description' => 'Kitchen tap will not stop dripping.',
                'type' => 'reported_issue',
                'priority' => 'high',
                'contractor' => 'Northside Heating',
                'estimated_cost' => '95.50',
                'photos' => [UploadedFile::fake()->image('tap.jpg')],
            ])
            ->assertRedirect();

        $job = MaintenanceJob::query()->firstOrFail();
        $this->assertSame('M'.str_pad((string) $job->id, 4, '0', STR_PAD_LEFT), $job->reference);
        $this->assertNull($job->completed_at);
        $this->assertSame(1, $job->photos()->count());
        $this->assertSame('photo', $job->photos()->first()->category);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.maintenance.index'))
            ->assertOk()
            ->assertSee('Kitchen tap will not stop dripping.')
            ->assertSee('Add job')
            ->assertSee(route('admin.maintenance.start'), false)
            ->assertSee($job->reference);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Outstanding maintenance')
            ->assertSee('Jobs not yet completed');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.properties.edit', $property))
            ->assertOk()
            ->assertSee('Maintenance')
            ->assertSee('Maintenance covered by Future With Rneyz Housing')
            ->assertSee($job->reference);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.maintenance.update', [$property, $job]), [
                'description' => 'Kitchen tap will not stop dripping.',
                'type' => 'reported_issue',
                'priority' => 'high',
                'contractor' => 'Northside Heating',
                'completed' => '1',
            ])
            ->assertRedirect(route('admin.maintenance.show', [$property, $job]));

        $this->assertNotNull($job->refresh()->completed_at);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.maintenance.index'))
            ->assertOk()
            ->assertDontSee('Kitchen tap will not stop dripping.');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.maintenance.index', ['status' => 'completed']))
            ->assertOk()
            ->assertSee('Kitchen tap will not stop dripping.');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.properties.update', $property), $this->propertyPayload([
                'maintenance_responsibility' => 'landlord',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('landlord', $property->refresh()->maintenance_responsibility->value);
    }

    public function test_staff_manage_jobs_on_the_staff_panel(): void
    {
        $admin = $this->makeAdmin();
        $staff = $this->makeStaff();
        $property = $this->createProperty('14 Mill Lane');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.maintenance.store', $property), [
                'description' => 'Front door lock is stiff.',
                'type' => 'routine',
                'priority' => 'medium',
            ])
            ->assertRedirect();

        $job = MaintenanceJob::query()->firstOrFail();

        $this->actingAs($staff, 'staff')
            ->get(route('staff.maintenance.index'))
            ->assertOk()
            ->assertSee('Front door lock is stiff.')
            ->assertSee(route('staff.maintenance.start'), false)
            ->assertSee(route('staff.maintenance.show', [$property, $job]), false)
            ->assertDontSee(route('admin.maintenance.show', [$property, $job]), false);

        $this->actingAs($staff, 'staff')
            ->get(route('staff.maintenance.show', [$property, $job]))
            ->assertOk()
            ->assertSee('Front door lock is stiff.')
            ->assertDontSee('Remove job')
            ->assertSee(route('staff.maintenance.edit', [$property, $job]), false)
            ->assertSee('Edit');

        $this->actingAs($staff, 'staff')
            ->get(route('staff.maintenance.edit', [$property, $job]))
            ->assertOk()
            ->assertSee('Tick this when the work is finished. The time is saved automatically, and the job leaves the outstanding list.');

        $this->actingAs($staff, 'staff')
            ->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('Outstanding maintenance')
            ->assertSee(route('staff.maintenance.index'), false);
    }

    public function test_a_job_cannot_be_opened_under_the_wrong_property(): void
    {
        $admin = $this->makeAdmin();
        $property = $this->createProperty('11 Alexander Terrace');
        $other = $this->createProperty('2 Brook Street');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.maintenance.store', $property), [
                'description' => 'Window in the back bedroom will not close.',
                'type' => 'reported_issue',
                'priority' => 'urgent',
            ]);

        $job = MaintenanceJob::query()->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.maintenance.show', [$other, $job]))
            ->assertNotFound();
    }

    public function test_council_and_guests_cannot_open_maintenance(): void
    {
        $council = Council::query()->create([
            'name' => 'Council User',
            'email' => 'council-maintenance@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $council->profile()->create([]);

        $this->get(route('admin.maintenance.index'))
            ->assertRedirect(route('admin.login'));

        $this->actingAs($council, 'council')
            ->get(route('admin.maintenance.index'))
            ->assertRedirect(route('admin.login'));

        $this->actingAs($council, 'council')
            ->get(route('council.dashboard'))
            ->assertOk()
            ->assertDontSee(route('admin.maintenance.index'), false)
            ->assertDontSee(route('staff.maintenance.index'), false);

        $this->assertFalse(app('router')->has('council.maintenance.index'));
    }

    public function test_admin_records_a_job_from_the_list_on_one_page(): void
    {
        $admin = $this->makeAdmin();
        $property = $this->createProperty('11 Alexander Terrace');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.maintenance.index'))
            ->assertOk()
            ->assertSee('data-search-select', false)
            ->assertSee('Search properties', false);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.maintenance.start'))
            ->assertOk()
            ->assertSee('Save job')
            ->assertSee('What needs doing')
            ->assertSee('11 Alexander Terrace')
            ->assertSee('12 High Street, Manchester, M1 1AE, United Kingdom', false)
            ->assertSee('Search properties', false)
            ->assertDontSee('Choose the property this repair belongs to.');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.maintenance.record'), [
                'property_id' => $property->id,
                'description' => 'Boiler is not firing.',
                'type' => 'reported_issue',
                'priority' => 'high',
            ])
            ->assertRedirect();

        $this->assertSame($property->id, MaintenanceJob::query()->firstOrFail()->property_id);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.maintenance.start'))
            ->post(route('admin.maintenance.record'), [
                'description' => 'Boiler is not firing.',
                'type' => 'reported_issue',
                'priority' => 'high',
            ])
            ->assertRedirect(route('admin.maintenance.start'))
            ->assertSessionHasErrors('property_id');
    }

    public function test_assigning_a_job_emails_that_person_and_not_the_same_person_again(): void
    {
        Mail::fake();
        $admin = $this->makeAdmin();
        $staff = $this->makeStaff();
        $other = $this->makeStaff('other-maintenance@example.com', 'Other Staff');
        $property = $this->createProperty('Ash Lodge');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.maintenance.store', $property), [
                'description' => 'Boiler is not firing.',
                'type' => 'reported_issue',
                'priority' => 'high',
                'assignee' => 'staff:'.$staff->id,
            ])
            ->assertRedirect();

        $job = MaintenanceJob::query()->firstOrFail();

        Mail::assertSent(TemplateMailable::class, function (TemplateMailable $mail) use ($staff, $job) {
            return $mail->hasTo($staff->email)
                && str_contains($mail->subject, $job->reference)
                && str_contains($mail->emailContent, 'Ash Lodge');
        });

        $this->actingAs($admin, 'admin')
            ->put(route('admin.maintenance.update', [$property, $job]), [
                'description' => 'Boiler is not firing.',
                'type' => 'reported_issue',
                'priority' => 'high',
                'assignee' => 'staff:'.$staff->id,
            ])
            ->assertRedirect();

        Mail::assertSent(TemplateMailable::class, 1);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.maintenance.update', [$property, $job]), [
                'description' => 'Boiler is not firing.',
                'type' => 'reported_issue',
                'priority' => 'high',
                'assignee' => 'staff:'.$other->id,
            ])
            ->assertRedirect();

        Mail::assertSent(TemplateMailable::class, function (TemplateMailable $mail) use ($other) {
            return $mail->hasTo($other->email);
        });

        $this->actingAs($admin, 'admin')
            ->post(route('admin.maintenance.store', $property), [
                'description' => 'I will deal with this myself.',
                'type' => 'routine',
                'priority' => 'low',
                'assignee' => 'admin:'.$admin->id,
            ])
            ->assertRedirect();

        Mail::assertNotSent(TemplateMailable::class, function (TemplateMailable $mail) use ($admin) {
            return $mail->hasTo($admin->email);
        });
    }

    public function test_estimated_cost_rejects_text_that_is_not_money(): void
    {
        $admin = $this->makeAdmin();
        $property = $this->createProperty();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.maintenance.create', $property))
            ->post(route('admin.maintenance.store', $property), [
                'description' => 'Kitchen tap will not stop dripping.',
                'type' => 'reported_issue',
                'priority' => 'high',
                'estimated_cost' => 'one hundred',
            ])
            ->assertRedirect(route('admin.maintenance.create', $property))
            ->assertSessionHasErrors('estimated_cost');

        $this->assertSame(0, MaintenanceJob::query()->count());

        $this->actingAs($admin, 'admin')
            ->post(route('admin.maintenance.store', $property), [
                'description' => 'Kitchen tap will not stop dripping.',
                'type' => 'reported_issue',
                'priority' => 'high',
                'estimated_cost' => ' 180.50 ',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('180.50', MaintenanceJob::query()->firstOrFail()->estimated_cost);
    }

    private function createProperty(string $name = '12 High Street'): Property
    {
        return Property::query()->create($this->propertyPayload(['name' => $name]));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function propertyPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => '12 High Street',
            'property_type_id' => $this->propertyType->id,
            'rental_mode' => 'whole',
            'address_line_1' => '12 High Street',
            'city' => 'Manchester',
            'postcode' => 'M1 1AE',
            'country' => 'United Kingdom',
        ], $overrides);
    }

    private function makeAdmin(): Admin
    {
        $admin = Admin::query()->create([
            'name' => 'Admin User',
            'email' => 'admin-maintenance@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $admin->profile()->create([]);

        return $admin;
    }

    private function makeStaff(string $email = 'staff-maintenance@example.com', string $name = 'Staff User'): Staff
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
