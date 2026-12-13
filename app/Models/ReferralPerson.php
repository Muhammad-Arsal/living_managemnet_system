<?php

namespace App\Models;

use App\Enums\ReferralAccommodation;
use App\Enums\ReferralGender;
use App\Models\Concerns\AuditsModelChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;

class ReferralPerson extends Model implements Auditable
{
    use AuditsModelChanges;

    protected $fillable = [
        'referral_organisation_id',
        'name',
        'phone',
        'email',
        'current_address',
        'situation',
        'move_in_by',
        'accommodation',
        'gender',
    ];

    protected function casts(): array
    {
        return [
            'move_in_by' => 'date',
            'accommodation' => ReferralAccommodation::class,
            'gender' => ReferralGender::class,
        ];
    }

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(ReferralOrganisation::class, 'referral_organisation_id');
    }

    public function contactLine(): string
    {
        $line = collect([$this->phone, $this->email])
            ->filter(fn (?string $value) => $value !== null && $value !== '')
            ->implode(' · ');

        return $line !== '' ? $line : 'No phone or email';
    }
}
