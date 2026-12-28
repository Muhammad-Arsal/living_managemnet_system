<?php

namespace App\Models;

use App\Enums\OnboardingStatus;
use App\Enums\TenantStatus;
use App\Models\Concerns\AuditsModelChanges;
use App\Models\Concerns\HasDocuments;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;
use OwenIt\Auditing\Contracts\Auditable;

class Tenant extends Model implements Auditable
{
    use AuditsModelChanges;
    use HasDocuments;

    protected $fillable = [
        'first_name',
        'last_name',
        'mobile_number',
        'email',
        'status',
        'date_of_birth',
        'national_insurance_number',
        'signature_path',
        'address_line_1',
        'address_line_2',
        'address_line_3',
        'city',
        'county',
        'postcode',
        'country',
    ];

    protected $attributes = [
        'status' => 'looking',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'status' => TenantStatus::class,
        ];
    }

    public function tenancies(): HasMany
    {
        return $this->hasMany(Tenancy::class)->orderByDesc('started_on');
    }

    public function currentTenancy(): HasOne
    {
        return $this->hasOne(Tenancy::class)->whereNull('ended_on');
    }

    public function onboardings(): HasMany
    {
        return $this->hasMany(TenantOnboarding::class)->orderByDesc('started_at')->orderByDesc('id');
    }

    public function pendingOnboarding(): HasOne
    {
        return $this->hasOne(TenantOnboarding::class)
            ->whereNull('tenancy_id')
            ->where('status', '!=', OnboardingStatus::Completed->value)
            ->latestOfMany();
    }

    public function currentOnboarding(): ?TenantOnboarding
    {
        $tenancy = $this->relationLoaded('currentTenancy')
            ? $this->currentTenancy
            : $this->currentTenancy()->with('onboarding')->first();

        if ($tenancy !== null) {
            if ($tenancy->relationLoaded('onboarding') && $tenancy->onboarding) {
                return $tenancy->onboarding;
            }

            $existing = $tenancy->onboarding()->first();
            if ($existing) {
                return $existing;
            }
        }

        if ($this->relationLoaded('pendingOnboarding')) {
            return $this->pendingOnboarding;
        }

        return $this->pendingOnboarding()->first();
    }

    public function onboardingStatus(): OnboardingStatus
    {
        $status = $this->currentOnboarding()?->status;

        return $status instanceof OnboardingStatus ? $status : OnboardingStatus::NotStarted;
    }

    public function canStartOnboarding(): bool
    {
        return true;
    }

    public function canOnboardToProperty(): bool
    {
        return ! $this->isCurrent() && $this->currentOnboarding() === null;
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function getInitialsAttribute(): string
    {
        return strtoupper(substr($this->first_name, 0, 1).substr($this->last_name, 0, 1));
    }

    public function isCurrent(): bool
    {
        if ($this->relationLoaded('currentTenancy')) {
            return $this->currentTenancy !== null;
        }

        return $this->currentTenancy()->exists();
    }

    public function occupancyStatus(): TenantStatus
    {
        if ($this->isCurrent()) {
            return TenantStatus::Current;
        }

        $status = $this->status instanceof TenantStatus
            ? $this->status
            : TenantStatus::tryFrom((string) $this->status);

        return $status ?? TenantStatus::Looking;
    }

    public function statusLabel(): string
    {
        return $this->occupancyStatus()->label();
    }

    public function isLooking(): bool
    {
        return $this->occupancyStatus() === TenantStatus::Looking;
    }

    public function formattedAddress(): ?string
    {
        return $this->currentTenancy?->property?->formattedAddress();
    }

    public function hasSignature(): bool
    {
        $path = $this->signature_path;

        return is_string($path) && $path !== '' && Storage::disk('public')->exists($path);
    }

    public function getSignatureUrlAttribute(): ?string
    {
        if (! $this->hasSignature()) {
            return null;
        }

        return '/storage/'.ltrim((string) $this->signature_path, '/');
    }

    public function signatureDataUri(): ?string
    {
        if (! $this->hasSignature()) {
            return null;
        }

        $path = (string) $this->signature_path;
        $contents = Storage::disk('public')->get($path);

        if (! is_string($contents) || $contents === '') {
            return null;
        }

        $mime = Storage::disk('public')->mimeType($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode($contents);
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where(function (Builder $inner) {
            $inner->where('status', TenantStatus::Current)
                ->orWhereHas('currentTenancy');
        });
    }

    public function scopePast(Builder $query): Builder
    {
        return $query->where('status', TenantStatus::Past)
            ->whereDoesntHave('currentTenancy');
    }

    public function scopeLooking(Builder $query): Builder
    {
        return $query->where('status', TenantStatus::Looking)
            ->whereDoesntHave('currentTenancy');
    }
}
