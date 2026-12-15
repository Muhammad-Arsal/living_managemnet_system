<?php

namespace App\Services\Admin;

use App\Models\EventType;
use App\Repositories\Contracts\EventTypeRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EventTypeService
{
    public function __construct(
        private readonly EventTypeRepositoryInterface $eventTypeRepository,
    ) {}

    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return $this->eventTypeRepository->paginate($perPage);
    }

    public function store(array $data): EventType
    {
        return $this->eventTypeRepository->create($this->payload($data));
    }

    public function update(EventType $eventType, array $data): EventType
    {
        return $this->eventTypeRepository->update($eventType, $this->payload($data, $eventType->slug, $eventType));
    }

    public function delete(EventType $eventType): void
    {
        if ($this->eventTypeRepository->isInUse($eventType)) {
            throw ValidationException::withMessages([
                'event_type' => 'This event type is used by existing diary entries. Deactivate it instead of deleting.',
            ]);
        }

        $this->eventTypeRepository->delete($eventType);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{name: string, slug: string, color: string, is_active: bool, sort_order: int}
     */
    private function payload(array $data, ?string $existingSlug = null, ?EventType $existing = null): array
    {
        return [
            'name' => $data['name'],
            'slug' => $existingSlug ?: Str::slug($data['name']),
            // Colour column remains for schema compatibility; diary colours come from staff profiles.
            'color' => $existing?->color ?: '#64748B',
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];
    }
}
