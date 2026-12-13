<?php

namespace App\Enums;

enum ReferralOrganisationStatus: string
{
    case Active = 'active';
    case WaitingForReply = 'waiting_reply';
    case NeedToContact = 'need_to_contact';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::WaitingForReply => 'Waiting for reply',
            self::NeedToContact => 'Need to contact',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active => 'lms-badge--success',
            self::WaitingForReply => 'lms-badge--warning',
            self::NeedToContact => 'lms-badge--muted',
        };
    }
}
