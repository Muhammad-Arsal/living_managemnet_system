<?php

namespace App\Enums;

enum MaintenanceJobType: string
{
    case ReportedIssue = 'reported_issue';
    case Routine = 'routine';
    case Inspection = 'inspection';

    public function label(): string
    {
        return match ($this) {
            self::ReportedIssue => 'Reported issue',
            self::Routine => 'Routine maintenance',
            self::Inspection => 'Inspection',
        };
    }
}
