<?php

namespace App\Services\Admin;

use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PropertyDraftUploadService
{
    private const SESSION_KEY = 'property_create_drafts';

    private const DISK = 'local';

    /**
     * @return array{images: list<array<string, mixed>>, documents: list<array<string, mixed>>}
     */
    public function get(string $token): array
    {
        $draft = session(self::SESSION_KEY.'.'.$token);

        if (! is_array($draft)) {
            return ['images' => [], 'documents' => []];
        }

        return [
            'images' => array_values($draft['images'] ?? []),
            'documents' => array_values($draft['documents'] ?? []),
        ];
    }

    public function stashFromRequest(string $token, ?array $images, ?array $documents, ValidatorContract $validator): void
    {
        if ($this->hasFileValidationErrors($validator)) {
            return;
        }

        $this->appendFiles($token, 'images', is_array($images) ? $images : array_filter([$images]));
        $this->appendFiles($token, 'documents', is_array($documents) ? $documents : array_filter([$documents]));
    }

    /**
     * @param  list<string>  $imageIds
     * @param  list<string>  $documentIds
     */
    public function remove(string $token, array $imageIds, array $documentIds): void
    {
        $draft = $this->get($token);

        foreach (['images' => $imageIds, 'documents' => $documentIds] as $type => $ids) {
            if ($ids === []) {
                continue;
            }

            $keep = [];
            foreach ($draft[$type] as $file) {
                if (in_array($file['id'], $ids, true)) {
                    Storage::disk(self::DISK)->delete($file['path']);
                    continue;
                }
                $keep[] = $file;
            }
            $draft[$type] = $keep;
        }

        $this->put($token, $draft);
    }

    /**
     * @return list<UploadedFile>
     */
    public function imagesAsUploads(string $token): array
    {
        return $this->asUploads($token, 'images');
    }

    /**
     * @return list<UploadedFile>
     */
    public function documentsAsUploads(string $token): array
    {
        return $this->asUploads($token, 'documents');
    }

    public function forget(string $token): void
    {
        $draft = $this->get($token);

        foreach (['images', 'documents'] as $type) {
            foreach ($draft[$type] as $file) {
                Storage::disk(self::DISK)->delete($file['path'] ?? '');
            }
        }

        session()->forget(self::SESSION_KEY.'.'.$token);
    }

    public function absolutePath(string $token, string $type, string $id): ?string
    {
        if (! in_array($type, ['images', 'documents'], true)) {
            return null;
        }

        foreach ($this->get($token)[$type] as $file) {
            if (($file['id'] ?? null) !== $id) {
                continue;
            }

            $path = $file['path'] ?? null;
            if (! is_string($path) || $path === '' || ! Storage::disk(self::DISK)->exists($path)) {
                return null;
            }

            return Storage::disk(self::DISK)->path($path);
        }

        return null;
    }

    public function findMeta(string $token, string $type, string $id): ?array
    {
        if (! in_array($type, ['images', 'documents'], true)) {
            return null;
        }

        foreach ($this->get($token)[$type] as $file) {
            if (($file['id'] ?? null) === $id) {
                return $file;
            }
        }

        return null;
    }

    private function hasFileValidationErrors(ValidatorContract $validator): bool
    {
        return collect($validator->errors()->keys())->contains(function (string $key): bool {
            return $key === 'images'
                || $key === 'documents'
                || str_starts_with($key, 'images.')
                || str_starts_with($key, 'documents.');
        });
    }

    /**
     * @param  list<mixed>  $files
     */
    private function appendFiles(string $token, string $type, array $files): void
    {
        $draft = $this->get($token);
        $directory = 'property-drafts/'.$token.'/'.$type;

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            $path = $file->store($directory, self::DISK);
            if (! is_string($path) || $path === '') {
                continue;
            }

            $draft[$type][] = [
                'id' => (string) Str::uuid(),
                'original_name' => $file->getClientOriginalName(),
                'path' => $path,
                'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
                'size' => $file->getSize() ?: 0,
            ];
        }

        $this->put($token, $draft);
    }

    /**
     * @param  array{images: list<array<string, mixed>>, documents: list<array<string, mixed>>}  $draft
     */
    private function put(string $token, array $draft): void
    {
        session()->put(self::SESSION_KEY.'.'.$token, [
            'images' => array_values($draft['images'] ?? []),
            'documents' => array_values($draft['documents'] ?? []),
            'updated_at' => now()->toIso8601String(),
        ]);
    }

    /**
     * @return list<UploadedFile>
     */
    private function asUploads(string $token, string $type): array
    {
        $uploads = [];

        foreach ($this->get($token)[$type] as $file) {
            $absolute = $this->absolutePath($token, $type, $file['id']);
            if ($absolute === null) {
                continue;
            }

            $uploads[] = new UploadedFile(
                $absolute,
                $file['original_name'] ?? basename($absolute),
                $file['mime_type'] ?? null,
                null,
                true,
            );
        }

        return $uploads;
    }
}
