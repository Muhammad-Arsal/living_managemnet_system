<?php

namespace App\Services\Council;

use App\Models\Document;
use App\Models\Tenant;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Services\Admin\DocumentService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CouncilTenantService
{
    public function __construct(
        private readonly TenantRepositoryInterface $tenantRepository,
        private readonly DocumentService $documentService,
    ) {}

    public function list(?string $search): LengthAwarePaginator
    {
        $search = trim((string) $search);

        return $this->tenantRepository->paginateForCouncil($search !== '' ? $search : null);
    }

    public function detail(Tenant $tenant): Tenant
    {
        return $this->tenantRepository->loadReadOnlyDetail($tenant);
    }

    public function downloadDocument(Tenant $tenant, Document $document): StreamedResponse
    {
        return $this->documentService->download($tenant, $document);
    }

    public function viewDocument(Tenant $tenant, Document $document): StreamedResponse
    {
        return $this->documentService->inline($tenant, $document);
    }
}
