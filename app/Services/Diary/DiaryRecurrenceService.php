<?php

namespace App\Services\Diary;

use App\Enums\DiaryRecurrenceFrequency;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class DiaryRecurrenceService
{
    public function maxOccurrences(): int
    {
        return max(1, (int) config('diary.max_occurrences', 366));
    }

    /**
     * Every occurrence (including the first) from $start up to the end of the
     * $repeatUntil day, preserving the original duration. Each occurrence is
     * offset from the original start so month-end dates do not drift.
     *
     * @return list<array{start: CarbonImmutable, end: CarbonImmutable}>
     */
    public function occurrences(
        CarbonInterface $start,
        CarbonInterface $end,
        DiaryRecurrenceFrequency $frequency,
        CarbonInterface $repeatUntil,
        ?int $limit = null,
    ): array {
        $first = CarbonImmutable::instance($start);
        $durationSeconds = (int) abs($first->diffInSeconds(CarbonImmutable::instance($end)));
        $until = $this->untilEndOfDay($repeatUntil, $first);
        $limit = min($limit ?? $this->maxOccurrences(), $this->maxOccurrences());

        $occurrences = [];

        for ($index = 0; count($occurrences) < $limit; $index++) {
            $occurrenceStart = $this->shift($first, $frequency, $index);

            if ($occurrenceStart->greaterThan($until)) {
                break;
            }

            $occurrences[] = [
                'start' => $occurrenceStart,
                'end' => $occurrenceStart->addSeconds($durationSeconds),
            ];
        }

        return $occurrences;
    }

    public function shift(CarbonInterface $start, DiaryRecurrenceFrequency $frequency, int $steps): CarbonImmutable
    {
        $start = CarbonImmutable::instance($start);

        return match ($frequency) {
            DiaryRecurrenceFrequency::Daily => $start->addDays($steps),
            DiaryRecurrenceFrequency::Weekly => $start->addWeeks($steps),
            DiaryRecurrenceFrequency::Monthly => $start->addMonthsNoOverflow($steps),
            DiaryRecurrenceFrequency::Yearly => $start->addYearsNoOverflow($steps),
        };
    }

    /**
     * Counts occurrences without the safety cap, stopping one past the cap.
     */
    public function countOccurrences(
        CarbonInterface $start,
        DiaryRecurrenceFrequency $frequency,
        CarbonInterface $repeatUntil,
    ): int {
        $first = CarbonImmutable::instance($start);
        $until = $this->untilEndOfDay($repeatUntil, $first);
        $ceiling = $this->maxOccurrences() + 1;
        $count = 0;

        while ($count < $ceiling && ! $this->shift($first, $frequency, $count)->greaterThan($until)) {
            $count++;
        }

        return $count;
    }

    /**
     * Returns a user-facing error for an invalid repeat-until date, or null when valid.
     */
    public function repeatUntilError(
        CarbonInterface $start,
        DiaryRecurrenceFrequency $frequency,
        ?CarbonInterface $repeatUntil,
    ): ?string {
        if ($repeatUntil === null) {
            return 'Choose a repeat-until date for recurring events.';
        }

        $startDate = CarbonImmutable::instance($start)->startOfDay();
        $untilDate = $this->untilEndOfDay($repeatUntil, $startDate)->startOfDay();

        if ($untilDate->lessThan($startDate)) {
            return 'The repeat-until date must be on or after the start date.';
        }

        $max = $this->maxOccurrences();

        if ($this->countOccurrences($start, $frequency, $repeatUntil) > $max) {
            return "This pattern creates more than {$max} occurrences. Choose an earlier repeat-until date.";
        }

        return null;
    }

    private function untilEndOfDay(CarbonInterface $repeatUntil, CarbonImmutable $reference): CarbonImmutable
    {
        return CarbonImmutable::parse($repeatUntil->format('Y-m-d'), $reference->getTimezone())->endOfDay();
    }
}
