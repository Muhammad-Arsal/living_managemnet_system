<?php

namespace App\Services\Support;

use App\Enums\SupportDutyType;
use App\Models\Document;
use App\Models\Staff;
use App\Models\SupportDutyRecord;
use App\Models\Tenancy;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Repositories\Contracts\SupportDutyRecordRepositoryInterface;
use App\Repositories\Contracts\SupportSessionVisitRepositoryInterface;
use App\Support\DocumentFolderGrouper;
use App\Services\Admin\DocumentService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class SupportDutyService
{
    public function __construct(
        private readonly SupportDutyRecordRepositoryInterface $duties,
        private readonly SupportSessionVisitRepositoryInterface $visits,
        private readonly StaffRepositoryInterface $staff,
        private readonly DocumentService $documents,
    ) {}

    public static function weekStart(?Carbon $date = null): Carbon
    {
        return SupportSessionVisitService::weekStart($date);
    }

    /**
     * @return Collection<int, Staff>
     */
    public function activeStaff(): Collection
    {
        return $this->staff->listActive();
    }

    public function findStaff(int $id): ?Staff
    {
        return $this->staff->findById($id);
    }

    /**
     * @return Collection<int, Staff>
     */
    public function supportWorkers(): Collection
    {
        $assignedIds = $this->duties->currentTenancies()
            ->pluck('support_staff_id')
            ->filter()
            ->unique()
            ->all();

        return $this->staff->listActive()
            ->filter(fn (Staff $member) => in_array($member->id, $assignedIds, true) || $this->hasAnyAssignment($member->id))
            ->values();
    }

    public function hasUnassignedResidents(): bool
    {
        return $this->duties->currentTenancies(unassignedOnly: true)->isNotEmpty();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function dueItems(
        ?int $supportStaffId = null,
        bool $unassignedOnly = false,
        ?SupportDutyType $type = null,
    ): Collection {
        return $this->items($supportStaffId, $unassignedOnly, $type, dueOnly: true, withinDays: null);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function upcomingItems(
        ?int $supportStaffId = null,
        bool $unassignedOnly = false,
        ?SupportDutyType $type = null,
    ): Collection {
        return $this->items($supportStaffId, $unassignedOnly, $type, dueOnly: false, withinDays: 7);
    }

    /**
     * @return array<string, int>
     */
    public function dueCounts(?int $supportStaffId = null, bool $unassignedOnly = false): array
    {
        $items = $this->dueItems($supportStaffId, $unassignedOnly);
        $counts = [];

        foreach (SupportDutyType::cases() as $dutyType) {
            $counts[$dutyType->value] = $items
                ->where('type', $dutyType)
                ->sum(fn (array $item) => (int) $item['remaining']);
        }

        $counts['total'] = array_sum($counts);

        return $counts;
    }

    public function countDue(?SupportDutyType $type = null): int
    {
        return (int) $this->dueItems(type: $type)->sum(fn (array $item) => (int) $item['remaining']);
    }

    /**
     * @return array<string, mixed>
     */
    public function completeForm(Tenancy $tenancy, SupportDutyType $type): array
    {
        $tenancy = $this->duties->findCurrentTenancy((int) $tenancy->id) ?? $tenancy;
        $item = $this->itemFor($tenancy, $type, upcoming: true);

        if ($item === null) {
            throw ValidationException::withMessages([
                'duty' => 'This support work is not due for this tenant.',
            ]);
        }

        return [
            'tenancy' => $tenancy,
            'item' => $item,
            'documentsByCode' => $this->matchingDocuments($tenancy, $type),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function complete(Tenancy $tenancy, SupportDutyType $type, array $payload, ?Model $recordedBy = null): SupportDutyRecord
    {
        if (! $tenancy->isCurrent()) {
            throw ValidationException::withMessages([
                'tenancy' => 'Only current tenancies can save support work.',
            ]);
        }

        $item = $this->itemFor($tenancy, $type, upcoming: true);

        if ($item === null || (! $item['due'] && ! $item['upcoming'])) {
            throw ValidationException::withMessages([
                'duty' => 'This support work is not due for this tenant.',
            ]);
        }

        if ($type->isWeekly() && ! $item['due']) {
            throw ValidationException::withMessages([
                'duty' => 'Weekly support work can be saved once it is due this week.',
            ]);
        }

        $completedOn = Carbon::parse($payload['completed_on'] ?? now()->toDateString())->startOfDay();

        if ($completedOn->lt($tenancy->started_on->copy()->startOfDay())) {
            throw ValidationException::withMessages([
                'completed_on' => 'The saved date cannot be before the tenancy start date.',
            ]);
        }

        if ($completedOn->isFuture()) {
            throw ValidationException::withMessages([
                'completed_on' => 'The saved date cannot be in the future.',
            ]);
        }

        $documents = [];
        foreach ($type->rhCodes() as $code) {
            $documents[$code] = $this->resolveDocument($tenancy, $type, $code, $payload);
        }

        $weekStart = $type->isWeekly() ? self::weekStart($completedOn) : null;
        $primary = null;

        foreach ($documents as $code => $document) {
            $record = $this->duties->create([
                'tenancy_id' => $tenancy->id,
                'duty_type' => $type->value,
                'completed_on' => $completedOn->toDateString(),
                'week_start' => $weekStart?->toDateString(),
                'document_id' => $document->id,
                'notes' => $payload['notes'] ?? null,
            ], $recordedBy);

            $primary ??= $record;

            if ($type === SupportDutyType::SupportSession) {
                $this->visits->create([
                    'tenancy_id' => $tenancy->id,
                    'visited_on' => $completedOn->toDateString(),
                    'week_start' => $weekStart->toDateString(),
                    'notes' => $payload['notes'] ?? null,
                ], $recordedBy);
            }
        }

        if ($type === SupportDutyType::SupportPlanReview) {
            $this->duties->updateTenancy($tenancy, [
                'support_plan_reviewed_on' => $completedOn->toDateString(),
            ]);
        }

        if ($type === SupportDutyType::RiskAssessmentReview) {
            $this->duties->updateTenancy($tenancy, [
                'risk_assessment_reviewed_on' => $completedOn->toDateString(),
            ]);
        }

        if ($type === SupportDutyType::ResidentReview) {
            $this->duties->updateTenancy($tenancy, [
                'resident_review_reviewed_on' => $completedOn->toDateString(),
            ]);
        }

        return $primary;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function items(
        ?int $supportStaffId,
        bool $unassignedOnly,
        ?SupportDutyType $type,
        bool $dueOnly,
        ?int $withinDays,
    ): Collection {
        $types = $type ? [$type] : SupportDutyType::cases();
        $items = collect();

        foreach ($this->duties->currentTenancies($supportStaffId, $unassignedOnly) as $tenancy) {
            foreach ($types as $dutyType) {
                $item = $this->itemFor($tenancy, $dutyType, upcoming: $withinDays !== null);
                if ($item === null) {
                    continue;
                }

                if ($dueOnly && ! $item['due']) {
                    continue;
                }

                if (! $dueOnly && $withinDays !== null) {
                    if ($item['due']) {
                        continue;
                    }

                    $horizon = now()->startOfDay()->addDays($withinDays);
                    if ($item['due_on']->gt($horizon)) {
                        continue;
                    }
                }

                $items->push($item);
            }
        }

        return $items->sortBy([
            ['due', 'desc'],
            ['due_on', 'asc'],
            ['tenant_name', 'asc'],
        ])->values();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function itemFor(Tenancy $tenancy, SupportDutyType $type, bool $upcoming = false): ?array
    {
        if ($type->isWeekly()) {
            return $this->weeklyItem($tenancy, $type, $upcoming);
        }

        return $this->reviewItem($tenancy, $type, $upcoming);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function weeklyItem(Tenancy $tenancy, SupportDutyType $type, bool $upcoming): ?array
    {
        $required = $type === SupportDutyType::SupportSession
            ? (int) $tenancy->visits_per_week
            : (int) $tenancy->housing_checks_per_week;

        if ($required < 1) {
            return null;
        }

        $weekStart = self::weekStart();
        $completed = $this->duties->countForTenancyInWeek($tenancy, $type, $weekStart);
        $remaining = max(0, $required - $completed);
        $dueOn = $weekStart->copy()->endOfWeek(Carbon::SUNDAY)->startOfDay();

        if ($remaining < 1) {
            if (! $upcoming) {
                return null;
            }

            $nextWeekStart = $weekStart->copy()->addWeek();
            if ($nextWeekStart->gt(now()->startOfDay()->addDays(7))) {
                return null;
            }

            return $this->makeItem($tenancy, $type, [
                'required' => $required,
                'completed' => 0,
                'remaining' => $required,
                'due_on' => $nextWeekStart->copy()->endOfWeek(Carbon::SUNDAY)->startOfDay(),
                'due' => false,
                'upcoming' => true,
                'week_label' => 'Next week',
            ]);
        }

        return $this->makeItem($tenancy, $type, [
            'required' => $required,
            'completed' => $completed,
            'remaining' => $remaining,
            'due_on' => $dueOn,
            'due' => true,
            'upcoming' => false,
            'week_label' => 'This week',
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function reviewItem(Tenancy $tenancy, SupportDutyType $type, bool $upcoming): ?array
    {
        $reviewedOn = match ($type) {
            SupportDutyType::SupportPlanReview => $tenancy->support_plan_reviewed_on ?? $tenancy->started_on,
            SupportDutyType::RiskAssessmentReview => $tenancy->risk_assessment_reviewed_on ?? $tenancy->started_on,
            SupportDutyType::ResidentReview => $tenancy->resident_review_reviewed_on ?? $tenancy->started_on,
            default => null,
        };

        if ($reviewedOn === null) {
            return null;
        }

        $dueOn = $reviewedOn->copy()->startOfDay()->addMonths(3);
        $today = now()->startOfDay();
        $due = $dueOn->lte($today);
        $horizon = $today->copy()->addDays(7);
        $isUpcoming = ! $due && $dueOn->lte($horizon);

        if (! $due && ! ($upcoming && $isUpcoming)) {
            return null;
        }

        return $this->makeItem($tenancy, $type, [
            'required' => 1,
            'completed' => 0,
            'remaining' => 1,
            'due_on' => $dueOn,
            'due' => $due,
            'upcoming' => $isUpcoming,
            'week_label' => $due ? 'Review due' : 'Coming up',
        ]);
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private function makeItem(Tenancy $tenancy, SupportDutyType $type, array $state): array
    {
        return [
            'tenancy' => $tenancy,
            'tenancy_id' => $tenancy->id,
            'type' => $type,
            'label' => $type->label(),
            'tenant_name' => $tenancy->tenant?->full_name ?? 'Tenant',
            'property_name' => $tenancy->property?->name,
            'location' => $tenancy->locationLabel(),
            'worker_name' => $tenancy->supportStaff?->name ?? 'Unassigned',
            'support_staff_id' => $tenancy->support_staff_id,
            'required' => $state['required'],
            'completed' => $state['completed'],
            'remaining' => $state['remaining'],
            'due_on' => $state['due_on'],
            'due' => $state['due'],
            'upcoming' => $state['upcoming'],
            'week_label' => $state['week_label'],
            'rh_codes' => $type->rhCodes(),
        ];
    }

    /**
     * @return array<string, Collection<int, Document>>
     */
    private function matchingDocuments(Tenancy $tenancy, SupportDutyType $type): array
    {
        $used = $this->duties->usedDocumentIds();
        $documents = $tenancy->tenant?->documents ?? collect();
        $grouped = [];

        foreach ($type->rhCodes() as $code) {
            $grouped[$code] = $documents
                ->filter(function (Document $document) use ($code, $used) {
                    return DocumentFolderGrouper::rhCodeFor($document) === $code
                        && ! $used->contains((int) $document->id);
                })
                ->values();
        }

        return $grouped;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function resolveDocument(Tenancy $tenancy, SupportDutyType $type, string $code, array $payload): Document
    {
        $fileKey = strtolower($code).'_file';
        $idKey = strtolower($code).'_document_id';

        if (count($type->rhCodes()) === 1) {
            $fileKey = ($payload[$fileKey] ?? null) instanceof UploadedFile ? $fileKey : 'document';
            $idKey = isset($payload[$idKey]) ? $idKey : 'document_id';
        }

        $file = $payload[$fileKey] ?? null;
        if ($file instanceof UploadedFile && $file->isValid()) {
            $template = $code === 'RH10'
                ? \App\Enums\DocumentTemplateKey::StaffRiskAssessment
                : \App\Enums\DocumentTemplateKey::fromRhCode($code);

            return $this->documents->storeUploaded($tenancy->tenant, $file, [
                'template_key' => $template?->value,
                'reference_code' => $code,
                'name' => $type->label().' '.$code,
            ]);
        }

        $documentId = isset($payload[$idKey]) ? (int) $payload[$idKey] : 0;
        if ($documentId < 1) {
            throw ValidationException::withMessages([
                $fileKey => 'Upload the '.$code.' document, or choose one already saved for this tenant.',
            ]);
        }

        $document = $this->duties->findTenantDocument($tenancy, $documentId);
        if ($document === null || DocumentFolderGrouper::rhCodeFor($document) !== $code) {
            throw ValidationException::withMessages([
                $idKey => 'Choose a saved '.$code.' document that belongs to this tenant.',
            ]);
        }

        if ($this->duties->usedDocumentIds()->contains($documentId)) {
            throw ValidationException::withMessages([
                $idKey => 'That '.$code.' document has already been used to clear support work.',
            ]);
        }

        return $document;
    }

    private function hasAnyAssignment(int $staffId): bool
    {
        return $this->duties->currentTenancies($staffId)->isNotEmpty();
    }
}
