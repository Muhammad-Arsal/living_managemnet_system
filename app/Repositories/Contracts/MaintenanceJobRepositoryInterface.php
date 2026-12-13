<?php

namespace App\Repositories\Contracts;

use App\Models\MaintenanceJob;
use App\Models\Property;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface MaintenanceJobRepositoryInterface
{
    public function paginateFiltered(?string $search, ?int $propertyId, ?string $priority, string $status, int $perPage = 15): LengthAwarePaginator;

    public function paginateForProperty(Property $property, int $perPage = 10): LengthAwarePaginator;

    public function countOutstanding(): int;

    public function countOutstandingForProperty(Property $property): int;

    /**
     * @return Collection<int, Property>
     */
    public function propertyOptions(): Collection;

    /**
     * @return Collection<int, \App\Models\Tenant>
     */
    public function reporters(Property $property): Collection;

    /**
     * @return array<string, list<array{id: int, name: string}>>
     */
    public function reportersByProperty(): array;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): MaintenanceJob;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(MaintenanceJob $job, array $attributes): MaintenanceJob;

    public function delete(MaintenanceJob $job): void;

    public function loadForDisplay(MaintenanceJob $job): MaintenanceJob;
}
