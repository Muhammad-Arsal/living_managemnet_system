<?php

namespace App\Models;

use App\Enums\ReferralOrganisationStatus;
use App\Models\Concerns\AuditsModelChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use OwenIt\Auditing\Contracts\Auditable;

class ReferralOrganisation extends Model implements Auditable
{
    use AuditsModelChanges;

    protected $fillable = [
        'name',
        'status',
        'client_base',
    ];

    protected function casts(): array
    {
        return [
            'status' => ReferralOrganisationStatus::class,
        ];
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(ReferralOrganisationContact::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ReferralOrganisationNote::class);
    }

    public function latestNote(): HasOne
    {
        return $this->hasOne(ReferralOrganisationNote::class)->latestOfMany();
    }

    public function people(): HasMany
    {
        return $this->hasMany(ReferralPerson::class);
    }

    public function primaryContactLine(): string
    {
        $contact = $this->contacts->first();

        if ($contact === null) {
            return 'No contact yet';
        }

        $line = collect([$contact->name, $contact->phone, $contact->email])
            ->filter(fn (?string $value) => $value !== null && $value !== '')
            ->implode(' · ');

        return $line !== '' ? $line : 'No contact yet';
    }
}
