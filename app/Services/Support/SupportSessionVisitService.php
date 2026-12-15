<?php

namespace App\Services\Support;

use App\Models\SupportSessionVisit;
use App\Models\Tenancy;
use App\Repositories\Contracts\SupportSessionVisitRepositoryInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class SupportSessionVisitService
{
    public function __construct(
        private readonly SupportSessionVisitRepositoryInterface $visits,
    ) {}

    public static function weekStart(?Carbon $date = null): Carbon
    {
        return ($date ?? now())->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
    }

    public function countDue(): int
    {
        return $this->visits->countDueTenancies();
    }

    /**
     * @return Collection<int, Tenancy>
     */
    public function dueTenancies(): Collection
    {
        return $this->visits->dueTenancies();
    }

    public function recordVisit(Tenancy $tenancy, ?string $visitedOn = null, ?string $notes = null, ?Model $recordedBy = null): SupportSessionVisit
    {
        if (! $tenancy->isCurrent()) {
            throw ValidationException::withMessages([
                'tenancy_id' => 'Only current tenancies can record support visits.',
            ]);
        }

        if ((int) $tenancy->visits_per_week < 1) {
            throw ValidationException::withMessages([
                'tenancy_id' => 'This tenancy has no weekly support visit requirement.',
            ]);
        }

        $visitedOnDate = Carbon::parse($visitedOn ?: now()->toDateString())->startOfDay();
        $weekStart = self::weekStart($visitedOnDate);

        if ($visitedOnDate->lt($tenancy->started_on->copy()->startOfDay())) {
            throw ValidationException::withMessages([
                'visited_on' => 'Visit date cannot be before the tenancy start date.',
            ]);
        }

        if ($visitedOnDate->isFuture()) {
            throw ValidationException::withMessages([
                'visited_on' => 'Visit date cannot be in the future.',
            ]);
        }

        $completed = $this->visits->countForTenancyInWeek($tenancy, $weekStart);

        if ($completed >= (int) $tenancy->visits_per_week) {
            throw ValidationException::withMessages([
                'visited_on' => 'All required support visits for this week are already marked.',
            ]);
        }

        return $this->visits->create([
            'tenancy_id' => $tenancy->id,
            'visited_on' => $visitedOnDate->toDateString(),
            'week_start' => $weekStart->toDateString(),
            'notes' => $notes,
        ], $recordedBy);
    }
}
