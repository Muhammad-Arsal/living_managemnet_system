<?php

namespace App\Services\Maintenance;

use App\Enums\MaintenancePriority;
use App\Models\Admin;
use App\Models\MaintenanceJob;
use App\Models\Property;
use App\Models\Staff;
use App\Repositories\Contracts\AdminRepositoryInterface;
use App\Repositories\Contracts\MaintenanceJobRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Services\Admin\DocumentService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

class MaintenanceJobService
{
    public function __construct(
        private readonly MaintenanceJobRepositoryInterface $jobs,
        private readonly StaffRepositoryInterface $staff,
        private readonly AdminRepositoryInterface $admins,
        private readonly DocumentService $documents,
        private readonly MaintenanceMailService $mail,
    ) {}

    public function paginate(?string $search, ?int $propertyId, ?string $priority, ?string $status): LengthAwarePaginator
    {
        $status = in_array($status, ['outstanding', 'completed', 'all'], true) ? $status : 'outstanding';

        return $this->jobs->paginateFiltered(
            $search !== null && $search !== '' ? $search : null,
            $propertyId,
            MaintenancePriority::tryFrom((string) $priority)?->value,
            $status,
        );
    }

    public function forProperty(Property $property): LengthAwarePaginator
    {
        return $this->jobs->paginateForProperty($property);
    }

    public function countOutstanding(): int
    {
        return $this->jobs->countOutstanding();
    }

    public function countOutstandingForProperty(Property $property): int
    {
        return $this->jobs->countOutstandingForProperty($property);
    }

    public function propertyOptions(): Collection
    {
        return $this->jobs->propertyOptions();
    }

    public function present(MaintenanceJob $job): MaintenanceJob
    {
        return $this->jobs->loadForDisplay($job);
    }

    /**
     * @return array<string, list<array{value: string, label: string}>>
     */
    public function assigneeOptions(): array
    {
        return [
            'Staff' => $this->staff->listActive()->map(fn (Staff $person) => [
                'value' => 'staff:'.$person->id,
                'label' => $person->name,
            ])->all(),
            'Admins' => $this->admins->listActive()->map(fn (Admin $person) => [
                'value' => 'admin:'.$person->id,
                'label' => $person->name,
            ])->all(),
        ];
    }

    public function reporters(Property $property): Collection
    {
        return $this->jobs->reporters($property);
    }

    /**
     * @return array<string, list<array{id: int, name: string}>>
     */
    public function reportersByProperty(): array
    {
        return $this->jobs->reportersByProperty();
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, mixed>  $photos
     */
    public function store(Property $property, array $data, array $photos, ?UploadedFile $quote, ?Model $creator): MaintenanceJob
    {
        $job = $this->jobs->create($this->payload($property, $data, $creator, true));
        $this->storeFiles($job, $photos, $quote);
        $this->notifyAssignee($job, $creator, null);

        return $job;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, mixed>  $photos
     */
    public function update(Property $property, MaintenanceJob $job, array $data, array $photos, ?UploadedFile $quote, ?Model $actor = null): MaintenanceJob
    {
        $this->ensureBelongsToProperty($property, $job);
        $previousAssignee = $job->assigneeKey();
        $job = $this->jobs->update($job, $this->payload($property, $data, null, false, $job));
        $this->storeFiles($job, $photos, $quote);
        $this->notifyAssignee($job, $actor, $previousAssignee);

        return $job;
    }

    public function delete(Property $property, MaintenanceJob $job): void
    {
        $this->ensureBelongsToProperty($property, $job);
        $this->documents->deleteAll($job);
        $this->jobs->delete($job);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function payload(Property $property, array $data, ?Model $creator, bool $creating, ?MaintenanceJob $existing = null): array
    {
        $assignee = $this->assignee($data['assignee'] ?? null);
        $completed = filter_var($data['completed'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if (! $completed) {
            $completedAt = null;
        } elseif (($data['completed_at'] ?? null) !== null && $data['completed_at'] !== '') {
            $completedAt = $data['completed_at'];
        } elseif ($existing?->completed_at !== null) {
            $completedAt = $existing->completed_at;
        } else {
            $completedAt = now();
        }

        $payload = [
            'property_id' => $property->id,
            'type' => $data['type'],
            'priority' => $data['priority'],
            'description' => trim((string) $data['description']),
            'reported_by_tenant_id' => ($data['reported_by_tenant_id'] ?? null) ?: null,
            'reported_at' => ($data['reported_at'] ?? null) ?: now(),
            'office_notes' => $this->blankToNull($data['office_notes'] ?? null),
            'job_on' => ($data['job_on'] ?? null) ?: null,
            'contractor' => $this->blankToNull($data['contractor'] ?? null),
            'estimated_cost' => ($data['estimated_cost'] ?? null) !== null && $data['estimated_cost'] !== ''
                ? $data['estimated_cost']
                : null,
            'access_details' => $this->blankToNull($data['access_details'] ?? null),
            'assignee_type' => $assignee['type'],
            'assignee_id' => $assignee['id'],
            'follow_up_on' => ($data['follow_up_on'] ?? null) ?: null,
            'completed_at' => $completedAt,
        ];

        if ($creating) {
            $payload['reference'] = 'T'.uniqid();
            $payload['creator_type'] = $creator?->getMorphClass();
            $payload['creator_id'] = $creator?->getKey();
        }

        return $payload;
    }

    /**
     * @return array{type: ?string, id: ?int}
     */
    private function assignee(mixed $value): array
    {
        if (! is_string($value) || ! preg_match('/^(staff|admin):(\d+)$/', $value, $matches)) {
            return ['type' => null, 'id' => null];
        }

        $class = $matches[1] === 'staff' ? Staff::class : Admin::class;

        return [
            'type' => (new $class)->getMorphClass(),
            'id' => (int) $matches[2],
        ];
    }

    /**
     * @param  array<int, mixed>  $photos
     */
    private function storeFiles(MaintenanceJob $job, array $photos, ?UploadedFile $quote): void
    {
        if ($photos !== []) {
            $this->documents->storeMany($job, $photos, 'photo');
        }

        if ($quote instanceof UploadedFile && $quote->isValid()) {
            $existing = $job->quote()->first();
            if ($existing !== null) {
                $this->documents->delete($job, $existing);
            }
            $this->documents->storeMany($job, [$quote], 'quote');
        }
    }

    public function ensureBelongsToProperty(Property $property, MaintenanceJob $job): void
    {
        if ((int) $job->property_id !== (int) $property->id) {
            throw (new ModelNotFoundException)->setModel(MaintenanceJob::class, [$job->id]);
        }
    }

    private function notifyAssignee(MaintenanceJob $job, ?Model $actor, ?string $previousAssignee): void
    {
        if ($job->assigneeKey() === null || $job->assigneeKey() === $previousAssignee) {
            return;
        }

        $recipient = $job->assignee()->first();

        if (! $recipient instanceof Model) {
            return;
        }

        if ($this->isSamePerson($actor, $job->assignee_type, $job->assignee_id)) {
            return;
        }

        try {
            $this->mail->sendAssigned($recipient, $job, $actor);
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    private function isSamePerson(?Model $actor, ?string $type, mixed $id): bool
    {
        if ($actor === null || $type === null || $id === null) {
            return false;
        }

        $sameType = $type === $actor->getMorphClass() || $type === $actor::class;

        return $sameType && (int) $id === (int) $actor->getKey();
    }

    private function blankToNull(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
