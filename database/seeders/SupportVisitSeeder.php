<?php

namespace Database\Seeders;

use App\Enums\RentalMode;
use App\Models\Admin;
use App\Models\Property;
use App\Models\Staff;
use App\Models\SupportDutyRecord;
use App\Models\SupportSessionVisit;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Services\Support\SupportSessionVisitService;
use Illuminate\Database\Seeder;

class SupportVisitSeeder extends Seeder
{
    public function run(): void
    {
        $this->ensureCurrentTenancies();

        $tenancies = Tenancy::query()
            ->with(['tenant', 'property'])
            ->whereNull('ended_on')
            ->whereDate('started_on', '<=', now()->toDateString())
            ->orderBy('id')
            ->get();

        if ($tenancies->isEmpty()) {
            $this->command?->warn('No current tenancies available to seed support visits.');

            return;
        }

        $targets = [2, 1, 2, 1, 3];
        $checkTargets = [2, 0, 1, 2, 1];
        $weekStart = SupportSessionVisitService::weekStart()->toDateString();
        $admin = Admin::query()->orderBy('id')->first();
        $staffIds = Staff::query()->where('is_active', true)->orderBy('id')->pluck('id');

        foreach ($tenancies->values() as $index => $tenancy) {
            $visitsPerWeek = $targets[$index % count($targets)];
            $checksPerWeek = $checkTargets[$index % count($checkTargets)];
            $startedOn = $tenancy->started_on?->toDateString() ?? now()->subMonths(4)->toDateString();

            $tenancy->forceFill([
                'visits_per_week' => $visitsPerWeek,
                'housing_checks_per_week' => $checksPerWeek,
                'support_staff_id' => $staffIds->isNotEmpty() ? $staffIds[$index % $staffIds->count()] : null,
                'support_plan_reviewed_on' => $index === 0 ? now()->subMonths(3)->toDateString() : $startedOn,
                'risk_assessment_reviewed_on' => $index === 1 ? now()->subMonths(4)->toDateString() : $startedOn,
                'resident_review_reviewed_on' => $index === 2 ? now()->subMonths(3)->toDateString() : $startedOn,
                'support_visit_reminder_week' => null,
            ])->save();

            // First due tenancy: one visit done, still remaining this week.
            if ($index === 0 && $visitsPerWeek > 1 && ! $this->hasVisitThisWeek($tenancy->id, $weekStart)) {
                SupportSessionVisit::query()->create([
                    'tenancy_id' => $tenancy->id,
                    'visited_on' => now()->toDateString(),
                    'week_start' => $weekStart,
                    'recorded_by_type' => $admin?->getMorphClass(),
                    'recorded_by_id' => $admin?->getKey(),
                    'notes' => 'Demo partial visit for the week.',
                ]);
                SupportDutyRecord::query()->create([
                    'tenancy_id' => $tenancy->id,
                    'duty_type' => 'support_session',
                    'completed_on' => now()->toDateString(),
                    'week_start' => $weekStart,
                    'recorded_by_type' => $admin?->getMorphClass(),
                    'recorded_by_id' => $admin?->getKey(),
                    'notes' => 'Demo partial visit for the week.',
                ]);
            }
        }

        $due = $tenancies->count();
        $this->command?->info("Support visit targets set on {$due} current tenanc".($due === 1 ? 'y' : 'ies').'.');
    }

    private function ensureCurrentTenancies(): void
    {
        $existing = Tenancy::query()->whereNull('ended_on')->count();
        if ($existing > 0) {
            return;
        }

        $tenants = Tenant::query()
            ->whereDoesntHave('tenancies', fn ($q) => $q->whereNull('ended_on'))
            ->orderBy('id')
            ->limit(5)
            ->get();

        $properties = Property::query()
            ->where('rental_mode', RentalMode::Whole)
            ->whereDoesntHave('tenancies', fn ($q) => $q->whereNull('ended_on'))
            ->orderBy('id')
            ->limit(5)
            ->get();

        $count = min($tenants->count(), $properties->count());
        if ($count < 1) {
            return;
        }

        for ($i = 0; $i < $count; $i++) {
            Tenancy::query()->create([
                'tenant_id' => $tenants[$i]->id,
                'property_id' => $properties[$i]->id,
                'room_id' => null,
                'started_on' => now()->subWeeks(2)->toDateString(),
                'ended_on' => null,
                'visits_per_week' => 0,
            ]);
        }

        $this->command?->info("Created {$count} demo tenanc".($count === 1 ? 'y' : 'ies').' for support visits.');
    }

    private function hasVisitThisWeek(int $tenancyId, string $weekStart): bool
    {
        return SupportSessionVisit::query()
            ->where('tenancy_id', $tenancyId)
            ->whereDate('week_start', $weekStart)
            ->exists();
    }
}
