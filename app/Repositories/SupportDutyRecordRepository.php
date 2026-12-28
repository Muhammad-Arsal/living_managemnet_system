<?php

namespace App\Repositories;

use App\Enums\SupportDutyType;
use App\Models\Document;
use App\Models\SupportDutyRecord;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Repositories\Contracts\SupportDutyRecordRepositoryInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class SupportDutyRecordRepository implements SupportDutyRecordRepositoryInterface
{
    public function currentTenancies(?int $supportStaffId = null, bool $unassignedOnly = false): Collection
    {
        return Tenancy::query()
            ->with(['tenant.documents', 'property', 'room', 'supportStaff'])
            ->whereNull('ended_on')
            ->whereDate('started_on', '<=', now()->toDateString())
            ->when($supportStaffId !== null, fn ($query) => $query->where('support_staff_id', $supportStaffId))
            ->when($unassignedOnly, fn ($query) => $query->whereNull('support_staff_id'))
            ->orderBy('id')
            ->get();
    }

    public function findCurrentTenancy(int $tenancyId): ?Tenancy
    {
        return Tenancy::query()
            ->with(['tenant.documents', 'property', 'room', 'supportStaff'])
            ->whereKey($tenancyId)
            ->whereNull('ended_on')
            ->first();
    }

    public function countForTenancyInWeek(Tenancy $tenancy, SupportDutyType $type, Carbon $weekStart): int
    {
        return SupportDutyRecord::query()
            ->where('tenancy_id', $tenancy->id)
            ->where('duty_type', $type->value)
            ->whereDate('week_start', $weekStart->toDateString())
            ->count();
    }

    public function usedDocumentIds(): Collection
    {
        return SupportDutyRecord::query()
            ->whereNotNull('document_id')
            ->pluck('document_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
    }

    public function findTenantDocument(Tenancy $tenancy, int $documentId): ?Document
    {
        return Document::query()
            ->whereKey($documentId)
            ->where('documentable_type', (new Tenant)->getMorphClass())
            ->where('documentable_id', $tenancy->tenant_id)
            ->first();
    }

    public function create(array $attributes, ?Model $recordedBy = null): SupportDutyRecord
    {
        if ($recordedBy !== null) {
            $attributes['recorded_by_type'] = $recordedBy->getMorphClass();
            $attributes['recorded_by_id'] = $recordedBy->getKey();
        }

        return SupportDutyRecord::query()->create($attributes);
    }

    public function updateTenancy(Tenancy $tenancy, array $attributes): Tenancy
    {
        $tenancy->forceFill($attributes)->save();

        return $tenancy->refresh();
    }
}
