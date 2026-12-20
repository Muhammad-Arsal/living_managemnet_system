<?php

namespace App\Services\Council;

use App\Enums\TicketStatus;
use App\Models\Council;
use App\Models\Tenant;
use App\Repositories\Contracts\DocumentRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Repositories\Contracts\TicketRepositoryInterface;

class CouncilDashboardService
{
    public function __construct(
        private readonly TenantRepositoryInterface $tenants,
        private readonly DocumentRepositoryInterface $documents,
        private readonly TicketRepositoryInterface $tickets,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function summary(Council $council): array
    {
        return [
            'tenants' => $this->tenants->countAll(),
            'currentTenants' => $this->tenants->countCurrent(),
            'lookingTenants' => $this->tenants->countLooking(),
            'pastTenants' => $this->tenants->countPast(),
            'documents' => $this->documents->countForType((new Tenant)->getMorphClass()),
            'openTickets' => $this->tickets->countByStatus(TicketStatus::Open->value, $council),
            'closedTickets' => $this->tickets->countByStatus(TicketStatus::Closed->value, $council),
            'recentTenants' => $this->tenants->recent(),
        ];
    }
}
