<?php

namespace App\Repositories;

use App\Models\Tenant;
use App\Models\TenantOnboarding;
use App\Repositories\Contracts\TenantRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class TenantRepository implements TenantRepositoryInterface
{
    public function paginateFiltered(?string $column, ?string $search, ?string $status, int $perPage = 15): LengthAwarePaginator
    {
        $allowed = ['first_name', 'last_name', 'email', 'postcode'];

        return Tenant::query()
            ->with(['currentTenancy.property', 'currentTenancy.room', 'currentTenancy.onboarding', 'pendingOnboarding.property', 'pendingOnboarding.room'])
            ->when(
                $search !== null && $search !== '' && $column !== null && in_array($column, $allowed, true),
                function ($query) use ($column, $search) {
                    if ($column === 'postcode') {
                        return $query->whereHas('currentTenancy.property', function ($propertyQuery) use ($search) {
                            $propertyQuery->where('postcode', 'like', '%'.$search.'%');
                        });
                    }

                    return $query->where($column, 'like', '%'.$search.'%');
                }
            )
            ->when($status === 'current', fn ($query) => $query->current())
            ->when($status === 'past', fn ($query) => $query->past())
            ->when($status === 'looking', fn ($query) => $query->looking())
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function countAll(): int
    {
        return Tenant::query()->count();
    }

    public function countCurrent(): int
    {
        return Tenant::query()->current()->count();
    }

    public function countPast(): int
    {
        return Tenant::query()->past()->count();
    }

    public function countLooking(): int
    {
        return Tenant::query()->looking()->count();
    }

    public function recent(int $limit = 5): Collection
    {
        return Tenant::query()
            ->with('currentTenancy')
            ->latest()
            ->limit($limit)
            ->get();
    }

    public function paginateForCouncil(?string $search, int $perPage = 15): LengthAwarePaginator
    {
        return Tenant::query()
            ->with(['currentTenancy.property', 'currentTenancy.onboarding', 'pendingOnboarding.property', 'pendingOnboarding.room'])
            ->when($search !== null && $search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';

                $query->where(function ($inner) use ($search, $like) {
                    $inner->where('first_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like)
                        ->orWhere('mobile_number', 'like', $like);

                    $parts = preg_split('/\s+/', $search) ?: [];

                    if (count($parts) >= 2) {
                        $inner->orWhere(function ($name) use ($parts) {
                            $name->where('first_name', 'like', '%'.$parts[0].'%')
                                ->where('last_name', 'like', '%'.implode(' ', array_slice($parts, 1)).'%');
                        });
                    }
                });
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function loadReadOnlyDetail(Tenant $tenant): Tenant
    {
        return $tenant->load([
            'currentTenancy.property',
            'currentTenancy.room',
            'tenancies.property',
            'tenancies.room',
            'documents.onboardingSubmission',
            'currentTenancy.onboarding.submissions',
            'pendingOnboarding.property',
            'pendingOnboarding.room',
            'onboardings.tenancy.property',
            'onboardings.property',
            'onboardings.room',
        ]);
    }

    public function listAssignable(?int $includeId = null): Collection
    {
        $reservedTenantIds = TenantOnboarding::query()
            ->whereNull('tenancy_id')
            ->where('status', '!=', 'completed')
            ->pluck('tenant_id');

        return Tenant::query()
            ->where(function ($query) use ($includeId, $reservedTenantIds) {
                $query->whereDoesntHave('currentTenancy')
                    ->whereNotIn('id', $reservedTenantIds);

                if ($includeId !== null) {
                    $query->orWhere('id', $includeId);
                }
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();
    }

    public function listForSelect(): Collection
    {
        return Tenant::query()
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name', 'email']);
    }

    public function create(array $data): Tenant
    {
        return Tenant::query()->create($data);
    }

    public function update(Tenant $tenant, array $data): Tenant
    {
        $tenant->update($data);

        return $tenant->refresh();
    }

    public function delete(Tenant $tenant): void
    {
        $tenant->delete();
    }
}
