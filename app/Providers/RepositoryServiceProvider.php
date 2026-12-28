<?php

namespace App\Providers;

use App\Repositories\AdminRepository;
use App\Repositories\AuditRepository;
use App\Repositories\Contracts\AdminRepositoryInterface;
use App\Repositories\Contracts\AuditRepositoryInterface;
use App\Repositories\Contracts\CouncilRepositoryInterface;
use App\Repositories\Contracts\DiaryEntryRepositoryInterface;
use App\Repositories\Contracts\DocumentRepositoryInterface;
use App\Repositories\Contracts\MaintenanceJobRepositoryInterface;
use App\Repositories\Contracts\EmailTemplateRepositoryInterface;
use App\Repositories\Contracts\EventTypeRepositoryInterface;
use App\Repositories\Contracts\PropertyRepositoryInterface;
use App\Repositories\Contracts\ReferralOrganisationRepositoryInterface;
use App\Repositories\Contracts\ReferralPersonRepositoryInterface;
use App\Repositories\Contracts\PropertyTypeRepositoryInterface;
use App\Repositories\Contracts\RoomRepositoryInterface;
use App\Repositories\Contracts\SiteSettingRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Repositories\Contracts\SupportDutyRecordRepositoryInterface;
use App\Repositories\Contracts\SupportSessionVisitRepositoryInterface;
use App\Repositories\Contracts\TenancyRepositoryInterface;
use App\Repositories\Contracts\TenantOnboardingRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Repositories\Contracts\TicketPriorityRepositoryInterface;
use App\Repositories\Contracts\TicketRepositoryInterface;
use App\Repositories\Contracts\TicketTypeRepositoryInterface;
use App\Repositories\CouncilRepository;
use App\Repositories\DiaryEntryRepository;
use App\Repositories\DocumentRepository;
use App\Repositories\MaintenanceJobRepository;
use App\Repositories\EmailTemplateRepository;
use App\Repositories\EventTypeRepository;
use App\Repositories\PropertyRepository;
use App\Repositories\ReferralOrganisationRepository;
use App\Repositories\ReferralPersonRepository;
use App\Repositories\PropertyTypeRepository;
use App\Repositories\RoomRepository;
use App\Repositories\SiteSettingRepository;
use App\Repositories\StaffRepository;
use App\Repositories\SupportDutyRecordRepository;
use App\Repositories\SupportSessionVisitRepository;
use App\Repositories\TenancyRepository;
use App\Repositories\TenantOnboardingRepository;
use App\Repositories\TenantRepository;
use App\Repositories\TicketPriorityRepository;
use App\Repositories\TicketRepository;
use App\Repositories\TicketTypeRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public array $bindings = [
        AdminRepositoryInterface::class => AdminRepository::class,
        StaffRepositoryInterface::class => StaffRepository::class,
        CouncilRepositoryInterface::class => CouncilRepository::class,
        DocumentRepositoryInterface::class => DocumentRepository::class,
        EmailTemplateRepositoryInterface::class => EmailTemplateRepository::class,
        SiteSettingRepositoryInterface::class => SiteSettingRepository::class,
        AuditRepositoryInterface::class => AuditRepository::class,
        TicketTypeRepositoryInterface::class => TicketTypeRepository::class,
        TicketPriorityRepositoryInterface::class => TicketPriorityRepository::class,
        TicketRepositoryInterface::class => TicketRepository::class,
        PropertyTypeRepositoryInterface::class => PropertyTypeRepository::class,
        TenantRepositoryInterface::class => TenantRepository::class,
        TenantOnboardingRepositoryInterface::class => TenantOnboardingRepository::class,
        PropertyRepositoryInterface::class => PropertyRepository::class,
        RoomRepositoryInterface::class => RoomRepository::class,
        TenancyRepositoryInterface::class => TenancyRepository::class,
        SupportSessionVisitRepositoryInterface::class => SupportSessionVisitRepository::class,
        SupportDutyRecordRepositoryInterface::class => SupportDutyRecordRepository::class,
        EventTypeRepositoryInterface::class => EventTypeRepository::class,
        DiaryEntryRepositoryInterface::class => DiaryEntryRepository::class,
        ReferralOrganisationRepositoryInterface::class => ReferralOrganisationRepository::class,
        ReferralPersonRepositoryInterface::class => ReferralPersonRepository::class,
        MaintenanceJobRepositoryInterface::class => MaintenanceJobRepository::class,
    ];
}
