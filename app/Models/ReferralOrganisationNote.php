<?php

namespace App\Models;

use App\Models\Concerns\AuditsModelChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use OwenIt\Auditing\Contracts\Auditable;

class ReferralOrganisationNote extends Model implements Auditable
{
    use AuditsModelChanges;

    protected $fillable = [
        'referral_organisation_id',
        'body',
        'author_type',
        'author_id',
    ];

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(ReferralOrganisation::class, 'referral_organisation_id');
    }

    public function author(): MorphTo
    {
        return $this->morphTo();
    }

    public function authorName(): string
    {
        $name = $this->author?->name ?? null;

        return is_string($name) && $name !== '' ? $name : 'Unknown';
    }
}
