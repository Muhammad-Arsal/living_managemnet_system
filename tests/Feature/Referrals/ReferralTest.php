<?php

namespace Tests\Feature\Referrals;

use App\Enums\ReferralAccommodation;
use App\Enums\ReferralGender;
use App\Enums\ReferralOrganisationStatus;
use App\Models\Admin;
use App\Models\Council;
use App\Models\ReferralOrganisation;
use App\Models\ReferralPerson;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferralTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_organisations_contacts_and_notes(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.referrals.organisations.index'))
            ->assertOk()
            ->assertSee('Organisations')
            ->assertSee('No referral organisations yet.');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.referrals.organisations.store'), [
                'name' => 'Change Grow Live',
                'status' => ReferralOrganisationStatus::Active->value,
                'client_base' => 'Drug and alcohol, mental health',
                'note' => 'They send regular referrals.',
                'contacts' => [
                    ['name' => '', 'phone' => '', 'email' => ''],
                    ['name' => 'Shona Sutherland', 'phone' => '07460000000', 'email' => 'shona@example.com'],
                ],
            ])
            ->assertRedirect(route('admin.referrals.organisations.index'));

        $organisation = ReferralOrganisation::query()->where('name', 'Change Grow Live')->firstOrFail();
        $this->assertSame(ReferralOrganisationStatus::Active, $organisation->status);
        $this->assertCount(1, $organisation->contacts);
        $this->assertSame('shona@example.com', $organisation->contacts->first()->email);
        $this->assertSame('They send regular referrals.', $organisation->notes()->first()->body);
        $this->assertSame($admin->id, $organisation->notes()->first()->author_id);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.referrals.organisations.show', $organisation))
            ->assertOk()
            ->assertSee('Shona Sutherland')
            ->assertSee('They send regular referrals.')
            ->assertSee('What they have said')
            ->assertDontSee('Save changes')
            ->assertDontSee('Add note')
            ->assertSee(route('admin.referrals.organisations.edit', $organisation), false)
            ->assertSee('Edit');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.referrals.organisations.edit', $organisation))
            ->assertOk()
            ->assertSee('Shona Sutherland')
            ->assertSee('They send regular referrals.')
            ->assertSee('What they have said');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.referrals.organisations.index', ['search' => 'shona@example.com', 'status' => 'active']))
            ->assertOk()
            ->assertSee('Change Grow Live');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.referrals.organisations.update', $organisation), [
                'name' => 'Change Grow Live',
                'status' => ReferralOrganisationStatus::WaitingForReply->value,
                'client_base' => 'Mental health',
                'contacts' => [
                    [
                        'id' => $organisation->contacts->first()->id,
                        'name' => 'Shona Sutherland',
                        'phone' => '07460000000',
                        'email' => 'shona@example.com',
                    ],
                    ['name' => 'Duty team', 'phone' => '02470000000', 'email' => ''],
                ],
            ])
            ->assertRedirect(route('admin.referrals.organisations.edit', $organisation));

        $organisation->refresh();
        $this->assertSame(ReferralOrganisationStatus::WaitingForReply, $organisation->status);
        $this->assertCount(2, $organisation->contacts);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.referrals.organisations.notes.store', $organisation), [
                'body' => 'Emailed them, waiting for a reply.',
            ])
            ->assertRedirect(route('admin.referrals.organisations.edit', $organisation));

        $this->assertSame(2, $organisation->notes()->count());

        $note = $organisation->notes()->where('body', 'Emailed them, waiting for a reply.')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.referrals.organisations.notes.destroy', [$organisation, $note]))
            ->assertRedirect(route('admin.referrals.organisations.edit', $organisation));

        $this->assertDatabaseMissing('referral_organisation_notes', ['id' => $note->id]);
    }

    public function test_empty_contacts_are_cleared_and_duplicate_names_are_rejected(): void
    {
        $admin = $this->makeAdmin();
        $organisation = ReferralOrganisation::query()->create([
            'name' => 'Salvation Army',
            'status' => ReferralOrganisationStatus::NeedToContact->value,
        ]);
        $organisation->contacts()->create(['phone' => '02470000000']);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.referrals.organisations.store'), [
                'name' => 'Salvation Army',
                'status' => ReferralOrganisationStatus::Active->value,
                'contacts' => [
                    ['email' => 'not-an-email'],
                ],
            ])
            ->assertSessionHasErrors(['name', 'contacts.0.email']);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.referrals.organisations.update', $organisation), [
                'name' => 'Salvation Army',
                'status' => ReferralOrganisationStatus::NeedToContact->value,
                'contacts' => [
                    ['name' => '', 'phone' => '', 'email' => ''],
                ],
            ])
            ->assertRedirect(route('admin.referrals.organisations.edit', $organisation));

        $this->assertSame(0, $organisation->contacts()->count());
    }

    public function test_admin_and_staff_share_the_waiting_list_and_can_filter_it(): void
    {
        $admin = $this->makeAdmin();
        $staff = $this->makeStaff();
        $organisation = ReferralOrganisation::query()->create([
            'name' => 'Carriers of Hope',
            'status' => ReferralOrganisationStatus::Active->value,
            'client_base' => 'Mental health',
        ]);

        $this->actingAs($staff, 'staff')
            ->get(route('staff.referrals.people.create', ['organisation' => $organisation->id]))
            ->assertOk()
            ->assertSee('Add person')
            ->assertSee('Carriers of Hope');

        $this->actingAs($staff, 'staff')
            ->post(route('staff.referrals.people.store'), [
                'name' => 'Amina Khan',
                'phone' => '07111111111',
                'current_address' => 'Coventry hostel',
                'situation' => 'Needs to leave this week',
                'move_in_by' => '2026-12-20',
                'accommodation' => ReferralAccommodation::Room->value,
                'gender' => ReferralGender::Female->value,
                'referral_organisation_id' => $organisation->id,
            ])
            ->assertRedirect(route('staff.referrals.people.index'));

        $this->actingAs($admin, 'admin')
            ->post(route('admin.referrals.people.store'), [
                'name' => 'James Owen',
                'accommodation' => ReferralAccommodation::Flat->value,
                'gender' => ReferralGender::Male->value,
                'move_in_by' => '2027-02-01',
            ])
            ->assertRedirect(route('admin.referrals.people.index'));

        $this->actingAs($admin, 'admin')
            ->get(route('admin.referrals.people.index', [
                'gender' => 'female',
                'accommodation' => 'room',
                'organisation' => $organisation->id,
            ]))
            ->assertOk()
            ->assertSee('Amina Khan')
            ->assertDontSee('James Owen');

        $this->actingAs($staff, 'staff')
            ->get(route('staff.referrals.people.index'))
            ->assertOk()
            ->assertSee('Amina Khan')
            ->assertSee('James Owen')
            ->assertSee(route('staff.referrals.people.show', ReferralPerson::query()->where('name', 'Amina Khan')->first()), false)
            ->assertSee(route('staff.referrals.people.edit', ReferralPerson::query()->where('name', 'Amina Khan')->first()), false)
            ->assertDontSee(route('admin.referrals.people.edit', ReferralPerson::query()->where('name', 'Amina Khan')->first()), false);

        $person = ReferralPerson::query()->where('name', 'Amina Khan')->firstOrFail();

        $this->actingAs($staff, 'staff')
            ->get(route('staff.referrals.people.show', $person))
            ->assertOk()
            ->assertSee('Amina Khan')
            ->assertSee('Needs to leave this week')
            ->assertDontSee('Save changes')
            ->assertSee(route('staff.referrals.people.edit', $person), false)
            ->assertSee('Edit');

        $this->actingAs($staff, 'staff')
            ->delete(route('staff.referrals.people.destroy', $person))
            ->assertRedirect(route('staff.referrals.people.index'));

        $this->assertDatabaseMissing('referral_people', ['id' => $person->id]);
        $this->assertSame(1, ReferralPerson::query()->count());
    }

    public function test_deleting_an_organisation_keeps_waiting_people(): void
    {
        $admin = $this->makeAdmin();
        $organisation = ReferralOrganisation::query()->create([
            'name' => 'Cyrenians',
            'status' => ReferralOrganisationStatus::NeedToContact->value,
        ]);
        $organisation->contacts()->create(['email' => 'office@example.com']);
        $organisation->notes()->create(['body' => 'Need to call them.']);
        $person = ReferralPerson::query()->create([
            'referral_organisation_id' => $organisation->id,
            'name' => 'Priya Shah',
            'accommodation' => ReferralAccommodation::Room->value,
            'gender' => ReferralGender::Female->value,
        ]);

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.referrals.organisations.destroy', $organisation))
            ->assertRedirect(route('admin.referrals.organisations.index'));

        $this->assertDatabaseMissing('referral_organisations', ['id' => $organisation->id]);
        $this->assertDatabaseMissing('referral_organisation_contacts', ['email' => 'office@example.com']);
        $this->assertSame(null, $person->fresh()->referral_organisation_id);
    }

    public function test_dashboards_count_people_waiting_to_be_housed(): void
    {
        $admin = $this->makeAdmin();
        $staff = $this->makeStaff();

        ReferralPerson::query()->create([
            'name' => 'One',
            'accommodation' => ReferralAccommodation::Room->value,
            'gender' => ReferralGender::Male->value,
        ]);
        ReferralPerson::query()->create([
            'name' => 'Two',
            'accommodation' => ReferralAccommodation::Flat->value,
            'gender' => ReferralGender::Female->value,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Waiting referrals', '2', 'People waiting to be housed']);

        $this->actingAs($staff, 'staff')
            ->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Waiting referrals', '2', 'People waiting to be housed']);
    }

    public function test_council_and_guests_cannot_open_referrals(): void
    {
        $council = Council::query()->create([
            'name' => 'Council User',
            'email' => 'council-referrals@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $council->profile()->create([]);

        $this->get(route('admin.referrals.organisations.index'))
            ->assertRedirect(route('admin.login'));

        $this->actingAs($council, 'council')
            ->get(route('admin.referrals.people.index'))
            ->assertRedirect(route('admin.login'));

        $this->actingAs($council, 'council')
            ->get(route('council.dashboard'))
            ->assertOk()
            ->assertDontSee(route('admin.referrals.organisations.index'), false)
            ->assertDontSee(route('staff.referrals.organisations.index'), false);

        $this->assertFalse(app('router')->has('council.referrals.organisations.index'));
    }

    private function makeAdmin(): Admin
    {
        $admin = Admin::query()->create([
            'name' => 'Admin User',
            'email' => 'admin-referrals@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $admin->profile()->create([]);

        return $admin;
    }

    private function makeStaff(): Staff
    {
        $staff = Staff::query()->create([
            'name' => 'Staff User',
            'email' => 'staff-referrals@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $staff->profile()->create([]);

        return $staff;
    }
}
