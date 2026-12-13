<?php

namespace App\Repositories;

use App\Models\MaintenanceJob;
use App\Models\Property;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Repositories\Contracts\MaintenanceJobRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class MaintenanceJobRepository implements MaintenanceJobRepositoryInterface
{
    public function paginateFiltered(?string $search, ?int $propertyId, ?string $priority, string $status, int $perPage = 15): LengthAwarePaginator
    {
        return MaintenanceJob::query()
            ->with(['property:id,name', 'assignee'])
            ->when($propertyId, fn ($query) => $query->where('property_id', $propertyId))
            ->when($priority, fn ($query) => $query->where('priority', $priority))
            ->when($status === 'outstanding', fn ($query) => $query->whereNull('completed_at'))
            ->when($status === 'completed', fn ($query) => $query->whereNotNull('completed_at'))
            ->when($search, function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(function ($query) use ($like) {
                    $query->where('reference', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhere('contractor', 'like', $like)
                        ->orWhereHas('property', fn ($query) => $query->where('name', 'like', $like));
                });
            })
            ->orderByRaw('completed_at is null desc')
            ->orderByDesc('reported_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function paginateForProperty(Property $property, int $perPage = 10): LengthAwarePaginator
    {
        return MaintenanceJob::query()
            ->with('assignee')
            ->where('property_id', $property->id)
            ->orderByRaw('completed_at is null desc')
            ->orderByDesc('reported_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function countOutstanding(): int
    {
        return MaintenanceJob::query()->whereNull('completed_at')->count();
    }

    public function countOutstandingForProperty(Property $property): int
    {
        return MaintenanceJob::query()
            ->where('property_id', $property->id)
            ->whereNull('completed_at')
            ->count();
    }

    public function propertyOptions(): Collection
    {
        return Property::query()->orderBy('name')->get([
            'id',
            'name',
            'maintenance_responsibility',
            'address_line_1',
            'address_line_2',
            'address_line_3',
            'city',
            'county',
            'postcode',
            'country',
        ]);
    }

    public function reportersByProperty(): array
    {
        $grouped = [];

        $rows = Tenancy::query()
            ->join('tenants', 'tenants.id', '=', 'tenancies.tenant_id')
            ->orderBy('tenants.last_name')
            ->orderBy('tenants.first_name')
            ->get([
                'tenancies.property_id as property_id',
                'tenants.id as tenant_id',
                'tenants.first_name',
                'tenants.last_name',
            ]);

        foreach ($rows as $row) {
            $grouped[(string) $row->property_id][(int) $row->tenant_id] = trim($row->first_name.' '.$row->last_name);
        }

        $result = [];

        foreach ($grouped as $propertyId => $tenants) {
            $people = [];

            foreach ($tenants as $id => $name) {
                $people[] = ['id' => $id, 'name' => $name];
            }

            $result[$propertyId] = $people;
        }

        return $result;
    }

    public function reporters(Property $property): Collection
    {
        return Tenant::query()
            ->whereIn('id', function ($query) use ($property) {
                $query->select('tenant_id')
                    ->from('tenancies')
                    ->where('property_id', $property->id);
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();
    }

    public function create(array $attributes): MaintenanceJob
    {
        $job = MaintenanceJob::query()->create($attributes);
        $job->reference = 'M'.str_pad((string) $job->id, 4, '0', STR_PAD_LEFT);
        $job->save();

        return $job->refresh();
    }

    public function update(MaintenanceJob $job, array $attributes): MaintenanceJob
    {
        $job->update($attributes);

        return $job->refresh();
    }

    public function delete(MaintenanceJob $job): void
    {
        $job->delete();
    }

    public function loadForDisplay(MaintenanceJob $job): MaintenanceJob
    {
        return $job->load([
            'property',
            'reportedBy',
            'assignee',
            'creator',
            'photos',
            'quote',
        ]);
    }
}
