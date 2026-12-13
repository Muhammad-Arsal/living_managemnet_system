<?php

namespace App\Enums;

enum ReferralAccommodation: string
{
    case Room = 'room';
    case Flat = 'flat';

    public function label(): string
    {
        return match ($this) {
            self::Room => 'Room',
            self::Flat => 'Flat',
        };
    }
}
