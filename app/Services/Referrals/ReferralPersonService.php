<?php

namespace App\Services\Referrals;

use App\Enums\ReferralAccommodation;
use App\Enums\ReferralGender;
use App\Models\ReferralPerson;
use App\Repositories\Contracts\ReferralPersonRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ReferralPersonService
{
    public function __construct(
        private readonly ReferralPersonRepositoryInterface $people,
    ) {}

    public function paginate(?string $search, ?string $gender, ?string $accommodation, ?int $organisationId): LengthAwarePaginator
    {
        return $this->people->paginateFiltered(
            $search !== null && $search !== '' ? $search : null,
            ReferralGender::tryFrom((string) $gender)?->value,
            ReferralAccommodation::tryFrom((string) $accommodation)?->value,
            $organisationId,
        );
    }

    public function countWaiting(): int
    {
        return $this->people->countAll();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): ReferralPerson
    {
        return $this->people->create($this->payload($data));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ReferralPerson $person, array $data): ReferralPerson
    {
        return $this->people->update($person, $this->payload($data));
    }

    public function delete(ReferralPerson $person): void
    {
        $this->people->delete($person);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function payload(array $data): array
    {
        return [
            'name' => trim((string) $data['name']),
            'phone' => $this->blankToNull($data['phone'] ?? null),
            'email' => $this->blankToNull($data['email'] ?? null),
            'current_address' => $this->blankToNull($data['current_address'] ?? null),
            'situation' => $this->blankToNull($data['situation'] ?? null),
            'move_in_by' => ($data['move_in_by'] ?? null) ?: null,
            'accommodation' => $data['accommodation'],
            'gender' => $data['gender'],
            'referral_organisation_id' => ($data['referral_organisation_id'] ?? null) ?: null,
        ];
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
