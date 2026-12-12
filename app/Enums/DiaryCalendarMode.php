<?php

namespace App\Enums;

enum DiaryCalendarMode: string
{
    case Personal = 'personal';
    case Branch = 'branch';

    public function label(): string
    {
        return match ($this) {
            self::Personal => 'Personal',
            self::Branch => 'Branch',
        };
    }

    public static function fromInput(?string $value): self
    {
        return self::tryFrom((string) $value) ?? self::Personal;
    }
}
