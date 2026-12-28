<?php

namespace App\Repositories;

use App\Models\SupportSessionVisit;
use App\Models\Tenancy;
use App\Repositories\Contracts\SupportSessionVisitRepositoryInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
class SupportSessionVisitRepository implements SupportSessionVisitRepositoryInterface
{
    public function countForTenancyInWeek(Tenancy $tenancy, Carbon $weekStart): int
    {
        return \App\Models\SupportDutyRecord::query()
            ->where('tenancy_id', $tenancy->id)
            ->where('duty_type', \App\Enums\SupportDutyType::SupportSession->value)
            ->whereDate('week_start', $weekStart->toDateString())
            ->count();
    }

    public function dueTenancies(?Carbon $weekStart = null): Collection
    {
        $weekStart = ($weekStart ?? now())->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $week = $weekStart->toDateString();

        $tenancies = Tenancy::query()
            ->with(['tenant', 'property', 'room'])
            ->whereNull('ended_on')
            ->where('visits_per_week', '>', 0)
            ->whereDate('started_on', '<=', now()->toDateString())
            ->whereRaw(
                '(select count(*) from support_duty_records where support_duty_records.tenancy_id = tenancies.id and support_duty_records.duty_type = ? and date(support_duty_records.week_start) = ?) < tenancies.visits_per_week',
                [\App\Enums\SupportDutyType::SupportSession->value, $week]
            )
            ->withCount([
                'supportDutyRecords as visits_completed_this_week' => function ($query) use ($week) {
                    $query->where('duty_type', \App\Enums\SupportDutyType::SupportSession->value)
                        ->whereDate('week_start', $week);
                },
            ])
            ->orderBy('id')
            ->get();

        return $tenancies->each(function (Tenancy $tenancy) {
            $completed = (int) $tenancy->visits_completed_this_week;
            $tenancy->setAttribute(
                'visits_remaining_this_week',
                max(0, (int) $tenancy->visits_per_week - $completed)
            );
            $tenancy->syncOriginal();
        });
    }

    public function countDueTenancies(?Carbon $weekStart = null): int
    {
        return $this->dueTenancies($weekStart)->count();
    }

    public function create(array $attributes, ?Model $recordedBy = null): SupportSessionVisit
    {
        if ($recordedBy !== null) {
            $attributes['recorded_by_type'] = $recordedBy->getMorphClass();
            $attributes['recorded_by_id'] = $recordedBy->getKey();
        }

        return SupportSessionVisit::query()->create($attributes);
    }

    public function markReminderWeek(Tenancy $tenancy, Carbon $weekStart): void
    {
        Tenancy::query()
            ->whereKey($tenancy->id)
            ->update([
                'support_visit_reminder_week' => $weekStart->toDateString(),
            ]);

        $tenancy->setAttribute('support_visit_reminder_week', $weekStart->copy()->startOfDay());
    }
}
