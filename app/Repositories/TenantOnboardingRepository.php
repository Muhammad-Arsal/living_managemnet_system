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
            ->with(['submissions.document', 'tenancy.property', 'tenancy.room'])
            ->where('tenant_id', $tenantId)
            ->where('tenancy_id', $tenancyId)
            ->first();
    }

    public function findForTenantOrFail(Tenant $tenant, int $onboardingId): TenantOnboarding
    {
        return TenantOnboarding::query()
            ->with(['submissions.document', 'tenancy.property', 'tenancy.room', 'tenant'])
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
            ->with(['onboarding.tenant', 'onboarding.tenancy.property', 'onboarding.tenancy.room', 'document'])
            ->where('document_id', $documentId)
            ->first();
    }

    public function submissionForTenant(Tenant $tenant, string $code): ?OnboardingDocumentSubmission
    {
        $tenancyId = $tenant->currentTenancy()->value('id');

        if (! $tenancyId) {
            return null;
        }

        return OnboardingDocumentSubmission::query()
            ->with(['onboarding'])
            ->where('document_code', $code)
            ->whereHas('onboarding', function ($query) use ($tenant, $tenancyId): void {
                $query->where('tenant_id', $tenant->id)->where('tenancy_id', $tenancyId);
            })
            ->first();
    }

    public function historyForTenant(Tenant $tenant): Collection
    {
        return TenantOnboarding::query()
            ->with(['tenancy.property', 'tenancy.room'])
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->get();
    }
}
