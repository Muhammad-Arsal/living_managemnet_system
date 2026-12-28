<?php

namespace App\Services\Admin;

use App\Models\Document;
use App\Repositories\Contracts\DocumentRepositoryInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentService
{
    public function __construct(
        private readonly DocumentRepositoryInterface $documentRepository,
    ) {}

    /**
     * @param  array<int, mixed>  $files
     * @param  array<int, string|null>  $names
     */
    public function storeMany(Model $documentable, array $files, ?string $category = null, array $names = []): void
    {
        $disk = (string) config('documents.disk', 'local');
        $directory = $this->directory($documentable);
        $index = 0;

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                $index++;
                continue;
            }

            $path = $file->store($directory, $disk);

            if (! is_string($path) || $path === '') {
                $index++;
                continue;
            }

            $name = isset($names[$index]) && is_string($names[$index]) ? trim($names[$index]) : '';

            $attributes = [
                'original_name' => $file->getClientOriginalName(),
                'name' => $name !== '' ? $name : null,
                'disk' => $disk,
                'path' => $path,
                'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
                'size' => $file->getSize() ?: 0,
            ];

            if ($category !== null && $category !== '') {
                $attributes['category'] = $category;
            }

            $this->documentRepository->add($documentable, $attributes);
            $index++;
        }
    }

    public function rename(Model $documentable, Document $document, string $name): Document
    {
        abort_unless(
            $document->documentable_type === $documentable->getMorphClass()
            && (int) $document->documentable_id === (int) $documentable->getKey(),
            404
        );

        $trimmed = trim($name);

        return $this->documentRepository->update($document, [
            'name' => $trimmed !== '' ? $trimmed : null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    public function storeUploaded(Model $documentable, UploadedFile $file, array $extra = []): Document
    {
        if (! $file->isValid()) {
            throw new \RuntimeException('The uploaded document is not valid.');
        }

        $disk = (string) config('documents.disk', 'local');
        $directory = $this->directory($documentable);
        $path = $file->store($directory, $disk);

        if (! is_string($path) || $path === '') {
            throw new \RuntimeException('The uploaded document could not be stored.');
        }

        return $this->documentRepository->add($documentable, array_merge([
            'original_name' => $file->getClientOriginalName(),
            'disk' => $disk,
            'path' => $path,
            'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
            'size' => $file->getSize() ?: 0,
        ], $extra));
    }

    public function storeGenerated(
        Model $documentable,
        string $binary,
        string $originalName,
        string $mimeType = 'application/pdf',
        array $extra = [],
    ): Document {
        $disk = (string) config('documents.disk', 'local');
        $directory = $this->directory($documentable);
        $extension = pathinfo($originalName, PATHINFO_EXTENSION) ?: 'pdf';
        $path = $directory.'/'.uniqid('generated_', true).'.'.$extension;

        Storage::disk($disk)->put($path, $binary);

        if (! Storage::disk($disk)->exists($path) || (int) Storage::disk($disk)->size($path) < 1) {
            throw new \RuntimeException('Generated document could not be stored.');
        }

        return $this->documentRepository->add($documentable, array_merge([
            'original_name' => $originalName,
            'disk' => $disk,
            'path' => $path,
            'mime_type' => $mimeType,
            'size' => strlen($binary),
        ], $extra));
    }

    public function replaceGenerated(Document $document, string $binary): Document
    {
        $diskName = (string) $document->disk;
        $disk = Storage::disk($diskName);
        $directory = trim(str_replace('\\', '/', dirname((string) $document->path)), '/');
        $extension = pathinfo((string) $document->original_name, PATHINFO_EXTENSION) ?: 'pdf';
        $newPath = ($directory !== '' && $directory !== '.' ? $directory.'/' : '').uniqid('generated_', true).'.'.$extension;

        $disk->put($newPath, $binary);

        if (! $disk->exists($newPath) || (int) $disk->size($newPath) < 1) {
            $disk->delete($newPath);
            throw new \RuntimeException('Replacement document could not be stored.');
        }

        $oldPath = (string) $document->path;

        try {
            $updated = $this->documentRepository->update($document, [
                'path' => $newPath,
                'mime_type' => 'application/pdf',
                'size' => strlen($binary),
            ]);
        } catch (\Throwable $exception) {
            $disk->delete($newPath);
            throw $exception;
        }

        if ($oldPath !== '' && $oldPath !== $newPath) {
            DB::afterCommit(function () use ($disk, $oldPath): void {
                $disk->delete($oldPath);
            });
        }

        return $updated;
    }

    public function download(Model $documentable, Document $document): StreamedResponse
    {
        abort_unless(
            $document->documentable_type === $documentable->getMorphClass()
            && (int) $document->documentable_id === (int) $documentable->getKey(),
            404
        );

        $disk = Storage::disk($document->disk);

        abort_unless($disk->exists($document->path), 404);

        return $disk->download($document->path, $document->downloadName());
    }

    public function inline(Model $documentable, Document $document): StreamedResponse
    {
        abort_unless(
            $document->documentable_type === $documentable->getMorphClass()
            && (int) $document->documentable_id === (int) $documentable->getKey(),
            404
        );

        $disk = Storage::disk($document->disk);

        abort_unless($disk->exists($document->path), 404);

        return $disk->response(
            $document->path,
            $document->downloadName(),
            [
                'Content-Type' => $document->mime_type ?: 'application/octet-stream',
                'Content-Disposition' => 'inline; filename="'.$document->downloadName().'"',
            ],
        );
    }

    public function delete(Model $documentable, Document $document): void
    {
        abort_unless(
            $document->documentable_type === $documentable->getMorphClass()
            && (int) $document->documentable_id === (int) $documentable->getKey(),
            404
        );

        $this->deleteFile($document);
        $this->documentRepository->delete($document);
    }

    public function deleteAll(Model $documentable): void
    {
        $documentable->loadMissing('documents');

        foreach ($documentable->documents as $document) {
            $this->deleteFile($document);
            $this->documentRepository->delete($document);
        }
    }

    private function directory(Model $documentable): string
    {
        return 'documents/'.$documentable->getMorphClass().'/'.$documentable->getKey();
    }

    private function deleteFile(Document $document): void
    {
        if ($document->path !== '') {
            Storage::disk($document->disk)->delete($document->path);
        }
    }
}
