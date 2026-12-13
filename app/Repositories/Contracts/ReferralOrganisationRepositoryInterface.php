<?php

namespace App\Repositories\Contracts;

use App\Models\ReferralOrganisation;
use App\Models\ReferralOrganisationNote;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

interface ReferralOrganisationRepositoryInterface
{
    public function paginateFiltered(?string $search, ?string $status, int $perPage = 15): LengthAwarePaginator;

    /**
     * @return Collection<int, ReferralOrganisation>
     */
    public function listOptions(): Collection;

    public function loadDetails(ReferralOrganisation $organisation): ReferralOrganisation;

    /**
     * @param  array{name: string, status: string, client_base: ?string}  $attributes
     * @param  list<array{id: ?int, name: ?string, phone: ?string, email: ?string}>  $contacts
     */
    public function create(array $attributes, array $contacts, ?string $note, ?Model $author): ReferralOrganisation;

    /**
     * @param  array{name: string, status: string, client_base: ?string}  $attributes
     * @param  list<array{id: ?int, name: ?string, phone: ?string, email: ?string}>  $contacts
     */
    public function update(ReferralOrganisation $organisation, array $attributes, array $contacts): ReferralOrganisation;

    public function delete(ReferralOrganisation $organisation): void;

    public function addNote(ReferralOrganisation $organisation, string $body, ?Model $author): ReferralOrganisationNote;

    public function deleteNote(ReferralOrganisation $organisation, ReferralOrganisationNote $note): void;
}
