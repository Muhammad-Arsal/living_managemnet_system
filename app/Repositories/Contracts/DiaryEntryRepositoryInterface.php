<?php

namespace App\Repositories\Contracts;

use App\Enums\DiaryCalendarMode;
use App\Models\DiaryEntry;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

interface DiaryEntryRepositoryInterface
{
    /**
     * Entries the viewer may see that overlap the given range.
     *
     * @return Collection<int, DiaryEntry>
     */
    public function visibleTo(Model $viewer, DiaryCalendarMode $mode, CarbonInterface $start, CarbonInterface $end): Collection;

    public function isVisibleTo(DiaryEntry $entry, Model $viewer): bool;

    public function findById(int $id): ?DiaryEntry;

    public function loadDetails(DiaryEntry $entry): DiaryEntry;

    public function create(array $data): DiaryEntry;

    public function update(DiaryEntry $entry, array $data): DiaryEntry;

    public function delete(DiaryEntry $entry): void;

    /**
     * @param  list<int>  $adminIds
     * @param  list<int>  $staffIds
     */
    public function syncAssignees(DiaryEntry $entry, array $adminIds, array $staffIds): void;

    /**
     * @return array{admins: list<int>, staff: list<int>}
     */
    public function assigneeIds(DiaryEntry $entry): array;

    /**
     * Deletes occurrences of a series starting at or after $from. Returns the number removed.
     */
    public function deleteSeriesFrom(string $seriesUuid, CarbonInterface $from, ?int $exceptId = null): int;

    /**
     * Ends the earlier part of a series the day before $before.
     */
    public function truncateSeriesBefore(string $seriesUuid, CarbonInterface $before): void;

    /**
     * Entries whose reminder is due and has not been sent yet.
     *
     * @return Collection<int, DiaryEntry>
     */
    public function dueForReminder(CarbonInterface $now): Collection;

    public function markReminderSent(DiaryEntry $entry, CarbonInterface $sentAt): void;
}
