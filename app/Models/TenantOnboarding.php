<?php

namespace App\Models;

use App\Enums\OnboardingStatus;
use App\Models\Concerns\AuditsModelChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable;

class TenantOnboarding extends Model implements Auditable
{
    use AuditsModelChanges;

    protected $fillable = [
        'tenant_id',
        'tenancy_id',
        'property_id',
        'room_id',
        'move_in_on',
        'visits_per_week',
        'housing_checks_per_week',
        'support_staff_id',
        'status',
        'current_step',
        'progress_percent',
        'completed_steps',
        'rh10_concerns',
        'rh6_no_benefit_month',
        'started_at',
        'completed_at',
        'last_saved_at',
        'started_by_type',
        'started_by_id',
        'started_by_name',
        'completed_by_type',
        'completed_by_id',
        'completed_by_name',
        'last_saved_by_type',
        'last_saved_by_id',
        'last_saved_by_name',
        'lock_version',
    ];

    protected function casts(): array
    {
        return [
            'status' => OnboardingStatus::class,
            'current_step' => 'integer',
            'progress_percent' => 'integer',
            'completed_steps' => 'array',
            'move_in_on' => 'date',
            'visits_per_week' => 'integer',
            'housing_checks_per_week' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'last_saved_at' => 'datetime',
            'lock_version' => 'integer',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function tenancy(): BelongsTo
    {
        return $this->belongsTo(Tenancy::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function supportStaff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'support_staff_id');
    }

    public function isAllocated(): bool
    {
        return $this->tenancy_id !== null;
    }

    public function placementProperty(): ?Property
    {
        return $this->tenancy?->property ?? $this->property;
    }

    public function placementRoom(): ?Room
    {
        return $this->tenancy?->room ?? $this->room;
    }

    public function placementTenancy(): ?Tenancy
    {
        if ($this->tenancy) {
            return $this->tenancy;
        }

        if (! $this->property_id) {
            return null;
        }

        $tenancy = new Tenancy([
            'tenant_id' => $this->tenant_id,
            'property_id' => $this->property_id,
            'room_id' => $this->room_id,
            'started_on' => $this->move_in_on,
            'visits_per_week' => $this->visits_per_week,
            'housing_checks_per_week' => $this->housing_checks_per_week,
            'support_staff_id' => $this->support_staff_id,
        ]);
        $tenancy->setRelation('property', $this->placementProperty());
        $tenancy->setRelation('room', $this->placementRoom());

        return $tenancy;
    }

    public function placementLabel(): string
    {
        $property = $this->placementProperty();
        $room = $this->placementRoom();

        if (! $property) {
            return 'Property not selected';
        }

        if ($room) {
            return $property->name.' · '.$room->name;
        }

        return $property->name.' · Whole property';
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(OnboardingDocumentSubmission::class)->orderBy('step_number')->orderBy('id');
    }

    public function isCompleted(): bool
    {
        return $this->status === OnboardingStatus::Completed;
    }

    public function decision(string $key): ?string
    {
        $value = $this->{$key} ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
