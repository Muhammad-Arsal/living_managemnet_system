<?php

namespace App\Enums;

enum TenantStatus: string
{
    case Past = 'past';
    case Looking = 'looking';
    case Current = 'current';

    public function label(): string
    {
        return match ($this) {
            self::Past => 'Past',
            self::Looking => 'Looking',
            self::Current => 'Current',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Current => 'lms-badge--success',
            self::Looking => 'lms-badge--warning',
            self::Past => 'lms-badge--muted',
        };
    }
}
