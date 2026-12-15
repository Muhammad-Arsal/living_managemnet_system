<?php

namespace App\Models;

use App\Models\Concerns\AuditsModelChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use OwenIt\Auditing\Contracts\Auditable;

class SupportSessionVisit extends Model implements Auditable
{
    use AuditsModelChanges;

    protected $fillable = [
        'tenancy_id',
        'visited_on',
        'week_start',
        'recorded_by_type',
        'recorded_by_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'visited_on' => 'date',
            'week_start' => 'date',
        ];
    }

    public function tenancy(): BelongsTo
    {
        return $this->belongsTo(Tenancy::class);
    }

    public function recordedBy(): MorphTo
    {
        return $this->morphTo();
    }
}
