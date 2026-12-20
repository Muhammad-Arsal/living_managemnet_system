<?php

namespace App\Models;

use App\Enums\DocumentTemplateKey;
use App\Enums\OnboardingDocumentStatus;
use App\Models\Concerns\AuditsModelChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;

class OnboardingDocumentSubmission extends Model implements Auditable
{
    use AuditsModelChanges;

    protected $fillable = [
        'tenant_onboarding_id',
        'document_code',
        'template_key',
        'template_version',
        'step_number',
        'status',
        'applicability',
        'form_data',
        'attachments',
        'document_id',
        'completed_at',
        'last_saved_at',
        'created_by_type',
        'created_by_id',
        'updated_by_type',
        'updated_by_id',
        'updated_by_name',
    ];

    protected function casts(): array
    {
        return [
            'status' => OnboardingDocumentStatus::class,
            'form_data' => 'array',
            'attachments' => 'array',
            'step_number' => 'integer',
            'completed_at' => 'datetime',
            'last_saved_at' => 'datetime',
        ];
    }

    public function onboarding(): BelongsTo
    {
        return $this->belongsTo(TenantOnboarding::class, 'tenant_onboarding_id');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function template(): ?DocumentTemplateKey
    {
        return DocumentTemplateKey::tryFrom((string) $this->template_key);
    }

    public function isGuidance(): bool
    {
        return $this->applicability === 'guidance';
    }

    public function isNotApplicable(): bool
    {
        return $this->status === OnboardingDocumentStatus::NotApplicable
            || $this->applicability === 'not_applicable';
    }
}
