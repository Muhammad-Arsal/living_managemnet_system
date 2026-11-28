<?php

namespace App\Services\Staff;

use App\Enums\TicketStatus;
use App\Models\Staff;
use App\Repositories\Contracts\TicketRepositoryInterface;

class StaffDashboardService
{
    public function __construct(
        private readonly TicketRepositoryInterface $tickets,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function summary(Staff $staff): array
    {
        return [
            'openTickets' => $this->tickets->countByStatus(TicketStatus::Open->value, $staff),
            'closedTickets' => $this->tickets->countByStatus(TicketStatus::Closed->value, $staff),
            'tickets' => $this->tickets->countByStatus(null, $staff),
            'recentTickets' => $this->tickets->latestForDashboard($staff),
        ];
    }
}
