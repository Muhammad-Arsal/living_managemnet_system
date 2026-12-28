<?php

namespace App\Enums;

enum OnboardingStatus: string
{
    case NotStarted = 'not_started';
    case InProgress = 'in_progress';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::NotStarted => 'Not Started',
            self::InProgress => 'In Progress',
            self::Completed => 'Completed',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::NotStarted => 'lms-badge--muted',
            self::InProgress => 'lms-badge--warning',
            self::Completed => 'lms-badge--success',
        };
    }

    public function actionLabel(): string
    {
        return match ($this) {
            self::NotStarted => 'Onboard to property',
            self::InProgress => 'Continue Onboarding',
            self::Completed => 'View Onboarding',
        };
    }
}
