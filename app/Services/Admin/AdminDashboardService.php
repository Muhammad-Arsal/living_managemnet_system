<?php

namespace App\Services\Admin;

use App\Enums\TicketStatus;
use App\Repositories\Contracts\AdminRepositoryInterface;
use App\Repositories\Contracts\CouncilRepositoryInterface;
use App\Repositories\Contracts\MaintenanceJobRepositoryInterface;
use App\Repositories\Contracts\PropertyRepositoryInterface;
use App\Repositories\Contracts\ReferralPersonRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Repositories\Contracts\TicketRepositoryInterface;
use App\Services\Support\SupportDutyService;

class AdminDashboardService
{
    public function __construct(
        private readonly TenantRepositoryInterface $tenants,
        private readonly PropertyRepositoryInterface $properties,
        private readonly StaffRepositoryInterface $staff,
        private readonly CouncilRepositoryInterface $councils,
        private readonly AdminRepositoryInterface $admins,
        private readonly TicketRepositoryInterface $tickets,
        private readonly ReferralPersonRepositoryInterface $referralPeople,
        private readonly MaintenanceJobRepositoryInterface $maintenanceJobs,
        private readonly SupportDutyService $supportDuties,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $dueCounts = $this->supportDuties->dueCounts();

        return [
            'tenants' => $this->tenants->countAll(),
            'currentTenants' => $this->tenants->countCurrent(),
            'lookingTenants' => $this->tenants->countLooking(),
            'pastTenants' => $this->tenants->countPast(),
            'properties' => $this->properties->countAll(),
            'occupiedProperties' => $this->properties->countOccupied(),
            'vacantProperties' => $this->properties->countVacant(),
            'staff' => $this->staff->countAll(),
            'councils' => $this->councils->countAll(),
            'admins' => $this->admins->countAll(),
            'waitingReferrals' => $this->referralPeople->countAll(),
            'outstandingMaintenance' => $this->maintenanceJobs->countOutstanding(),
            'dueSupportVisits' => $dueCounts['total'],
            'dueSupportCounts' => $dueCounts,
            'myDueSupportVisits' => $this->supportDuties->dueCounts(null, true)['total'],
            'openTickets' => $this->tickets->countByStatus(TicketStatus::Open->value),
            'closedTickets' => $this->tickets->countByStatus(TicketStatus::Closed->value),
            'recentTenants' => $this->tenants->recent(),
            'recentTickets' => $this->tickets->latestForDashboard(),
            'dueSupportItems' => $this->supportDuties->dueItems()->take(8),
        ];
    }
}
