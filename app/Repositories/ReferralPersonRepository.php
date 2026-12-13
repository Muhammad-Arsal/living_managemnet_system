<?php

namespace App\Repositories;

use App\Models\ReferralPerson;
use App\Repositories\Contracts\ReferralPersonRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ReferralPersonRepository implements ReferralPersonRepositoryInterface
{
    public function paginateFiltered(
        ?string $search,
        ?string $gender,
        ?string $accommodation,
        ?int $organisationId,
        int $perPage = 15,
    ): LengthAwarePaginator {
        return ReferralPerson::query()
            ->with('organisation:id,name')
            ->when($gender, fn ($query) => $query->where('gender', $gender))
            ->when($accommodation, fn ($query) => $query->where('accommodation', $accommodation))
            ->when($organisationId, fn ($query) => $query->where('referral_organisation_id', $organisationId))
            ->when($search, function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(function ($query) use ($like) {
                    $query->where('name', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('current_address', 'like', $like)
                        ->orWhere('situation', 'like', $like)
                        ->orWhereHas('organisation', fn ($query) => $query->where('name', 'like', $like));
                });
            })
            ->orderByRaw('move_in_by is null')
            ->orderBy('move_in_by')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function countAll(): int
    {
        return ReferralPerson::query()->count();
    }

    public function create(array $attributes): ReferralPerson
    {
        return ReferralPerson::query()->create($attributes);
    }

    public function update(ReferralPerson $person, array $attributes): ReferralPerson
    {
        $person->update($attributes);

        return $person->refresh();
    }

    public function delete(ReferralPerson $person): void
    {
        $person->delete();
    }
}
