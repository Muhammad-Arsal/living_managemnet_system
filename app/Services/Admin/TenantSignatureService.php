<?php

namespace App\Services\Admin;

use App\Enums\SignatureSource;
use App\Models\Tenant;
use App\Repositories\Contracts\TenantRepositoryInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TenantSignatureService
{
    public const MISSING_MESSAGE = 'There is no signature for this tenant yet. Sign on screen, or upload an image on the tenant record.';

    private const DIRECTORY = 'tenants/signatures';

    public function __construct(
        private readonly TenantRepositoryInterface $tenantRepository,
    ) {}

    public function storeUpload(Tenant $tenant, UploadedFile $file): Tenant
    {
        return $this->replace($tenant, SignatureSource::Upload, $file->store(self::DIRECTORY, 'public'));
    }

    /**
     * Save a signature written on screen. Expects a data URL already checked by the DrawnSignature rule.
     */
    public function storeDrawn(Tenant $tenant, string $dataUrl): Tenant
    {
        $contents = base64_decode(Str::after($dataUrl, 'base64,'), true);
        $path = self::DIRECTORY.'/drawn-'.Str::random(40).'.png';
        $stored = is_string($contents) && $contents !== '' && Storage::disk('public')->put($path, $contents);

        return $this->replace($tenant, SignatureSource::Drawn, $stored ? $path : false);
    }

    public function use(Tenant $tenant, SignatureSource $source): Tenant
    {
        if (! $tenant->hasSignatureFrom($source)) {
            throw ValidationException::withMessages([
                'source' => $source === SignatureSource::Upload
                    ? 'No signature image has been uploaded for this tenant.'
                    : 'This tenant has not signed on screen yet.',
            ]);
        }

        return $this->tenantRepository->update($tenant, ['signature_source' => $source->value]);
    }

    public function remove(Tenant $tenant, SignatureSource $source): Tenant
    {
        $path = $tenant->getAttribute($source->column());

        if (! is_string($path) || $path === '') {
            return $tenant;
        }

        $updates = [$source->column() => null];
        if ($tenant->signature_source === $source) {
            $updates['signature_source'] = null;
        }

        $tenant = $this->tenantRepository->update($tenant, $updates);
        $this->deleteFile($path);

        return $tenant;
    }

    public function deleteFiles(Tenant $tenant): void
    {
        foreach (SignatureSource::cases() as $source) {
            $this->deleteFile($tenant->getAttribute($source->column()));
        }
    }

    /**
     * @return array{has_signature: bool, source: ?string, urls: array<string, ?string>}
     */
    public function state(Tenant $tenant): array
    {
        $urls = [];
        foreach (SignatureSource::cases() as $source) {
            $urls[$source->value] = $tenant->signatureUrlFrom($source);
        }

        return [
            'has_signature' => $tenant->hasSignature(),
            'source' => $tenant->activeSignatureSource()?->value,
            'urls' => $urls,
        ];
    }

    private function replace(Tenant $tenant, SignatureSource $source, string|false $path): Tenant
    {
        if ($path === false || $path === '') {
            throw ValidationException::withMessages([
                'signature' => 'The signature could not be saved. Please try again.',
            ]);
        }

        $previous = $tenant->getAttribute($source->column());

        try {
            $tenant = $this->tenantRepository->update($tenant, [
                $source->column() => $path,
                'signature_source' => $source->value,
            ]);
        } catch (\Throwable $exception) {
            $this->deleteFile($path);

            throw $exception;
        }

        $this->deleteFile($previous);

        return $tenant;
    }

    private function deleteFile(mixed $path): void
    {
        if (is_string($path) && $path !== '') {
            Storage::disk('public')->delete($path);
        }
    }
}
