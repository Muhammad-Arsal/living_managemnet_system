<?php

namespace App\Repositories\Contracts;

use App\Models\Tenant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface TenantRepositoryInterface
{
    public function paginateFiltered(?string $column, ?string $search, ?string $status, int $perPage = 15): LengthAwarePaginator;

    public function countAll(): int;

    public function countCurrent(): int;

    public function countPast(): int;

    public function countLooking(): int;

    public function recent(int $limit = 5): Collection;

    public function paginateForCouncil(?string $search, int $perPage = 15): LengthAwarePaginator;

    public function loadReadOnlyDetail(Tenant $tenant): Tenant;

    public function listAssignable(?int $includeId = null): Collection;

    public function listForSelect(): Collection;

    public function create(array $data): Tenant;

    public function update(Tenant $tenant, array $data): Tenant;

    public function delete(Tenant $tenant): void;
}
