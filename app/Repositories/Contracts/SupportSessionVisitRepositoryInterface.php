<?php

namespace App\Repositories\Contracts;

use App\Models\SupportSessionVisit;
use App\Models\Tenancy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Carbon;

interface SupportSessionVisitRepositoryInterface
{
    public function countForTenancyInWeek(Tenancy $tenancy, Carbon $weekStart): int;

    /**
     * @return Collection<int, Tenancy>
     */
    public function dueTenancies(?Carbon $weekStart = null): Collection;

    public function countDueTenancies(?Carbon $weekStart = null): int;

    /**
     * @param  array{tenancy_id: int, visited_on: string, week_start: string, notes?: string|null}  $attributes
     */
    public function create(array $attributes, ?Model $recordedBy = null): SupportSessionVisit;

    public function markReminderWeek(Tenancy $tenancy, Carbon $weekStart): void;
}
