<?php

namespace App\Repositories\Contracts;

use App\Models\EventType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface EventTypeRepositoryInterface
{
    public function paginate(int $perPage = 15): LengthAwarePaginator;

    public function listActive(): Collection;

    /**
     * @return Collection<int, EventType>
     */
    public function listForDiaryForm(?int $includeId = null): Collection;

    public function isInUse(EventType $eventType): bool;

    public function create(array $data): EventType;

    public function update(EventType $eventType, array $data): EventType;

    public function delete(EventType $eventType): void;
}
