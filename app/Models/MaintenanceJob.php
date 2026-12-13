<?php

namespace App\Models;

use App\Enums\MaintenanceJobType;
use App\Enums\MaintenancePriority;
use App\Models\Concerns\AuditsModelChanges;
use App\Models\Concerns\HasDocuments;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use OwenIt\Auditing\Contracts\Auditable;

class MaintenanceJob extends Model implements Auditable
{
    use AuditsModelChanges;
    use HasDocuments;

    protected $fillable = [
        'property_id',
        'reference',
        'type',
        'priority',
        'description',
        'reported_by_tenant_id',
        'reported_at',
        'office_notes',
        'job_on',
        'contractor',
        'supplier_instructed',
        'estimated_cost',
        'landlord_approved',
        'landlord_approved_at',
        'access_details',
        'assignee_type',
        'assignee_id',
        'follow_up_on',
        'completed_at',
        'creator_type',
        'creator_id',
    ];

    protected function casts(): array
    {
        return [
            'type' => MaintenanceJobType::class,
            'priority' => MaintenancePriority::class,
            'reported_at' => 'datetime',
            'job_on' => 'date',
            'supplier_instructed' => 'boolean',
            'estimated_cost' => 'decimal:2',
            'landlord_approved' => 'boolean',
            'landlord_approved_at' => 'datetime',
            'follow_up_on' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'reported_by_tenant_id');
    }

    public function assignee(): MorphTo
    {
        return $this->morphTo();
    }

    public function creator(): MorphTo
    {
        return $this->morphTo();
    }

    public function photos(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable')->where('category', 'photo')->latest();
    }

    public function quote(): MorphOne
    {
        return $this->morphOne(Document::class, 'documentable')->ofMany(
            ['id' => 'max'],
            fn ($query) => $query->where('category', 'quote'),
        );
    }

    public function isOutstanding(): bool
    {
        return $this->completed_at === null;
    }

    public function assigneeKey(): ?string
    {
        if ($this->assignee_type === null || $this->assignee_id === null) {
            return null;
        }

        $prefix = in_array($this->assignee_type, [Staff::class, 'staff'], true) ? 'staff' : 'admin';

        return $prefix.':'.$this->assignee_id;
    }

    public function assigneeName(): string
    {
        $name = $this->assignee?->name ?? null;

        return is_string($name) && $name !== '' ? $name : 'Unassigned';
    }

    public function costLabel(): string
    {
        if ($this->estimated_cost === null || $this->estimated_cost === '') {
            return '—';
        }

        return '£'.number_format((float) $this->estimated_cost, 2);
    }
}
