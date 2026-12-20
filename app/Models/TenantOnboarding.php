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
