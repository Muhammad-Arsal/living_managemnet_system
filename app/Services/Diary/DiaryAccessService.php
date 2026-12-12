<?php

namespace App\Services\Diary;

use App\Models\Admin;
use App\Models\DiaryEntry;
use App\Models\Staff;
use App\Repositories\Contracts\DiaryEntryRepositoryInterface;
use Illuminate\Database\Eloquent\Model;

class DiaryAccessService
{
    public function __construct(
        private readonly DiaryEntryRepositoryInterface $diaryEntryRepository,
    ) {}

    /**
     * Only Admin and Staff have a diary. Council never does.
     */
    public function canUseDiary(?Model $actor): bool
    {
        return $actor instanceof Admin || $actor instanceof Staff;
    }

    public function canView(Model $actor, DiaryEntry $entry): bool
    {
        return $this->canUseDiary($actor) && $this->diaryEntryRepository->isVisibleTo($entry, $actor);
    }

    public function isCreator(Model $actor, DiaryEntry $entry): bool
    {
        return $entry->creator_type === $actor->getMorphClass()
            && (int) $entry->creator_id === (int) $actor->getKey();
    }

    /**
     * Mutation rule for an entry the actor can already see:
     * Admins may change any visible entry; Staff only entries they created.
     */
    public function canMutateVisible(Model $actor, DiaryEntry $entry): bool
    {
        if ($actor instanceof Admin) {
            return true;
        }

        return $actor instanceof Staff && $this->isCreator($actor, $entry);
    }
}
