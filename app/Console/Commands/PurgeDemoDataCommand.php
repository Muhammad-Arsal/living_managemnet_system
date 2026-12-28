<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\Council;
use App\Models\Document;
use App\Models\MaintenanceJob;
use App\Models\Property;
use App\Models\ReferralOrganisation;
use App\Models\ReferralPerson;
use App\Models\Staff;
use App\Models\SupportDutyRecord;
use App\Models\SupportSessionVisit;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\Ticket;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PurgeDemoDataCommand extends Command
{
    protected $signature = 'demo:purge {--force : Run without confirmation}';

    protected $description = 'Remove dummy records created by DemoDataSeeder / ReferralSeeder / MaintenanceSeeder / SupportVisitSeeder / TenantOnboardingSeeder / PortalAccountSeeder';

    /** @var list<string> */
    private array $tenantEmails = [
        'alice.harper@example.com',
        'ben.foster@example.com',
        'chloe.nguyen@example.com',
        'daniel.price@example.com',
        'emma.walsh@example.com',
        'farah.khan@example.com',
        'george.patel@example.com',
        'hannah.brooks@example.com',
        'imran.ali@example.com',
        'jordan.ellis@example.com',
        'katie.morris@example.com',
        'liam.oconnor@example.com',
        'maya.singh@example.com',
        'noah.bennett@example.com',
        'olivia.grant@example.com',
    ];

    /** @var list<string> */
    private array $propertyNames = [
        'Oak House',
        'Willow Cottage',
        'Maple Flat',
        'Pine View',
        'Cedar HMO',
        'Birch Residences',
        'Elm Court',
        'Ash Lodge',
    ];

    /** @var list<string> */
    private array $staffEmails = [
        'staff@example.com',
        'sarah.mitchell@example.com',
        'james.okonkwo@example.com',
        'priya.sharma@example.com',
        'inactive.staff@example.com',
    ];

    /** @var list<string> */
    private array $councilEmails = [
        'council@example.com',
        'housing.leeds@example.com',
        'housing.bradford@example.com',
        'housing.york@example.com',
        'housing.wakefield@example.com',
        'housing.kirklees@example.com',
        'inactive.council@example.com',
    ];

    /** @var list<string> */
    private array $referralOrgNames = [
        'Change Grow Live',
        'Warwick Council Migration Housing',
        'Coventry Migrant Centre',
        'Carriers of Hope',
        'Salvation Army',
        'Cyrenians Coventry',
        'Joining Communities Together',
        'Authentic Centre Coventry',
    ];

    /** @var list<string> */
    private array $maintenanceDescriptions = [
        'Boiler is not firing. The tenant has no heating or hot water.',
        'Communal hallway light is out on the first floor.',
        'Annual gas safety inspection.',
    ];

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('Permanently delete seeded demo data from this database?')) {
            $this->warn('Aborted.');

            return self::FAILURE;
        }

        DB::transaction(function (): void {
            $tenantIds = Tenant::query()->whereIn('email', $this->tenantEmails)->pluck('id');
            $propertyIds = Property::query()->whereIn('name', $this->propertyNames)->pluck('id');
            $tenancyIds = Tenancy::query()
                ->where(function ($q) use ($tenantIds, $propertyIds) {
                    $q->whereIn('tenant_id', $tenantIds)->orWhereIn('property_id', $propertyIds);
                })
                ->pluck('id');

            SupportDutyRecord::query()->whereIn('tenancy_id', $tenancyIds)->delete();
            SupportSessionVisit::query()->whereIn('tenancy_id', $tenancyIds)->delete();

            if (Schema::hasTable('documents')) {
                Document::query()
                    ->where(function ($q) use ($tenantIds, $propertyIds) {
                        $q->where(function ($inner) use ($tenantIds) {
                            $inner->where('documentable_type', Tenant::class)
                                ->whereIn('documentable_id', $tenantIds);
                        })->orWhere(function ($inner) use ($propertyIds) {
                            $inner->where('documentable_type', Property::class)
                                ->whereIn('documentable_id', $propertyIds);
                        });
                    })
                    ->delete();
            }

            $ticketIds = Ticket::query()
                ->where(function ($q) {
                    $q->where('subject', 'like', '%demo%')
                        ->orWhere('subject', 'like', '%heating%')
                        ->orWhere('subject', 'like', '%Noise complaint%')
                        ->orWhere('reference', 'like', 'TKT-%');
                })
                ->when($propertyIds->isNotEmpty(), function ($q) use ($propertyIds) {
                    // Keep filtering soft — demo tickets are usually the only ones after a mistaken seed
                })
                ->pluck('id');

            // Prefer tickets linked to demo tenants/properties via participants if columns exist
            if (Schema::hasTable('ticket_participants')) {
                $participantTicketIds = DB::table('ticket_participants')
                    ->where(function ($q) use ($tenantIds) {
                        $q->where('participant_type', Tenant::class)->whereIn('participant_id', $tenantIds);
                    })
                    ->orWhere(function ($q) {
                        $q->where('participant_type', Staff::class)
                            ->whereIn('participant_id', Staff::query()->whereIn('email', $this->staffEmails)->pluck('id'));
                    })
                    ->orWhere(function ($q) {
                        $q->where('participant_type', Council::class)
                            ->whereIn('participant_id', Council::query()->whereIn('email', $this->councilEmails)->pluck('id'));
                    })
                    ->pluck('ticket_id');

                $ticketIds = $ticketIds->merge($participantTicketIds)->unique();
            }

            if ($ticketIds->isNotEmpty()) {
                if (Schema::hasTable('ticket_attachments')) {
                    DB::table('ticket_attachments')->whereIn('ticket_id', $ticketIds)->delete();
                }
                if (Schema::hasTable('ticket_replies')) {
                    DB::table('ticket_replies')->whereIn('ticket_id', $ticketIds)->delete();
                }
                if (Schema::hasTable('ticket_participants')) {
                    DB::table('ticket_participants')->whereIn('ticket_id', $ticketIds)->delete();
                }
                Ticket::query()->whereIn('id', $ticketIds)->delete();
            }

            MaintenanceJob::query()
                ->where(function ($q) use ($propertyIds) {
                    $q->whereIn('description', $this->maintenanceDescriptions);
                    if ($propertyIds->isNotEmpty()) {
                        $q->orWhereIn('property_id', $propertyIds);
                    }
                })
                ->delete();

            $peopleEmails = [
                'amina.begum@example.com',
                'omar.hassan@example.com',
                'leah.morgan@example.com',
                'samuel.adeyemi@example.com',
            ];
            ReferralPerson::query()->whereIn('email', $peopleEmails)->delete();

            $orgIds = ReferralOrganisation::query()->whereIn('name', $this->referralOrgNames)->pluck('id');
            if ($orgIds->isNotEmpty()) {
                if (Schema::hasTable('referral_organisation_contacts')) {
                    DB::table('referral_organisation_contacts')->whereIn('referral_organisation_id', $orgIds)->delete();
                }
                if (Schema::hasTable('referral_organisation_notes')) {
                    DB::table('referral_organisation_notes')->whereIn('referral_organisation_id', $orgIds)->delete();
                }
                ReferralOrganisation::query()->whereIn('id', $orgIds)->delete();
            }

            Tenancy::query()->whereIn('id', $tenancyIds)->delete();

            if (Schema::hasTable('rooms')) {
                DB::table('rooms')->whereIn('property_id', $propertyIds)->delete();
            }

            Property::query()->whereIn('id', $propertyIds)->delete();
            Tenant::query()->whereIn('id', $tenantIds)->delete();

            foreach (Staff::query()->whereIn('email', $this->staffEmails)->get() as $staff) {
                $staff->profile()?->delete();
                $staff->delete();
            }

            foreach (Council::query()->whereIn('email', $this->councilEmails)->get() as $council) {
                $council->profile()?->delete();
                $council->delete();
            }

            // Portal demo admin only if another admin remains
            $demoAdmin = Admin::query()->where('email', 'admin@example.com')->first();
            if ($demoAdmin && Admin::query()->where('id', '!=', $demoAdmin->id)->exists()) {
                $demoAdmin->profile()?->delete();
                $demoAdmin->delete();
            }
        });

        $this->info('Demo / dummy seeded data purged.');

        return self::SUCCESS;
    }
}
