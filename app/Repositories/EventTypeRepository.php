<?php

namespace App\Repositories;

use App\Models\EventType;
use App\Repositories\Contracts\EventTypeRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EventTypeRepository implements EventTypeRepositoryInterface
{
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return EventType::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function listActive(): Collection
    {
        return EventType::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function listForDiaryForm(?int $includeId = null): Collection
    {
        return EventType::query()
            ->where(function ($query) use ($includeId) {
                $query->where('is_active', true);

                if ($includeId !== null) {
                    $query->orWhere('id', $includeId);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function isInUse(EventType $eventType): bool
    {
        return $eventType->diaryEntries()->exists();
    }

    public function create(array $data): EventType
    {
        return EventType::query()->create($data);
    }

    public function update(EventType $eventType, array $data): EventType
    {
        $eventType->update($data);

        return $eventType->refresh();
    }

    public function delete(EventType $eventType): void
    {
        $eventType->delete();
    }
}
