<?php

namespace App\Models;

use App\Models\Concerns\AuditsModelChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;

class ReferralOrganisationContact extends Model implements Auditable
{
    use AuditsModelChanges;

    protected $fillable = [
        'referral_organisation_id',
        'name',
        'phone',
        'email',
    ];

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(ReferralOrganisation::class, 'referral_organisation_id');
    }
}
