<?php

namespace App\Repositories\Contracts;

use App\Models\Council;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CouncilRepositoryInterface
{
    public function findById(int $id): ?Council;

    public function findByEmail(string $email): ?Council;

    public function create(array $data): Council;

    public function update(Council $council, array $data): Council;

    public function createWithProfile(array $councilData, array $profileData = []): Council;

    public function updateWithProfile(Council $council, array $councilData, array $profileData = []): Council;

    public function markLastLogin(Council $council): void;

    public function countAll(): int;

    public function paginateFiltered(?string $column, ?string $search, int $perPage = 15): LengthAwarePaginator;

    public function delete(Council $council): void;
}
