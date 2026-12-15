<?php

namespace App\Repositories;

use App\Models\Document;
use App\Repositories\Contracts\DocumentRepositoryInterface;
use Illuminate\Database\Eloquent\Model;

class DocumentRepository implements DocumentRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function add(Model $documentable, array $data): Document
    {
        return $documentable->documents()->create($data);
    }

    public function update(Document $document, array $data): Document
    {
        $document->update($data);

        return $document->refresh();
    }

    public function delete(Document $document): void
    {
        $document->delete();
    }

    public function countForType(string $morphClass): int
    {
        return Document::query()->where('documentable_type', $morphClass)->count();
    }
}
