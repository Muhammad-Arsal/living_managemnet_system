<?php

namespace App\Services\Admin;

use App\Enums\TenantStatus;
use App\Models\Document;
use App\Models\Tenant;
use App\Repositories\Contracts\TenancyRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TenantService
{
    public function __construct(
        private readonly TenantRepositoryInterface $tenantRepository,
        private readonly TenancyRepositoryInterface $tenancyRepository,
        private readonly DocumentService $documentService,
    ) {}

    public function store(array $data): Tenant
    {
        return DB::transaction(function () use ($data) {
            $tenant = $this->tenantRepository->create($this->payload($data));
            $this->documentService->storeMany(
                $tenant,
                $data['documents'] ?? [],
                null,
                array_values($data['document_names'] ?? []),
            );

            return $tenant->load('documents');
        });
    }

    public function update(Tenant $tenant, array $data): Tenant
    {
        $payload = $this->payload($data);

        if ($tenant->isCurrent()) {
            $payload['status'] = TenantStatus::Current->value;
        }

        return $this->tenantRepository->update($tenant, $payload);
    }

    /**
     * @param  array<int, mixed>  $files
     * @param  array<int, string|null>  $names
     */
    public function storeDocuments(Tenant $tenant, array $files, array $names = []): Tenant
    {
        $this->documentService->storeMany($tenant, $files, null, $names);

        return $tenant->refresh()->load('documents');
    }

    public function renameDocument(Tenant $tenant, Document $document, string $name): Document
    {
        return $this->documentService->rename($tenant, $document, $name);
    }

    public function deleteDocument(Tenant $tenant, Document $document): void
    {
        $this->documentService->delete($tenant, $document);
    }

    public function delete(Tenant $tenant): void
    {
        if ($this->tenancyRepository->hasAnyForTenant($tenant)) {
            throw ValidationException::withMessages([
                'tenant' => 'This tenant has tenancy history and cannot be deleted.',
            ]);
        }

        DB::transaction(function () use ($tenant) {
            $this->documentService->deleteAll($tenant);
            $this->tenantRepository->delete($tenant);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function payload(array $data): array
    {
        $ni = $data['national_insurance_number'] ?? null;
        if (is_string($ni)) {
            $ni = strtoupper(preg_replace('/\s+/', '', $ni) ?: '') ?: null;
        }

        $status = $data['status'] ?? TenantStatus::Looking->value;
        if ($status instanceof TenantStatus) {
            $status = $status->value;
        }

        return [
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'mobile_number' => $data['mobile_number'],
            'email' => $data['email'],
            'status' => $status,
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'national_insurance_number' => $ni,
        ];
    }
}
