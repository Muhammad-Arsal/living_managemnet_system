<?php

namespace App\Repositories;

use App\Models\ReferralOrganisation;
use App\Models\ReferralOrganisationNote;
use App\Repositories\Contracts\ReferralOrganisationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReferralOrganisationRepository implements ReferralOrganisationRepositoryInterface
{
    public function paginateFiltered(?string $search, ?string $status, int $perPage = 15): LengthAwarePaginator
    {
        return ReferralOrganisation::query()
            ->with([
                'contacts' => fn ($query) => $query->orderBy('id'),
                'latestNote',
            ])
            ->withCount('people')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($search, function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(function ($query) use ($like) {
                    $query->where('name', 'like', $like)
                        ->orWhere('client_base', 'like', $like)
                        ->orWhereHas('contacts', function ($query) use ($like) {
                            $query->where('name', 'like', $like)
                                ->orWhere('phone', 'like', $like)
                                ->orWhere('email', 'like', $like);
                        });
                });
            })
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function listOptions(): Collection
    {
        return ReferralOrganisation::query()
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public function loadDetails(ReferralOrganisation $organisation): ReferralOrganisation
    {
        return $organisation->load([
            'contacts' => fn ($query) => $query->orderBy('id'),
            'notes' => fn ($query) => $query->with('author')->latest(),
            'people' => fn ($query) => $query->orderBy('name'),
        ])->loadCount('people');
    }

    public function create(array $attributes, array $contacts, ?string $note, ?Model $author): ReferralOrganisation
    {
        return DB::transaction(function () use ($attributes, $contacts, $note, $author) {
            $organisation = ReferralOrganisation::query()->create($attributes);
            $this->syncContacts($organisation, $contacts);

            if ($note !== null && $note !== '') {
                $this->addNote($organisation, $note, $author);
            }

            return $organisation;
        });
    }

    public function update(ReferralOrganisation $organisation, array $attributes, array $contacts): ReferralOrganisation
    {
        return DB::transaction(function () use ($organisation, $attributes, $contacts) {
            $organisation->update($attributes);
            $this->syncContacts($organisation, $contacts);

            return $organisation->refresh();
        });
    }

    public function delete(ReferralOrganisation $organisation): void
    {
        $organisation->delete();
    }

    public function addNote(ReferralOrganisation $organisation, string $body, ?Model $author): ReferralOrganisationNote
    {
        return $organisation->notes()->create([
            'body' => $body,
            'author_type' => $author?->getMorphClass(),
            'author_id' => $author?->getKey(),
        ]);
    }

    public function deleteNote(ReferralOrganisation $organisation, ReferralOrganisationNote $note): void
    {
        if ((int) $note->referral_organisation_id !== (int) $organisation->id) {
            throw (new ModelNotFoundException)->setModel(ReferralOrganisationNote::class, [$note->id]);
        }

        $note->delete();
    }

    /**
     * @param  list<array{id: ?int, name: ?string, phone: ?string, email: ?string}>  $contacts
     */
    private function syncContacts(ReferralOrganisation $organisation, array $contacts): void
    {
        $keptIds = [];

        foreach ($contacts as $contact) {
            $payload = [
                'name' => $contact['name'],
                'phone' => $contact['phone'],
                'email' => $contact['email'],
            ];

            $existing = null;
            if ($contact['id'] !== null) {
                $existing = $organisation->contacts()->whereKey($contact['id'])->first();
            }

            if ($existing !== null) {
                $existing->update($payload);
                $keptIds[] = $existing->id;

                continue;
            }

            $created = $organisation->contacts()->create($payload);
            $keptIds[] = $created->id;
        }

        if ($keptIds === []) {
            $organisation->contacts()->delete();

            return;
        }

        $organisation->contacts()->whereNotIn('id', $keptIds)->delete();
    }
}
