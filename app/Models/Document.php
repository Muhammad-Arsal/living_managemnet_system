<?php

namespace App\Models;

use App\Models\Concerns\AuditsModelChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use OwenIt\Auditing\Contracts\Auditable;

class Document extends Model implements Auditable
{
    use AuditsModelChanges;

    protected $fillable = [
        'documentable_type',
        'documentable_id',
        'original_name',
        'name',
        'disk',
        'path',
        'mime_type',
        'size',
        'category',
        'template_key',
        'reference_code',
        'onboarding_submission_id',
    ];

    public function onboardingSubmission(): BelongsTo
    {
        return $this->belongsTo(OnboardingDocumentSubmission::class, 'onboarding_submission_id');
    }

    public function isOnboardingGenerated(): bool
    {
        return $this->onboarding_submission_id !== null;
    }

    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function displayName(): string
    {
        $name = is_string($this->name) ? trim($this->name) : '';

        return $name !== '' ? $name : (string) $this->original_name;
    }

    public function downloadName(): string
    {
        $display = $this->displayName();
        $extension = pathinfo((string) $this->original_name, PATHINFO_EXTENSION);

        if ($extension === '') {
            return $display;
        }

        $suffix = '.'.$extension;
        if (str_ends_with(mb_strtolower($display), mb_strtolower($suffix))) {
            return $display;
        }

        return $display.$suffix;
    }

    public function formattedSize(): string
    {
        $bytes = $this->size;

        if ($bytes < 1024) {
            return $bytes.' B';
        }

        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return number_format($bytes / 1048576, 1).' MB';
    }

    public function extensionLabel(): string
    {
        $extension = strtoupper((string) pathinfo((string) $this->original_name, PATHINFO_EXTENSION));

        return $extension !== '' ? $extension : 'FILE';
    }
}
