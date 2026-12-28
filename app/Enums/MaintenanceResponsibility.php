<?php

namespace App\Enums;

enum MaintenanceResponsibility: string
{
    case Us = 'us';
    case Landlord = 'landlord';

    public function label(): string
    {
        return match ($this) {
            self::Us => 'Future With Rneyz Housing',
            self::Landlord => 'Landlord',
        };
    }
}
