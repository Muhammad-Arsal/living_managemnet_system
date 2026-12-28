<?php

namespace Tests\Feature\Diary;

use App\Models\Admin;
use App\Models\Council;
use App\Models\DiaryEntry;
use App\Models\EventType;
use App\Models\Staff;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DiaryVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private Admin $adminA;

    private Admin $adminB;

    private Staff $staffA;

    private Staff $staffB;

    private EventType $eventType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('X-Requested-With', 'XMLHttpRequest');
        Mail::fake();

        $this->adminA = $this->makeAdmin('admin.a@example.com');
        $this->adminB = $this->makeAdmin('admin.b@example.com');
        $this->staffA = $this->makeStaff('staff.a@example.com');
        $this->staffB = $this->makeStaff('staff.b@example.com');
        $this->eventType = EventType::query()->create([
            'name' => 'Meeting',
            'slug' => 'meeting',
            'color' => '#2563EB',
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    public function test_staff_private_entry_is_visible_only_to_its_creator(): void
    {
        $entry = $this->createEntry($this->staffA, ['is_private' => true]);

        $this->assertCanSee($this->staffA, $entry);
        $this->assertCannotSee($this->staffB, $entry);
        $this->assertCannotSee($this->adminA, $entry);
        $this->assertCannotSee($this->adminB, $entry);
    }

    public function test_staff_non_private_entry_is_visible_to_admins_but_not_other_staff(): void
    {
        $entry = $this->createEntry($this->staffA, ['is_private' => false]);

        $this->assertCanSee($this->staffA, $entry);
        $this->assertCanSee($this->adminA, $entry);
        $this->assertCanSee($this->adminB, $entry);
        $this->assertCannotSee($this->staffB, $entry);
    }

    public function test_admin_private_entry_is_visible_only_to_its_creator(): void
    {
        $entry = $this->createEntry($this->adminA, ['is_private' => true]);

        $this->assertCanSee($this->adminA, $entry);
        $this->assertCannotSee($this->adminB, $entry);
        $this->assertCannotSee($this->staffA, $entry);
        $this->assertCannotSee($this->staffB, $entry);
    }

    public function test_admin_non_private_entry_is_visible_to_admins_but_not_staff(): void
    {
        $entry = $this->createEntry($this->adminA, ['is_private' => false]);

        $this->assertCanSee($this->adminA, $entry);
        $this->assertCanSee($this->adminB, $entry);
        $this->assertCannotSee($this->staffA, $entry);
        $this->assertCannotSee($this->staffB, $entry);
    }

    public function test_assigned_people_do_not_see_private_entries_only_creator_does(): void
    {
        $entry = $this->createEntry($this->staffA, [
            'is_private' => true,
            'assigned_admin_ids' => [$this->adminB->id],
            'assigned_staff_ids' => [$this->staffB->id],
        ]);

        $this->assertCanSee($this->staffA, $entry);
        $this->assertCannotSee($this->adminB, $entry);
        $this->assertCannotSee($this->staffB, $entry);
        $this->assertCannotSee($this->adminA, $entry);
    }

    public function test_assigned_people_see_non_private_entries(): void
    {
        $entry = $this->createEntry($this->staffA, [
            'is_private' => false,
            'assigned_staff_ids' => [$this->staffB->id],
        ]);

        $this->assertCanSee($this->staffB, $entry);
        $this->assertCanSee($this->adminA, $entry);
    }

    public function test_personal_mode_only_lists_own_and_assigned_entries(): void
    {
        $shared = $this->createEntry($this->adminA, ['is_private' => false]);
        $privateAssigned = $this->createEntry($this->adminA, ['is_private' => true, 'assigned_admin_ids' => [$this->adminB->id]]);
        $assigned = $this->createEntry($this->adminA, ['is_private' => false, 'assigned_admin_ids' => [$this->adminB->id]]);
        $own = $this->createEntry($this->adminB, ['is_private' => false]);

        $personal = $this->eventIds($this->adminB, 'personal');
        $branch = $this->eventIds($this->adminB, 'branch');

        $this->assertEqualsCanonicalizing([$assigned->id, $own->id], $personal);
        $this->assertEqualsCanonicalizing([$shared->id, $assigned->id, $own->id], $branch);
        $this->assertNotContains($privateAssigned->id, $personal);
        $this->assertNotContains($privateAssigned->id, $branch);
    }

    public function test_staff_cannot_change_entries_they_did_not_create_even_when_assigned(): void
    {
        $entry = $this->createEntry($this->adminA, [
            'is_private' => false,
            'assigned_staff_ids' => [$this->staffA->id],
        ]);

        $this->actingAs($this->staffA, 'staff')
            ->putJson(route('staff.diary.update', $entry), $this->payload(['note' => 'Changed']))
            ->assertForbidden();

        $this->actingAs($this->staffA, 'staff')
            ->deleteJson(route('staff.diary.destroy', $entry))
            ->assertForbidden();

        $this->actingAs($this->staffA, 'staff')
            ->getJson(route('staff.diary.show', $entry))
            ->assertOk()
            ->assertJsonPath('data.can_update', false)
            ->assertJsonPath('data.can_delete', false);

        $this->assertDatabaseHas('diary_entries', ['id' => $entry->id, 'note' => null]);
    }

    public function test_staff_can_change_own_entries_and_admin_can_change_visible_staff_entries(): void
    {
        $entry = $this->createEntry($this->staffA, ['is_private' => false]);

        $this->actingAs($this->staffA, 'staff')
            ->putJson(route('staff.diary.update', $entry), $this->payload(['note' => 'Staff edit']))
            ->assertOk();

        $this->actingAs($this->adminA, 'admin')
            ->putJson(route('admin.diary.update', $entry), $this->payload(['note' => 'Admin edit']))
            ->assertOk();

        $this->assertDatabaseHas('diary_entries', ['id' => $entry->id, 'note' => 'Admin edit']);

        $this->actingAs($this->adminB, 'admin')
            ->deleteJson(route('admin.diary.destroy', $entry))
            ->assertOk();

        $this->assertDatabaseMissing('diary_entries', ['id' => $entry->id]);
    }

    public function test_hidden_entries_cannot_be_changed_by_admins(): void
    {
        $entry = $this->createEntry($this->staffA, ['is_private' => true]);

        $this->actingAs($this->adminA, 'admin')
            ->putJson(route('admin.diary.update', $entry), $this->payload(['note' => 'Nope']))
            ->assertNotFound();

        $this->actingAs($this->adminA, 'admin')
            ->deleteJson(route('admin.diary.destroy', $entry))
            ->assertNotFound();
    }

    public function test_diary_calendar_page_and_sidebar_are_available_to_admin_and_staff_only(): void
    {
        $jsonUrl = fn (string $name) => str_replace('/', '\/', route($name));

        $this->actingAs($this->adminA, 'admin')
            ->get(route('admin.diary.index'))
            ->assertOk()
            ->assertSee('New event')
            ->assertSee('data-diary-edit', false)
            ->assertSee($jsonUrl('admin.diary.events'), false);

        $this->actingAs($this->staffA, 'staff')
            ->get(route('staff.diary.index'))
            ->assertOk()
            ->assertSee($jsonUrl('staff.diary.events'), false)
            ->assertDontSee($jsonUrl('admin.diary.events'), false);

        $this->actingAs($this->staffA, 'staff')
            ->get(route('staff.dashboard'))
            ->assertSee(route('staff.diary.index'), false);

        $council = Council::query()->create([
            'name' => 'Council User',
            'email' => 'council@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $council->profile()->create([]);

        $this->assertFalse(app('router')->has('council.diary.index'));

        $this->actingAs($council, 'council')
            ->get(route('council.dashboard'))
            ->assertOk()
            ->assertDontSee('/diary', false);
    }

    public function test_html_show_redirects_to_the_calendar_focused_on_the_entry(): void
    {
        $entry = $this->createEntry($this->staffA);

        $this->actingAs($this->staffA, 'staff')
            ->get(route('staff.diary.show', $entry))
            ->assertRedirect(route('staff.diary.index', [
                'date' => $entry->start_at->toDateString(),
                'entry' => $entry->id,
            ]));
    }

    private function assertCanSee(Model $viewer, DiaryEntry $entry): void
    {
        $this->assertContains($entry->id, $this->eventIds($viewer, 'branch'), class_basename($viewer).' '.$viewer->email.' should see the entry in the calendar feed.');

        $this->actingAs($viewer, $viewer->portalKey())
            ->getJson(route($viewer->portalKey().'.diary.show', $entry))
            ->assertOk()
            ->assertJsonPath('data.id', $entry->id);
    }

    private function assertCannotSee(Model $viewer, DiaryEntry $entry): void
    {
        $this->assertNotContains($entry->id, $this->eventIds($viewer, 'branch'), class_basename($viewer).' '.$viewer->email.' should not see the entry in the calendar feed.');

        $this->actingAs($viewer, $viewer->portalKey())
            ->getJson(route($viewer->portalKey().'.diary.show', $entry))
            ->assertNotFound();
    }

    /**
     * @return list<int>
     */
    private function eventIds(Model $viewer, string $mode): array
    {
        $panel = $viewer->portalKey();

        return collect(
            $this->actingAs($viewer, $panel)
                ->getJson(route($panel.'.diary.events', [
                    'start' => '2027-01-04T00:00:00+05:00',
                    'end' => '2027-01-11T00:00:00+05:00',
                    'mode' => $mode,
                ]))
                ->assertOk()
                ->json()
        )->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    private function createEntry(Model $creator, array $overrides = []): DiaryEntry
    {
        $panel = $creator->portalKey();

        $response = $this->actingAs($creator, $panel)
            ->postJson(route($panel.'.diary.store'), $this->payload($overrides))
            ->assertCreated();

        return DiaryEntry::query()->findOrFail($response->json('data.id'));
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'event_type_id' => $this->eventType->id,
            'start_at' => '2027-01-06T10:00',
            'end_at' => '2027-01-06T11:00',
            'note' => null,
            'assigned_admin_ids' => [],
            'assigned_staff_ids' => [],
            'is_private' => false,
            'notification' => 'none',
            'is_recurring' => false,
        ], $overrides);
    }

    private function makeAdmin(string $email): Admin
    {
        $admin = Admin::query()->create([
            'name' => 'Admin '.$email,
            'email' => $email,
            'password' => 'password',
            'is_active' => true,
        ]);
        $admin->profile()->create([]);

        return $admin;
    }

    private function makeStaff(string $email): Staff
    {
        $staff = Staff::query()->create([
            'name' => 'Staff '.$email,
            'email' => $email,
            'password' => 'password',
            'is_active' => true,
        ]);
        $staff->profile()->create([]);

        return $staff;
    }
}
