<?php

namespace App\Repositories;

use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\TenantOnboarding;
use App\Repositories\Contracts\PropertyRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class PropertyRepository implements PropertyRepositoryInterface
{
    public function paginateFiltered(?string $column, ?string $search, ?string $occupancy, ?int $propertyTypeId, int $perPage = 15): LengthAwarePaginator
    {
        $allowed = ['name', 'postcode', 'city'];

        return Property::query()
            ->with(['propertyType', 'coverImage', 'currentTenancy.tenant', 'pendingOnboarding.tenant', 'rooms.currentTenancy.tenant', 'rooms.pendingOnboarding.tenant'])
            ->when(
                $search !== null && $search !== '' && $column !== null && in_array($column, $allowed, true),
                fn ($query) => $query->where($column, 'like', '%'.$search.'%')
            )
            ->when($occupancy === 'occupied', fn ($query) => $query->occupied())
            ->when($occupancy === 'vacant', fn ($query) => $query->vacant())
            ->when($occupancy === 'partial', fn ($query) => $query->partiallyOccupied())
            ->when($propertyTypeId, fn ($query) => $query->where('property_type_id', $propertyTypeId))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function countAll(): int
    {
        return Property::query()->count();
    }

    public function countOccupied(): int
    {
        return Property::query()->occupied()->count();
    }

    public function countVacant(): int
    {
        return Property::query()->vacant()->count();
    }

    public function listVacant(): Collection
    {
        return Property::query()
            ->vacant()
            ->orderBy('name')
            ->get();
    }

    public function listAssignable(): Collection
    {
        $reservedRoomIds = TenantOnboarding::query()
            ->whereNull('tenancy_id')
            ->where('status', '!=', 'completed')
            ->whereNotNull('room_id')
            ->pluck('room_id');

        $reservedWholeIds = TenantOnboarding::query()
            ->whereNull('tenancy_id')
            ->where('status', '!=', 'completed')
            ->whereNull('room_id')
            ->whereNotNull('property_id')
            ->pluck('property_id');

        return Property::query()
            ->assignable()
            ->whereNotIn('id', $reservedWholeIds)
            ->with(['rooms' => function ($query) use ($reservedRoomIds) {
                $query->whereDoesntHave('currentTenancy')
                    ->whereNotIn('id', $reservedRoomIds)
                    ->orderBy('sort_order')
                    ->orderBy('id');
            }])
            ->orderBy('name')
            ->get()
            ->filter(function (Property $property) {
                if ($property->isWhole()) {
                    return true;
                }

                return $property->rooms->isNotEmpty();
            })
            ->values();
    }

    public function create(array $data): Property
    {
        return Property::query()->create($data);
    }

    public function update(Property $property, array $data): Property
    {
        $property->update($data);

        return $property->refresh();
    }

    public function delete(Property $property): void
    {
        $property->delete();
    }

    public function addImage(Property $property, array $data): PropertyImage
    {
        return $property->images()->create($data);
    }

    public function nextImageSortOrder(Property $property): int
    {
        return (int) $property->images()->max('sort_order') + 1;
    }

    public function deleteImage(PropertyImage $image): void
    {
        $image->delete();
    }
}
