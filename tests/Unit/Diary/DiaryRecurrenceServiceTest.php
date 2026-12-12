<?php

namespace Tests\Unit\Diary;

use App\Enums\DiaryRecurrenceFrequency;
use App\Services\Diary\DiaryRecurrenceService;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class DiaryRecurrenceServiceTest extends TestCase
{
    private DiaryRecurrenceService $service;

    protected function setUp(): void
    {
        parent::setUp();

        config(['diary.max_occurrences' => 366]);
        $this->service = app(DiaryRecurrenceService::class);
    }

    public function test_weekly_occurrences_include_the_first_and_stop_at_repeat_until(): void
    {
        $occurrences = $this->service->occurrences(
            CarbonImmutable::parse('2026-12-07 10:00'),
            CarbonImmutable::parse('2026-12-07 11:30'),
            DiaryRecurrenceFrequency::Weekly,
            CarbonImmutable::parse('2026-12-28'),
        );

        $this->assertSame(
            ['2026-12-07 10:00', '2026-12-14 10:00', '2026-12-21 10:00', '2026-12-28 10:00'],
            array_map(fn (array $o) => $o['start']->format('Y-m-d H:i'), $occurrences),
        );
        $this->assertSame('2026-12-28 11:30', $occurrences[3]['end']->format('Y-m-d H:i'));
    }

    public function test_daily_occurrences_preserve_duration_across_midnight(): void
    {
        $occurrences = $this->service->occurrences(
            CarbonImmutable::parse('2026-12-01 22:00'),
            CarbonImmutable::parse('2026-12-02 01:00'),
            DiaryRecurrenceFrequency::Daily,
            CarbonImmutable::parse('2026-12-03'),
        );

        $this->assertCount(3, $occurrences);
        $this->assertSame('2026-12-04 01:00', $occurrences[2]['end']->format('Y-m-d H:i'));
    }

    public function test_monthly_occurrences_do_not_overflow_or_drift_from_month_end(): void
    {
        $occurrences = $this->service->occurrences(
            CarbonImmutable::parse('2027-01-31 09:00'),
            CarbonImmutable::parse('2027-01-31 10:00'),
            DiaryRecurrenceFrequency::Monthly,
            CarbonImmutable::parse('2027-04-30'),
        );

        $this->assertSame(
            ['2027-01-31', '2027-02-28', '2027-03-31', '2027-04-30'],
            array_map(fn (array $o) => $o['start']->toDateString(), $occurrences),
        );
    }

    public function test_yearly_occurrences_from_leap_day_fall_back_to_february_28(): void
    {
        $occurrences = $this->service->occurrences(
            CarbonImmutable::parse('2028-02-29 12:00'),
            CarbonImmutable::parse('2028-02-29 13:00'),
            DiaryRecurrenceFrequency::Yearly,
            CarbonImmutable::parse('2032-03-01'),
        );

        $this->assertSame(
            ['2028-02-29', '2029-02-28', '2030-02-28', '2031-02-28', '2032-02-29'],
            array_map(fn (array $o) => $o['start']->toDateString(), $occurrences),
        );
    }

    public function test_generation_is_capped_by_config(): void
    {
        config(['diary.max_occurrences' => 5]);

        $occurrences = $this->service->occurrences(
            CarbonImmutable::parse('2026-12-01 09:00'),
            CarbonImmutable::parse('2026-12-01 09:30'),
            DiaryRecurrenceFrequency::Daily,
            CarbonImmutable::parse('2027-12-01'),
        );

        $this->assertCount(5, $occurrences);
    }

    public function test_repeat_until_on_the_start_day_is_valid_and_yields_one_occurrence(): void
    {
        $start = CarbonImmutable::parse('2026-12-12 15:00');
        $until = CarbonImmutable::parse('2026-12-12');

        $this->assertNull($this->service->repeatUntilError($start, DiaryRecurrenceFrequency::Weekly, $until));
        $this->assertSame(1, $this->service->countOccurrences($start, DiaryRecurrenceFrequency::Weekly, $until));
    }

    public function test_repeat_until_before_start_or_missing_is_rejected(): void
    {
        $start = CarbonImmutable::parse('2026-12-12 15:00');

        $this->assertSame(
            'The repeat-until date must be on or after the start date.',
            $this->service->repeatUntilError($start, DiaryRecurrenceFrequency::Daily, CarbonImmutable::parse('2026-12-11')),
        );
        $this->assertSame(
            'Choose a repeat-until date for recurring events.',
            $this->service->repeatUntilError($start, DiaryRecurrenceFrequency::Daily, null),
        );
    }

    public function test_repeat_until_that_exceeds_the_cap_is_rejected(): void
    {
        config(['diary.max_occurrences' => 10]);

        $start = CarbonImmutable::parse('2026-12-01 09:00');

        $this->assertNull($this->service->repeatUntilError($start, DiaryRecurrenceFrequency::Daily, CarbonImmutable::parse('2026-12-10')));
        $this->assertStringContainsString(
            'more than 10 occurrences',
            (string) $this->service->repeatUntilError($start, DiaryRecurrenceFrequency::Daily, CarbonImmutable::parse('2026-12-11')),
        );
    }
}
