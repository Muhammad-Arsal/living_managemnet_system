<?php

namespace App\Services\Admin;

use App\Enums\RentalMode;
use App\Enums\TenantStatus;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Repositories\Contracts\TenancyRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TenancyService
{
    public function __construct(
        private readonly TenancyRepositoryInterface $tenancyRepository,
        private readonly TenantRepositoryInterface $tenantRepository,
    ) {}

    public function assignWhole(Property $property, Tenant $tenant, string $startedOn, int $visitsPerWeek = 0): Tenancy
    {
        if ($property->rental_mode !== RentalMode::Whole) {
            throw ValidationException::withMessages([
                'tenant_id' => 'This property is rented per room. Assign a tenant to a specific room.',
            ]);
        }

        if ($this->tenancyRepository->currentForProperty($property)) {
            throw ValidationException::withMessages([
                'tenant_id' => 'This property already has a current tenant. End that tenancy first.',
            ]);
        }

        $this->assertTenantAvailable($tenant);
        $this->assertTenantDateOk($tenant, $startedOn);
        $this->assertVisitsPerWeek($visitsPerWeek);

        if ($this->tenancyRepository->propertyHasOverlap($property, $startedOn)) {
            throw ValidationException::withMessages([
                'started_on' => 'Move-in date overlaps a previous tenancy on this property.',
            ]);
        }

        try {
            return DB::transaction(function () use ($property, $tenant, $startedOn, $visitsPerWeek) {
                $tenancy = $this->tenancyRepository->create([
                    'property_id' => $property->id,
                    'room_id' => null,
                    'tenant_id' => $tenant->id,
                    'started_on' => $startedOn,
                    'ended_on' => null,
                    'visits_per_week' => $visitsPerWeek,
                ]);

                $this->tenantRepository->update($tenant, [
                    'status' => TenantStatus::Current->value,
                ]);

                return $tenancy;
            });
        } catch (QueryException) {
            throw ValidationException::withMessages([
                'tenant_id' => 'This property already has a current tenant, or this tenant already has a current tenancy.',
            ]);
        }
    }

    public function assignRoom(Property $property, Room $room, Tenant $tenant, string $startedOn, int $visitsPerWeek = 0): Tenancy
    {
        if ($property->rental_mode !== RentalMode::PerRoom) {
            throw ValidationException::withMessages([
                'room_id' => 'This property is rented as a Whole Property. Assign a tenant to the property, not a room.',
            ]);
        }

        if ((int) $room->property_id !== (int) $property->id) {
            throw ValidationException::withMessages([
                'room_id' => 'The selected room does not belong to this property.',
            ]);
        }

        if ($this->tenancyRepository->currentForRoom($room)) {
            throw ValidationException::withMessages([
                'room_id' => 'This room already has a current tenant. End that tenancy first.',
            ]);
        }

        $this->assertTenantAvailable($tenant);
        $this->assertTenantDateOk($tenant, $startedOn);
        $this->assertVisitsPerWeek($visitsPerWeek);

        if ($this->tenancyRepository->roomHasOverlap($room, $startedOn)) {
            throw ValidationException::withMessages([
                'started_on' => 'Move-in date overlaps a previous tenancy on this room.',
            ]);
        }

        try {
            return DB::transaction(function () use ($property, $room, $tenant, $startedOn, $visitsPerWeek) {
                $tenancy = $this->tenancyRepository->create([
                    'property_id' => $property->id,
                    'room_id' => $room->id,
                    'tenant_id' => $tenant->id,
                    'started_on' => $startedOn,
                    'ended_on' => null,
                    'visits_per_week' => $visitsPerWeek,
                ]);

                $this->tenantRepository->update($tenant, [
                    'status' => TenantStatus::Current->value,
                ]);

                return $tenancy;
            });
        } catch (QueryException) {
            throw ValidationException::withMessages([
                'room_id' => 'This room already has a current tenant, or this tenant already has a current tenancy.',
            ]);
        }
    }

    public function assign(Property $property, Tenant $tenant, string $startedOn, ?Room $room = null, int $visitsPerWeek = 0): Tenancy
    {
        if ($property->isPerRoom()) {
            if ($room === null) {
                throw ValidationException::withMessages([
                    'room_id' => 'Room is required.',
                ]);
            }

            return $this->assignRoom($property, $room, $tenant, $startedOn, $visitsPerWeek);
        }

        if ($room !== null) {
            throw ValidationException::withMessages([
                'room_id' => 'This property is rented as a whole, so a room is not used.',
            ]);
        }

        return $this->assignWhole($property, $tenant, $startedOn, $visitsPerWeek);
    }

    public function assertCanAssign(Property $property, Tenant $tenant, string $startedOn, ?Room $room = null, int $visitsPerWeek = 0): void
    {
        $this->assertVisitsPerWeek($visitsPerWeek);
        $this->assertTenantAvailable($tenant);
        $this->assertTenantDateOk($tenant, $startedOn);

        if ($property->isPerRoom()) {
            if ($room === null) {
                throw ValidationException::withMessages([
                    'room_id' => 'Room is required.',
                ]);
            }

            if ((int) $room->property_id !== (int) $property->id) {
                throw ValidationException::withMessages([
                    'room_id' => 'Choose a room that belongs to this property.',
                ]);
            }

            if ($this->tenancyRepository->currentForRoom($room)) {
                throw ValidationException::withMessages([
                    'room_id' => 'This room already has a current tenant. End that tenancy first.',
                ]);
            }

            if ($this->tenancyRepository->roomHasOverlap($room, $startedOn)) {
                throw ValidationException::withMessages([
                    'started_on' => 'Move-in date overlaps a previous tenancy on this room.',
                ]);
            }

            return;
        }

        if ($room !== null) {
            throw ValidationException::withMessages([
                'room_id' => 'This property is rented as a whole, so a room is not used.',
            ]);
        }

        if ($this->tenancyRepository->currentForProperty($property)) {
            throw ValidationException::withMessages([
                'property_id' => 'This property already has a current tenant. End that tenancy first.',
            ]);
        }

        if ($this->tenancyRepository->propertyHasOverlap($property, $startedOn)) {
            throw ValidationException::withMessages([
                'started_on' => 'Move-in date overlaps a previous tenancy on this property.',
            ]);
        }
    }

    public function updateVisitsPerWeek(Tenancy $tenancy, int $visitsPerWeek): Tenancy
    {
        if (! $tenancy->isCurrent()) {
            throw ValidationException::withMessages([
                'visits_per_week' => 'Only a current tenancy can change visit frequency.',
            ]);
        }

        $this->assertVisitsPerWeek($visitsPerWeek);

        $tenancy->forceFill([
            'visits_per_week' => $visitsPerWeek,
        ])->save();

        return $tenancy->refresh();
    }

    private function assertVisitsPerWeek(int $visitsPerWeek): void
    {
        if ($visitsPerWeek < 0 || $visitsPerWeek > 7) {
            throw ValidationException::withMessages([
                'visits_per_week' => 'Support visits per week must be between 0 and 7.',
            ]);
        }
    }

    public function endCurrentWhole(Property $property, string $endedOn): Tenancy
    {
        if ($property->rental_mode !== RentalMode::Whole) {
            throw ValidationException::withMessages([
                'ended_on' => 'End each room tenancy separately on this property.',
            ]);
        }

        $tenancy = $this->tenancyRepository->currentForProperty($property);

        if ($tenancy === null) {
            throw ValidationException::withMessages([
                'ended_on' => 'This property does not have a current tenant.',
            ]);
        }

        return $this->endTenancy($tenancy, $endedOn);
    }

    public function endCurrentRoom(Room $room, string $endedOn): Tenancy
    {
        $tenancy = $this->tenancyRepository->currentForRoom($room);

        if ($tenancy === null) {
            throw ValidationException::withMessages([
                'ended_on' => 'This room does not have a current tenant.',
            ]);
        }

        return $this->endTenancy($tenancy, $endedOn);
    }

    public function endCurrent(Property $property, string $endedOn): Tenancy
    {
        return $this->endCurrentWhole($property, $endedOn);
    }

    public function endCurrentForTenant(Tenant $tenant, string $endedOn): Tenancy
    {
        $tenancy = $this->tenancyRepository->currentForTenant($tenant);

        if ($tenancy === null) {
            throw ValidationException::withMessages([
                'ended_on' => 'This tenant does not have a current property.',
            ]);
        }

        return $this->endTenancy($tenancy, $endedOn);
    }

    private function endTenancy(Tenancy $tenancy, string $endedOn): Tenancy
    {
        if ($tenancy->started_on->toDateString() > $endedOn) {
            throw ValidationException::withMessages([
                'ended_on' => 'The end date must be on or after the tenancy start date.',
            ]);
        }

        return DB::transaction(function () use ($tenancy, $endedOn) {
            $ended = $this->tenancyRepository->end($tenancy, $endedOn);
            $tenant = $ended->tenant;

            if ($tenant !== null) {
                $this->tenantRepository->update($tenant, [
                    'status' => TenantStatus::Past->value,
                ]);
            }

            return $ended;
        });
    }

    private function assertTenantAvailable(Tenant $tenant): void
    {
        if ($this->tenancyRepository->currentForTenant($tenant)) {
            throw ValidationException::withMessages([
                'tenant_id' => 'This tenant already has a current tenancy.',
            ]);
        }
    }

    private function assertTenantDateOk(Tenant $tenant, string $startedOn): void
    {
        if ($this->tenancyRepository->tenantHasOverlap($tenant, $startedOn)) {
            throw ValidationException::withMessages([
                'started_on' => 'Move-in date overlaps a previous tenancy for this tenant.',
            ]);
        }
    }
}
