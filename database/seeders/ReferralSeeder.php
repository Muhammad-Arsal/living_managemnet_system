<?php

namespace Database\Seeders;

use App\Enums\ReferralAccommodation;
use App\Enums\ReferralGender;
use App\Enums\ReferralOrganisationStatus;
use App\Models\Admin;
use App\Models\ReferralOrganisation;
use App\Models\ReferralPerson;
use Illuminate\Database\Seeder;

class ReferralSeeder extends Seeder
{
    public function run(): void
    {
        $author = Admin::query()->where('email', 'admin@example.com')->first();

        foreach ($this->organisations() as $row) {
            $organisation = ReferralOrganisation::query()->updateOrCreate(
                ['name' => $row['name']],
                [
                    'status' => $row['status'],
                    'client_base' => $row['client_base'],
                ]
            );

            if ($organisation->contacts()->exists()) {
                continue;
            }

            foreach ($row['contacts'] as $contact) {
                $organisation->contacts()->create($contact);
            }

            $organisation->notes()->create([
                'body' => $row['note'],
                'author_type' => $author?->getMorphClass(),
                'author_id' => $author?->getKey(),
            ]);
        }

        $organisations = ReferralOrganisation::query()->pluck('id', 'name');

        foreach ($this->people() as $row) {
            ReferralPerson::query()->updateOrCreate(
                ['name' => $row['name']],
                [
                    'referral_organisation_id' => $organisations[$row['organisation']] ?? null,
                    'phone' => $row['phone'],
                    'email' => $row['email'],
                    'current_address' => $row['current_address'],
                    'situation' => $row['situation'],
                    'move_in_by' => $row['move_in_by'],
                    'accommodation' => $row['accommodation'],
                    'gender' => $row['gender'],
                ]
            );
        }
    }

    /**
     * @return list<array{name: string, status: string, client_base: string, note: string, contacts: list<array{name: string, phone: ?string, email: ?string}>}>
     */
    private function organisations(): array
    {
        return [
            [
                'name' => 'Change Grow Live',
                'status' => ReferralOrganisationStatus::Active->value,
                'client_base' => 'Drug and alcohol, mental health',
                'note' => 'They send regular referrals. Email them when a room or flat is free.',
                'contacts' => [
                    ['name' => 'Shona Sutherland', 'phone' => '07400 900201', 'email' => 'shona.sutherland@example.com'],
                ],
            ],
            [
                'name' => 'Warwick Council Migration Housing',
                'status' => ReferralOrganisationStatus::Active->value,
                'client_base' => 'Immigrants, refugees',
                'note' => 'Wider team can send several referrals a week for Nuneaton, Bedworth, Rugby, and Leamington.',
                'contacts' => [
                    ['name' => 'Aimee Cole', 'phone' => null, 'email' => 'migration.housing@example.com'],
                    ['name' => 'Wider team', 'phone' => null, 'email' => 'migration.asylum@example.com'],
                ],
            ],
            [
                'name' => 'Coventry Migrant Centre',
                'status' => ReferralOrganisationStatus::Active->value,
                'client_base' => 'Immigrants, refugees',
                'note' => 'They email when they are full and have someone who needs a room.',
                'contacts' => [
                    ['name' => 'Jackie Capitani', 'phone' => null, 'email' => 'jackie@example.com'],
                ],
            ],
            [
                'name' => 'Carriers of Hope',
                'status' => ReferralOrganisationStatus::Active->value,
                'client_base' => 'Drug and alcohol, mental health',
                'note' => 'They send a person across when the referral is suitable.',
                'contacts' => [
                    ['name' => 'Dan Joyce', 'phone' => null, 'email' => 'referrals@example.com'],
                ],
            ],
            [
                'name' => 'Salvation Army',
                'status' => ReferralOrganisationStatus::WaitingForReply->value,
                'client_base' => 'Homelessness and supported housing',
                'note' => 'Emailed the Coventry corps. Waiting for a reply.',
                'contacts' => [
                    ['name' => 'Coventry City Corps', 'phone' => null, 'email' => 'coventry.corps@example.com'],
                ],
            ],
            [
                'name' => 'Cyrenians Coventry',
                'status' => ReferralOrganisationStatus::NeedToContact->value,
                'client_base' => 'Homelessness',
                'note' => 'They do provide referrals. Still need to call them.',
                'contacts' => [
                    ['name' => 'Office', 'phone' => '024 7600 0101', 'email' => null],
                ],
            ],
            [
                'name' => 'Joining Communities Together',
                'status' => ReferralOrganisationStatus::NeedToContact->value,
                'client_base' => 'Community support',
                'note' => 'Need to make first contact.',
                'contacts' => [
                    ['name' => null, 'phone' => '07800 900301', 'email' => null],
                ],
            ],
            [
                'name' => 'Authentic Centre Coventry',
                'status' => ReferralOrganisationStatus::NeedToContact->value,
                'client_base' => 'Immigrants, refugees',
                'note' => 'They asked to be emailed with what rooms are available.',
                'contacts' => [
                    ['name' => 'Esperance Barutwanayo', 'phone' => '07500 900401', 'email' => 'esperance@example.com'],
                ],
            ],
        ];
    }

    /**
     * @return list<array{name: string, organisation: string, phone: string, email: string, current_address: string, situation: string, move_in_by: string, accommodation: string, gender: string}>
     */
    private function people(): array
    {
        return [
            [
                'name' => 'Amina Begum',
                'organisation' => 'Change Grow Live',
                'phone' => '07700 900501',
                'email' => 'amina.begum@example.com',
                'current_address' => 'Coventry hostel',
                'situation' => 'Leaving temporary accommodation and needs a room this month.',
                'move_in_by' => now()->addDays(10)->toDateString(),
                'accommodation' => ReferralAccommodation::Room->value,
                'gender' => ReferralGender::Female->value,
            ],
            [
                'name' => 'Omar Hassan',
                'organisation' => 'Warwick Council Migration Housing',
                'phone' => '07700 900502',
                'email' => 'omar.hassan@example.com',
                'current_address' => 'Nuneaton, staying with friends',
                'situation' => 'Needs his own room. Can move as soon as a place is free.',
                'move_in_by' => now()->addDays(21)->toDateString(),
                'accommodation' => ReferralAccommodation::Room->value,
                'gender' => ReferralGender::Male->value,
            ],
            [
                'name' => 'Leah Morgan',
                'organisation' => 'Carriers of Hope',
                'phone' => '07700 900503',
                'email' => 'leah.morgan@example.com',
                'current_address' => 'Bedworth',
                'situation' => 'Looking for a flat rather than a shared room.',
                'move_in_by' => now()->addMonth()->toDateString(),
                'accommodation' => ReferralAccommodation::Flat->value,
                'gender' => ReferralGender::Female->value,
            ],
            [
                'name' => 'Samuel Adeyemi',
                'organisation' => 'Coventry Migrant Centre',
                'phone' => '07700 900504',
                'email' => 'samuel.adeyemi@example.com',
                'current_address' => 'Coventry',
                'situation' => 'Currently sofa surfing. Wants a room near Coventry.',
                'move_in_by' => now()->addDays(14)->toDateString(),
                'accommodation' => ReferralAccommodation::Room->value,
                'gender' => ReferralGender::Male->value,
            ],
        ];
    }
}
