<?php

namespace Tests\Feature\Admin;

use App\Enums\RentalMode;
use App\Models\Admin;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Services\Admin\OneTimeFormTokenService;
use App\Services\Admin\TenancyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RoomTenancyTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $admin;

    protected PropertyType $propertyType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->makeAdmin();
        $this->propertyType = PropertyType::query()->create([
            'name' => 'House',
            'slug' => 'house',
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    public function test_create_whole_property_has_no_rooms(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.properties.store'), $this->propertyStorePayload())
            ->assertRedirect(route('admin.properties.index'));

        $property = Property::query()->first();
        $this->assertNotNull($property);
        $this->assertSame(RentalMode::Whole, $property->rental_mode);
        $this->assertSame(0, $property->rooms()->count());
    }

    public function test_create_per_room_without_rooms_fails(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.properties.create'))
            ->post(route('admin.properties.store'), $this->propertyStorePayload([
                'rental_mode' => 'per_room',
            ]))
            ->assertRedirect()
            ->assertSessionHasErrors('rooms');
    }

    public function test_create_per_room_with_rooms_persists_rooms(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.properties.store'), $this->propertyStorePayload([
                'rental_mode' => 'per_room',
                'rooms' => [
                    ['name' => 'Room 1'],
                    ['name' => 'Room 2'],
                ],
            ]))
            ->assertRedirect(route('admin.properties.index'));

        $property = Property::query()->first();
        $this->assertNotNull($property);
        $this->assertSame(RentalMode::PerRoom, $property->rental_mode);
        $this->assertSame(2, $property->rooms()->count());
        $this->assertDatabaseHas('rooms', ['property_id' => $property->id, 'name' => 'Room 1']);
    }

    public function test_two_tenants_can_occupy_different_rooms(): void
    {
        $property = $this->createPerRoomProperty();
        $rooms = $property->rooms;
        $first = $this->createTenant(['email' => 'one@example.com', 'mobile_number' => '07111111111']);
        $second = $this->createTenant(['email' => 'two@example.com', 'mobile_number' => '07222222222']);

        $this->allocate($first, $property, $rooms[0], '2026-01-01');
        $this->allocate($second, $property, $rooms[1], '2026-01-02');

        $this->assertSame(2, Tenancy::query()->whereNull('ended_on')->count());
        $this->assertTrue($property->fresh()->isOccupied());
        $this->assertDatabaseHas('tenancies', [
            'room_id' => $rooms[0]->id,
            'active_room_id' => $rooms[0]->id,
            'active_whole_property_id' => null,
        ]);
    }

    public function test_same_tenant_cannot_hold_two_room_tenancies(): void
    {
        $property = $this->createPerRoomProperty();
        $rooms = $property->rooms;
        $tenant = $this->createTenant();

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.properties.rooms.tenancies.store', [$property, $rooms[0]]), [
                'support_staff_id' => $this->supportWorkerId(),
                'tenant_id' => $tenant->id,
                'started_on' => '2026-01-01',
            ])
            ->assertRedirect();

        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.properties.edit', $property))
            ->post(route('admin.properties.rooms.tenancies.store', [$property, $rooms[1]]), [
                'support_staff_id' => $this->supportWorkerId(),
                'tenant_id' => $tenant->id,
                'started_on' => '2026-01-02',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('tenant_id');

        $this->assertSame(0, Tenancy::query()->whereNull('ended_on')->count());
        $this->assertDatabaseCount('tenant_onboardings', 1);
    }

    public function test_second_tenant_cannot_take_occupied_room(): void
    {
        $property = $this->createPerRoomProperty();
        $room = $property->rooms->first();
        $first = $this->createTenant(['email' => 'one@example.com', 'mobile_number' => '07111111111']);
        $second = $this->createTenant(['email' => 'two@example.com', 'mobile_number' => '07222222222']);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.properties.rooms.tenancies.store', [$property, $room]), [
                'support_staff_id' => $this->supportWorkerId(),
                'tenant_id' => $first->id,
                'started_on' => '2026-01-01',
            ]);

        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.properties.edit', $property))
            ->post(route('admin.properties.rooms.tenancies.store', [$property, $room]), [
                'support_staff_id' => $this->supportWorkerId(),
                'tenant_id' => $second->id,
                'started_on' => '2026-02-01',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('room_id');

        $this->assertDatabaseCount('tenancies', 0);
    }

    public function test_cannot_assign_whole_tenancy_on_per_room_property(): void
    {
        $property = $this->createPerRoomProperty();
        $tenant = $this->createTenant();

        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.properties.edit', $property))
            ->post(route('admin.properties.tenancies.store', $property), [
                'support_staff_id' => $this->supportWorkerId(),
                'tenant_id' => $tenant->id,
                'started_on' => '2026-01-01',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('room_id');
    }

    public function test_cannot_assign_room_tenancy_on_whole_property(): void
    {
        $property = $this->createProperty();
        $tenant = $this->createTenant();
        $room = Room::query()->create([
            'property_id' => $property->id,
            'name' => 'Illegal Room',
            'sort_order' => 1,
        ]);

        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.properties.edit', $property))
            ->post(route('admin.properties.rooms.tenancies.store', [$property, $room]), [
                'support_staff_id' => $this->supportWorkerId(),
                'tenant_id' => $tenant->id,
                'started_on' => '2026-01-01',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('room_id');
    }

    public function test_cannot_switch_to_per_room_with_open_tenancy(): void
    {
        $property = $this->createProperty();
        $tenant = $this->createTenant();

        $this->allocate($tenant, $property);

        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.properties.edit', $property))
            ->put(route('admin.properties.update', $property), $this->propertyPayload([
                'rental_mode' => 'per_room',
                'rooms' => [
                    ['name' => 'Room 1'],
                ],
            ]))
            ->assertRedirect()
            ->assertSessionHasErrors('rental_mode');
    }

    public function test_cannot_switch_to_whole_with_room_history(): void
    {
        $property = $this->createPerRoomProperty();
        $room = $property->rooms->first();
        $tenant = $this->createTenant();

        $this->allocate($tenant, $property, $room);

        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.properties.rooms.tenancies.end', [$property, $room]), [
                'ended_on' => '2026-06-01',
            ])
            ->assertRedirect();

        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.properties.edit', $property))
            ->put(route('admin.properties.update', $property), $this->propertyPayload([
                'rental_mode' => 'whole',
            ]))
            ->assertRedirect()
            ->assertSessionHasErrors('rental_mode');
    }

    public function test_can_switch_to_whole_when_rooms_have_no_history(): void
    {
        $property = $this->createPerRoomProperty();

        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.properties.update', $property), $this->propertyPayload([
                'rental_mode' => 'whole',
            ]))
            ->assertRedirect(route('admin.properties.edit', ['property' => $property, 'tab' => 'overview']))
            ->assertSessionHasNoErrors();

        $property->refresh();
        $this->assertSame(RentalMode::Whole, $property->rental_mode);
        $this->assertSame(0, $property->rooms()->count());
    }

    public function test_cannot_delete_room_with_history_or_last_room(): void
    {
        $property = $this->createPerRoomProperty();
        $room = $property->rooms->first();
        $other = $property->rooms->last();
        $tenant = $this->createTenant();

        $this->allocate($tenant, $property, $room);

        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.properties.edit', $property))
            ->delete(route('admin.properties.rooms.destroy', [$property, $room]))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.properties.rooms.destroy', [$property, $other]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $property->rooms()->count());

        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.properties.edit', $property))
            ->delete(route('admin.properties.rooms.destroy', [$property, $room]))
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_room_date_overlap_is_rejected(): void
    {
        $property = $this->createPerRoomProperty();
        $room = $property->rooms->first();
        $first = $this->createTenant(['email' => 'one@example.com', 'mobile_number' => '07111111111']);
        $second = $this->createTenant(['email' => 'two@example.com', 'mobile_number' => '07222222222']);

        $this->allocate($first, $property, $room, '2026-01-01');

        $this->actingAs($this->admin, 'admin')
            ->put(route('admin.properties.rooms.tenancies.end', [$property, $room]), [
                'ended_on' => '2026-06-01',
            ]);

        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.properties.edit', $property))
            ->post(route('admin.properties.rooms.tenancies.store', [$property, $room]), [
                'support_staff_id' => $this->supportWorkerId(),
                'tenant_id' => $second->id,
                'started_on' => '2026-05-01',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('started_on');
    }

    public function test_tenant_side_assign_requires_room_for_per_room_property(): void
    {
        $property = $this->createPerRoomProperty();
        $room = $property->rooms->first();
        $tenant = $this->createTenant();

        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.tenants.edit', $tenant))
            ->post(route('admin.tenants.tenancies.store', $tenant), [
                'support_staff_id' => $this->supportWorkerId(),
                'property_id' => $property->id,
                'started_on' => '2026-01-01',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['room_id' => 'Room is required.']);

        $this->actingAs($this->admin, 'admin')
            ->from(route('admin.tenants.edit', $tenant))
            ->followingRedirects()
            ->post(route('admin.tenants.tenancies.store', $tenant), [
                'support_staff_id' => $this->supportWorkerId(),
                'property_id' => $property->id,
                'room_id' => $room->id,
            ])
            ->assertOk()
            ->assertSee('Move-in date is required.')
            ->assertDontSee('started on');

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tenants.tenancies.store', $tenant), [
                'support_staff_id' => $this->supportWorkerId(),
                'property_id' => $property->id,
                'room_id' => $room->id,
                'started_on' => '2026-01-01',
            ])
            ->assertRedirect(route('admin.tenants.onboarding.show', ['tenant' => $tenant, 'step' => 1]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('tenancies', 0);
        $this->assertDatabaseHas('tenant_onboardings', [
            'tenant_id' => $tenant->id,
            'room_id' => $room->id,
            'tenancy_id' => null,
        ]);
    }

    public function test_partial_occupancy_label(): void
    {
        $property = $this->createPerRoomProperty();
        $tenant = $this->createTenant();

        $this->allocate($tenant, $property, $property->rooms->first());

        $property->refresh()->load('rooms.currentTenancy');
        $this->assertTrue($property->isPartiallyOccupied());
        $this->assertSame('Partially occupied', $property->occupancyLabel());
        $this->assertSame('1 occupied, 1 empty', $property->occupancySummary());

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.properties.index'))
            ->assertOk()
            ->assertSee('1 occupied, 1 empty')
            ->assertSee($tenant->full_name)
            ->assertSee($tenant->mobile_number)
            ->assertSee('Room 2')
            ->assertSee('"vacant":true', false);
    }

    public function test_vacant_rooms_show_onboard_tenant(): void
    {
        $property = $this->createPerRoomProperty();
        $this->createTenant();

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.properties.show', $property))
            ->assertOk()
            ->assertSee('Onboard tenant')
            ->assertDontSee('Assign tenant');

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.properties.edit', ['property' => $property, 'tab' => 'rooms']))
            ->assertOk()
            ->assertSee('Onboard tenant')
            ->assertSee('Move-in date');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function propertyPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => '4 Room House',
            'property_type_id' => $this->propertyType->id,
            'rental_mode' => 'whole',
            'address_line_1' => '4 Room Street',
            'city' => 'Leeds',
            'postcode' => 'LS1 1AA',
            'country' => 'United Kingdom',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function propertyStorePayload(array $overrides = []): array
    {
        return array_merge($this->propertyPayload($overrides), [
            'form_token' => app(OneTimeFormTokenService::class)->issue('property_create'),
            'draft_token' => (string) Str::uuid(),
        ]);
    }

    private function createProperty(): Property
    {
        return Property::query()->create($this->propertyPayload());
    }

    private function createPerRoomProperty(): Property
    {
        $property = Property::query()->create($this->propertyPayload([
            'rental_mode' => 'per_room',
        ]));

        $property->rooms()->create(['name' => 'Room 1', 'sort_order' => 1]);
        $property->rooms()->create(['name' => 'Room 2', 'sort_order' => 2]);

        return $property->fresh(['rooms']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createTenant(array $overrides = []): Tenant
    {
        return Tenant::query()->create(array_merge([
            'first_name' => 'Jane',
            'last_name' => 'Tenant',
            'mobile_number' => '07123456789',
            'email' => 'jane.tenant@example.com',
        ], $overrides));
    }

    private function allocate(Tenant $tenant, Property $property, ?Room $room = null, string $startedOn = '2026-01-01'): void
    {
        app(TenancyService::class)->assign($property, $tenant, $startedOn, $room);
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
}
