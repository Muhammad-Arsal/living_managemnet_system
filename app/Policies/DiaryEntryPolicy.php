<?php

namespace App\Policies;

use App\Models\DiaryEntry;
use App\Services\Diary\DiaryAccessService;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

class DiaryEntryPolicy
{
    public function __construct(
        private readonly DiaryAccessService $diaryAccessService,
    ) {}

    public function viewAny(Model $actor): bool
    {
        return $this->diaryAccessService->canUseDiary($actor);
    }

    public function create(Model $actor): bool
    {
        return $this->diaryAccessService->canUseDiary($actor);
    }

    public function view(Model $actor, DiaryEntry $entry): Response
    {
        return $this->diaryAccessService->canView($actor, $entry)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function update(Model $actor, DiaryEntry $entry): Response
    {
        return $this->mutate($actor, $entry, 'You can only change diary entries you created.');
    }

    public function delete(Model $actor, DiaryEntry $entry): Response
    {
        return $this->mutate($actor, $entry, 'You can only delete diary entries you created.');
    }

    private function mutate(Model $actor, DiaryEntry $entry, string $message): Response
    {
        if (! $this->diaryAccessService->canView($actor, $entry)) {
            return Response::denyAsNotFound();
        }

        return $this->diaryAccessService->canMutateVisible($actor, $entry)
            ? Response::allow()
            : Response::deny($message);
    }
}
