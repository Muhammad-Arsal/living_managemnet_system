<?php

namespace App\Enums;

enum DiaryEditScope: string
{
    case Occurrence = 'occurrence';
    case Series = 'series';

    public function label(): string
    {
        return match ($this) {
            self::Occurrence => 'This occurrence only',
            self::Series => 'This and future occurrences',
        };
    }
}
