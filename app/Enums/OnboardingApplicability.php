<?php

namespace App\Enums;

enum OnboardingApplicability: string
{
    case Applicable = 'applicable';
    case NotApplicable = 'not_applicable';
    case Guidance = 'guidance';
    case PendingDecision = 'pending_decision';

    public function label(): string
    {
        return match ($this) {
            self::Applicable => 'Applicable',
            self::NotApplicable => 'Not Applicable',
            self::Guidance => 'Guidance',
            self::PendingDecision => 'Decision required',
        };
    }
}
