<?php

namespace App\Models;

use App\Enums\SupportDutyType;
use App\Models\Concerns\AuditsModelChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use OwenIt\Auditing\Contracts\Auditable;

class SupportDutyRecord extends Model implements Auditable
{
    use AuditsModelChanges;

    protected $fillable = [
        'tenancy_id',
        'duty_type',
        'completed_on',
        'week_start',
        'document_id',
        'recorded_by_type',
        'recorded_by_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'duty_type' => SupportDutyType::class,
            'completed_on' => 'date',
            'week_start' => 'date',
        ];
    }

    public function tenancy(): BelongsTo
    {
        return $this->belongsTo(Tenancy::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function recordedBy(): MorphTo
    {
        return $this->morphTo();
    }
}
