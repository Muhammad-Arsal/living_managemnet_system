<?php

namespace App\Enums;

enum OnboardingDocumentStatus: string
{
    case NotStarted = 'not_started';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case NotApplicable = 'not_applicable';
    case RequiresAttention = 'requires_attention';

    public function label(): string
    {
        return match ($this) {
            self::NotStarted => 'Not Started',
            self::InProgress => 'In Progress',
            self::Completed => 'Completed',
            self::NotApplicable => 'Not Applicable',
            self::RequiresAttention => 'Requires Attention',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::NotStarted => 'lms-badge--muted',
            self::InProgress => 'lms-badge--warning',
            self::Completed => 'lms-badge--success',
            self::NotApplicable => 'lms-badge--muted',
            self::RequiresAttention => 'lms-badge--danger',
        };
    }

    public function stepperClass(): string
    {
        return match ($this) {
            self::Completed => 'is-complete',
            self::InProgress => 'is-partial',
            self::RequiresAttention => 'is-attention',
            self::NotApplicable => 'is-na',
            self::NotStarted => 'is-pending',
        };
    }
}
