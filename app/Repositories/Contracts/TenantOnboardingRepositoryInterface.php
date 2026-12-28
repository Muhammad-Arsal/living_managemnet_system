<?php

namespace App\Repositories\Contracts;

use App\Models\OnboardingDocumentSubmission;
use App\Models\Tenant;
use App\Models\TenantOnboarding;
use Illuminate\Support\Collection;

interface TenantOnboardingRepositoryInterface
{
    public function findForTenancy(int $tenantId, int $tenancyId): ?TenantOnboarding;

    public function findActiveForTenant(int $tenantId): ?TenantOnboarding;

    public function findActiveForPlacement(int $propertyId, ?int $roomId): ?TenantOnboarding;

    /**
     * @return list<int>
     */
    public function reservedRoomIds(): array;

    /**
     * @return list<int>
     */
    public function reservedWholePropertyIds(): array;

    /**
     * @return list<int>
     */
    public function reservedTenantIds(): array;

    public function hasActiveForProperty(int $propertyId): bool;

    public function findForTenantOrFail(Tenant $tenant, int $onboardingId): TenantOnboarding;

    public function lock(int $onboardingId): TenantOnboarding;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): TenantOnboarding;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(TenantOnboarding $onboarding, array $data): TenantOnboarding;

    /**
     * @param  array<string, mixed>  $data
     */
    public function createSubmission(TenantOnboarding $onboarding, array $data): OnboardingDocumentSubmission;

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateSubmission(OnboardingDocumentSubmission $submission, array $data): OnboardingDocumentSubmission;

    public function submissionByCode(TenantOnboarding $onboarding, string $code): ?OnboardingDocumentSubmission;

    public function submissionByDocumentId(int $documentId): ?OnboardingDocumentSubmission;

    public function submissionForTenant(Tenant $tenant, string $code): ?OnboardingDocumentSubmission;

    /**
     * @return Collection<int, TenantOnboarding>
     */
    public function historyForTenant(Tenant $tenant): Collection;
}
