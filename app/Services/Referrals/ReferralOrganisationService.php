<?php

namespace App\Services\Referrals;

use App\Enums\ReferralOrganisationStatus;
use App\Models\ReferralOrganisation;
use App\Models\ReferralOrganisationNote;
use App\Repositories\Contracts\ReferralOrganisationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class ReferralOrganisationService
{
    public function __construct(
        private readonly ReferralOrganisationRepositoryInterface $organisations,
    ) {}

    public function paginate(?string $search, ?string $status): LengthAwarePaginator
    {
        $status = ReferralOrganisationStatus::tryFrom((string) $status)?->value;

        return $this->organisations->paginateFiltered(
            $search !== null && $search !== '' ? $search : null,
            $status,
        );
    }

    /**
     * @return Collection<int, ReferralOrganisation>
     */
    public function options(): Collection
    {
        return $this->organisations->listOptions();
    }

    public function present(ReferralOrganisation $organisation): ReferralOrganisation
    {
        return $this->organisations->loadDetails($organisation);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data, ?Model $author): ReferralOrganisation
    {
        return $this->organisations->create(
            $this->attributes($data),
            $this->contacts($data['contacts'] ?? []),
            $this->blankToNull($data['note'] ?? null),
            $author,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ReferralOrganisation $organisation, array $data): ReferralOrganisation
    {
        return $this->organisations->update(
            $organisation,
            $this->attributes($data),
            $this->contacts($data['contacts'] ?? []),
        );
    }

    public function delete(ReferralOrganisation $organisation): void
    {
        $this->organisations->delete($organisation);
    }

    public function addNote(ReferralOrganisation $organisation, string $body, ?Model $author): ReferralOrganisationNote
    {
        return $this->organisations->addNote($organisation, trim($body), $author);
    }

    public function deleteNote(ReferralOrganisation $organisation, ReferralOrganisationNote $note): void
    {
        $this->organisations->deleteNote($organisation, $note);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{name: string, status: string, client_base: ?string}
     */
    private function attributes(array $data): array
    {
        return [
            'name' => trim((string) $data['name']),
            'status' => $data['status'],
            'client_base' => $this->blankToNull($data['client_base'] ?? null),
        ];
    }

    /**
     * @param  mixed  $rows
     * @return list<array{id: ?int, name: ?string, phone: ?string, email: ?string}>
     */
    private function contacts(mixed $rows): array
    {
        if (! is_array($rows)) {
            return [];
        }

        $contacts = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = $this->blankToNull($row['name'] ?? null);
            $phone = $this->blankToNull($row['phone'] ?? null);
            $email = $this->blankToNull($row['email'] ?? null);

            if ($name === null && $phone === null && $email === null) {
                continue;
            }

            $id = $row['id'] ?? null;
            $contacts[] = [
                'id' => is_numeric($id) ? (int) $id : null,
                'name' => $name,
                'phone' => $phone,
                'email' => $email,
            ];
        }

        return $contacts;
    }

    private function blankToNull(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
