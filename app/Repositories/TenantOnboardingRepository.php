<?php

namespace App\Repositories;

use App\Models\OnboardingDocumentSubmission;
use App\Models\Tenant;
use App\Models\TenantOnboarding;
use App\Repositories\Contracts\TenantOnboardingRepositoryInterface;
use Illuminate\Support\Collection;

class TenantOnboardingRepository implements TenantOnboardingRepositoryInterface
{
    public function findForTenancy(int $tenantId, int $tenancyId): ?TenantOnboarding
    {
        return TenantOnboarding::query()
            ->with($this->relations())
            ->where('tenant_id', $tenantId)
            ->where('tenancy_id', $tenancyId)
            ->first();
    }

    public function findActiveForTenant(int $tenantId): ?TenantOnboarding
    {
        return TenantOnboarding::query()
            ->with($this->relations())
            ->where('tenant_id', $tenantId)
            ->where('status', '!=', 'completed')
            ->where(function ($query) {
                $query->whereNull('tenancy_id')
                    ->orWhereHas('tenancy', fn ($tenancy) => $tenancy->whereNull('ended_on'));
            })
            ->orderByDesc('id')
            ->first();
    }

    public function findActiveForPlacement(int $propertyId, ?int $roomId): ?TenantOnboarding
    {
        return TenantOnboarding::query()
            ->with($this->relations())
            ->where('property_id', $propertyId)
            ->where('status', '!=', 'completed')
            ->whereNull('tenancy_id')
            ->when(
                $roomId === null,
                fn ($query) => $query->whereNull('room_id'),
                fn ($query) => $query->where('room_id', $roomId),
            )
            ->first();
    }

    public function reservedRoomIds(): array
    {
        return TenantOnboarding::query()
            ->whereNull('tenancy_id')
            ->where('status', '!=', 'completed')
            ->whereNotNull('room_id')
            ->pluck('room_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function reservedWholePropertyIds(): array
    {
        return TenantOnboarding::query()
            ->whereNull('tenancy_id')
            ->where('status', '!=', 'completed')
            ->whereNull('room_id')
            ->whereNotNull('property_id')
            ->pluck('property_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function reservedTenantIds(): array
    {
        return TenantOnboarding::query()
            ->whereNull('tenancy_id')
            ->where('status', '!=', 'completed')
            ->pluck('tenant_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function hasActiveForProperty(int $propertyId): bool
    {
        return TenantOnboarding::query()
            ->where('property_id', $propertyId)
            ->whereNull('tenancy_id')
            ->where('status', '!=', 'completed')
            ->exists();
    }

    public function findForTenantOrFail(Tenant $tenant, int $onboardingId): TenantOnboarding
    {
        return TenantOnboarding::query()
            ->with($this->relations())
            ->where('tenant_id', $tenant->id)
            ->whereKey($onboardingId)
            ->firstOrFail();
    }

    public function lock(int $onboardingId): TenantOnboarding
    {
        return TenantOnboarding::query()
            ->whereKey($onboardingId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function create(array $data): TenantOnboarding
    {
        return TenantOnboarding::query()->create($data);
    }

    public function update(TenantOnboarding $onboarding, array $data): TenantOnboarding
    {
        $onboarding->update($data);

        return $onboarding->refresh();
    }

    public function createSubmission(TenantOnboarding $onboarding, array $data): OnboardingDocumentSubmission
    {
        return $onboarding->submissions()->create($data);
    }

    public function updateSubmission(OnboardingDocumentSubmission $submission, array $data): OnboardingDocumentSubmission
    {
        $submission->update($data);

        return $submission->refresh();
    }

    public function submissionByCode(TenantOnboarding $onboarding, string $code): ?OnboardingDocumentSubmission
    {
        return $onboarding->submissions()->where('document_code', $code)->first();
    }

    public function submissionByDocumentId(int $documentId): ?OnboardingDocumentSubmission
    {
        return OnboardingDocumentSubmission::query()
            ->with(['onboarding.tenant', 'onboarding.tenancy.property', 'onboarding.tenancy.room', 'onboarding.property', 'onboarding.room', 'document'])
            ->where('document_id', $documentId)
            ->first();
    }

    public function submissionForTenant(Tenant $tenant, string $code): ?OnboardingDocumentSubmission
    {
        $onboarding = $this->findActiveForTenant((int) $tenant->id)
            ?? ($tenant->currentTenancy
                ? $this->findForTenancy((int) $tenant->id, (int) $tenant->currentTenancy->id)
                : null);

        if (! $onboarding) {
            return null;
        }

        return OnboardingDocumentSubmission::query()
            ->with(['onboarding'])
            ->where('document_code', $code)
            ->where('tenant_onboarding_id', $onboarding->id)
            ->first();
    }

    public function historyForTenant(Tenant $tenant): Collection
    {
        return TenantOnboarding::query()
            ->with(['tenancy.property', 'tenancy.room', 'property', 'room'])
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return list<string>
     */
    private function relations(): array
    {
        return [
            'submissions.document',
            'tenancy.property',
            'tenancy.room',
            'property',
            'room',
            'tenant',
        ];
    }
}
