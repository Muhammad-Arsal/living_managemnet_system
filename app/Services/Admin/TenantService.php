<?php

namespace App\Services\Admin;

use App\Enums\TenantStatus;
use App\Models\Document;
use App\Models\Tenant;
use App\Repositories\Contracts\TenancyRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class TenantService
{
    public function __construct(
        private readonly TenantRepositoryInterface $tenantRepository,
        private readonly TenancyRepositoryInterface $tenancyRepository,
        private readonly DocumentService $documentService,
        private readonly TenantOnboardingService $onboardingService,
    ) {}

    public function store(array $data): Tenant
    {
        return DB::transaction(function () use ($data) {
            $tenant = $this->tenantRepository->create($this->payload($data));
            $this->syncSignature($tenant, $data);
            $this->documentService->storeMany(
                $tenant,
                $data['documents'] ?? [],
                null,
                array_values($data['document_names'] ?? []),
            );

            return $tenant->refresh()->load('documents');
        });
    }

    public function update(Tenant $tenant, array $data): Tenant
    {
        $payload = $this->payload($data);

        if ($tenant->isCurrent()) {
            $payload['status'] = TenantStatus::Current->value;
        }

        $tenant = $this->tenantRepository->update($tenant, $payload);
        $this->syncSignature($tenant, $data);

        return $tenant->refresh();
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
        $this->onboardingService->handleDocumentDeleted($document);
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
            $this->deleteSignatureFile($tenant->signature_path);
            $this->tenantRepository->delete($tenant);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncSignature(Tenant $tenant, array $data): void
    {
        $file = $data['signature'] ?? null;
        $remove = filter_var($data['remove_signature'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($file instanceof UploadedFile) {
            $this->deleteSignatureFile($tenant->signature_path);
            $path = $file->store('tenants/signatures', 'public');
            $this->tenantRepository->update($tenant, [
                'signature_path' => is_string($path) && $path !== '' ? $path : null,
            ]);

            return;
        }

        if ($remove && $tenant->signature_path) {
            $this->deleteSignatureFile($tenant->signature_path);
            $this->tenantRepository->update($tenant, [
                'signature_path' => null,
            ]);
        }
    }

    private function deleteSignatureFile(?string $path): void
    {
        if (is_string($path) && $path !== '') {
            Storage::disk('public')->delete($path);
        }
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
