<?php

namespace App\Enums;

use Carbon\CarbonInterface;

enum DiaryNotificationPreference: string
{
    case None = 'none';
    case AtStart = 'at_start';
    case Minutes15 = '15_minutes';
    case Hour1 = '1_hour';
    case Day1 = '1_day';

    public function label(): string
    {
        return match ($this) {
            self::None => 'No reminder',
            self::AtStart => 'At event start',
            self::Minutes15 => '15 minutes before',
            self::Hour1 => '1 hour before',
            self::Day1 => '1 day before',
        };
    }

    /**
     * When the reminder should fire relative to the event start, or null for none.
     */
    public function remindAt(CarbonInterface $startAt): ?CarbonInterface
    {
        return match ($this) {
            self::None => null,
            self::AtStart => $startAt->copy(),
            self::Minutes15 => $startAt->copy()->subMinutes(15),
            self::Hour1 => $startAt->copy()->subHour(),
            self::Day1 => $startAt->copy()->subDay(),
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
            ->all();
    }
}
