<?php

namespace App\Repositories\Contracts;

use App\Models\ReferralPerson;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ReferralPersonRepositoryInterface
{
    public function paginateFiltered(
        ?string $search,
        ?string $gender,
        ?string $accommodation,
        ?int $organisationId,
        int $perPage = 15,
    ): LengthAwarePaginator;

    public function countAll(): int;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): ReferralPerson;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(ReferralPerson $person, array $attributes): ReferralPerson;

    public function delete(ReferralPerson $person): void;
}
