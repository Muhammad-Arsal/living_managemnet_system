<?php

namespace App\Repositories\Contracts;

use App\Enums\SupportDutyType;
use App\Models\Document;
use App\Models\SupportDutyRecord;
use App\Models\Tenancy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

interface SupportDutyRecordRepositoryInterface
{
    /**
     * @return Collection<int, Tenancy>
     */
    public function currentTenancies(?int $supportStaffId = null, bool $unassignedOnly = false): Collection;

    public function findCurrentTenancy(int $tenancyId): ?Tenancy;

    public function countForTenancyInWeek(Tenancy $tenancy, SupportDutyType $type, Carbon $weekStart): int;

    /**
     * @return Collection<int, int>
     */
    public function usedDocumentIds(): Collection;

    public function findTenantDocument(Tenancy $tenancy, int $documentId): ?Document;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, ?Model $recordedBy = null): SupportDutyRecord;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateTenancy(Tenancy $tenancy, array $attributes): Tenancy;
}
