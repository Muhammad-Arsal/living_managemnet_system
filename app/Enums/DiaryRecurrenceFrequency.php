<?php

namespace App\Enums;

enum DiaryRecurrenceFrequency: string
{
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Monthly = 'monthly';
    case Yearly = 'yearly';

    public function label(): string
    {
        return match ($this) {
            self::Daily => 'Daily — every day',
            self::Weekly => 'Weekly — same weekday each week',
            self::Monthly => 'Monthly — same date each month',
            self::Yearly => 'Yearly — same date each year',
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
