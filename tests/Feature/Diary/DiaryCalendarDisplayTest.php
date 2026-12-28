<?php

namespace Tests\Feature\Diary;

use App\Models\Admin;
use App\Models\DiaryEntry;
use App\Models\EventType;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DiaryCalendarDisplayTest extends TestCase
{
    use RefreshDatabase;

    private EventType $eventType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('X-Requested-With', 'XMLHttpRequest');
        Mail::fake();

        $this->eventType = EventType::query()->create([
            'name' => 'Meeting',
            'slug' => 'meeting',
            'color' => '#2563EB',
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    public function test_calendar_feed_shows_note_as_event_title(): void
    {
        $staff = $this->makeStaff('note.staff@example.com');

        $this->actingAs($staff, 'staff')
            ->postJson(route('staff.diary.store'), [
                'event_type_id' => $this->eventType->id,
                'start_at' => '2027-01-06T10:00',
                'end_at' => '2027-01-06T11:00',
                'note' => 'rakheem testing',
                'assigned_admin_ids' => [],
                'assigned_staff_ids' => [],
                'is_private' => false,
                'notification' => 'none',
                'is_recurring' => false,
            ])
            ->assertCreated();

        $events = $this->actingAs($staff, 'staff')
            ->getJson(route('staff.diary.events', [
                'start' => '2027-01-04T00:00:00',
                'end' => '2027-01-11T00:00:00',
                'mode' => 'personal',
            ]))
            ->assertOk()
            ->json();

        $this->assertNotEmpty($events);
        $this->assertSame('rakheem testing', $events[0]['title']);
        $this->assertSame('rakheem testing', $events[0]['extendedProps']['note']);
        $this->assertSame('Meeting', $events[0]['extendedProps']['event_type']);
    }

    public function test_staff_diary_color_is_used_on_calendar_events(): void
    {
        $staff = $this->makeStaff('colour.staff@example.com', '#E11D48');
        $admin = $this->makeAdmin('colour.admin@example.com');

        $entry = DiaryEntry::query()->create([
            'event_type_id' => $this->eventType->id,
            'creator_type' => $staff->getMorphClass(),
            'creator_id' => $staff->id,
            'start_at' => '2027-01-06 10:00:00',
            'end_at' => '2027-01-06 11:00:00',
            'note' => 'Colour check',
            'is_private' => false,
            'notification' => 'none',
            'is_recurring' => false,
        ]);

        $events = $this->actingAs($admin, 'admin')
            ->getJson(route('admin.diary.events', [
                'start' => '2027-01-04T00:00:00',
                'end' => '2027-01-11T00:00:00',
                'mode' => 'branch',
            ]))
            ->assertOk()
            ->json();

        $match = collect($events)->firstWhere('id', (string) $entry->id);

        $this->assertNotNull($match);
        $this->assertSame('#E11D48', strtoupper($match['backgroundColor']));
        $this->assertSame('#E11D48', strtoupper($match['borderColor']));
        $this->assertNotSame(strtoupper($this->eventType->color), strtoupper($match['backgroundColor']));
    }

    public function test_admin_diary_color_is_used_on_calendar_events(): void
    {
        $admin = $this->makeAdmin('colour.admin.creator@example.com', '#7C3AED');

        $entry = DiaryEntry::query()->create([
            'event_type_id' => $this->eventType->id,
            'creator_type' => $admin->getMorphClass(),
            'creator_id' => $admin->id,
            'start_at' => '2027-01-06 10:00:00',
            'end_at' => '2027-01-06 11:00:00',
            'note' => 'Admin colour check',
            'is_private' => false,
            'notification' => 'none',
            'is_recurring' => false,
        ]);

        $events = $this->actingAs($admin, 'admin')
            ->getJson(route('admin.diary.events', [
                'start' => '2027-01-04T00:00:00',
                'end' => '2027-01-11T00:00:00',
                'mode' => 'personal',
            ]))
            ->assertOk()
            ->json();

        $match = collect($events)->firstWhere('id', (string) $entry->id);

        $this->assertNotNull($match);
        $this->assertSame('#7C3AED', strtoupper($match['backgroundColor']));
        $this->assertSame('#7C3AED', strtoupper($match['borderColor']));
    }

    public function test_admin_created_event_keeps_admin_color_when_staff_are_assigned(): void
    {
        $admin = $this->makeAdmin('colour.admin.assign@example.com', '#7C3AED');
        $staff = $this->makeStaff('colour.staff.assigned@example.com', '#E11D48');

        $entry = DiaryEntry::query()->create([
            'event_type_id' => $this->eventType->id,
            'creator_type' => $admin->getMorphClass(),
            'creator_id' => $admin->id,
            'start_at' => '2027-01-06 10:00:00',
            'end_at' => '2027-01-06 11:00:00',
            'note' => 'Admin colour with staff',
            'is_private' => false,
            'notification' => 'none',
            'is_recurring' => false,
        ]);
        $entry->assignedStaff()->sync([$staff->id]);

        $events = $this->actingAs($admin, 'admin')
            ->getJson(route('admin.diary.events', [
                'start' => '2027-01-04T00:00:00',
                'end' => '2027-01-11T00:00:00',
                'mode' => 'personal',
            ]))
            ->assertOk()
            ->json();

        $match = collect($events)->firstWhere('id', (string) $entry->id);

        $this->assertNotNull($match);
        $this->assertSame('#7C3AED', strtoupper($match['backgroundColor']));
    }

    public function test_admin_can_set_own_diary_color_on_profile(): void
    {
        $admin = $this->makeAdmin('profile.colour.admin@example.com');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.profile.update'), [
                'name' => $admin->name,
                'email' => $admin->email,
                'phone' => '07000000000',
                'job_title' => 'Manager',
                'bio' => 'Hello',
                'diary_color' => '#0EA5E9',
            ])
            ->assertRedirect();

        $this->assertSame('#0EA5E9', $admin->fresh()->profile->diary_color);
    }

    public function test_admin_can_set_admin_diary_color_when_editing_admin(): void
    {
        $actor = $this->makeAdmin('colour.admin.editor@example.com');
        $admin = $this->makeAdmin('colour.admin.target@example.com', '#2563EB');

        $this->actingAs($actor, 'admin')
            ->put(route('admin.settings.admins.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'is_active' => 1,
                'diary_color' => '#F97316',
            ])
            ->assertRedirect();

        $this->assertSame('#F97316', $admin->fresh()->profile->diary_color);
    }

    public function test_admin_can_set_staff_diary_color_when_editing_staff(): void
    {
        $admin = $this->makeAdmin('colour.admin.edit@example.com');
        $staff = $this->makeStaff('colour.staff.edit@example.com', '#2563EB');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.staff.update', $staff), [
                'name' => $staff->name,
                'email' => $staff->email,
                'is_active' => 1,
                'diary_color' => '#F97316',
            ])
            ->assertRedirect();

        $this->assertSame('#F97316', $staff->fresh()->profile->diary_color);
    }

    public function test_staff_can_update_diary_color_on_profile(): void
    {
        $staff = $this->makeStaff('profile.colour@example.com');

        $this->actingAs($staff, 'staff')
            ->put(route('staff.profile.update'), [
                'name' => $staff->name,
                'email' => $staff->email,
                'phone' => '07000000000',
                'job_title' => 'Support Worker',
                'bio' => 'Hello',
                'diary_color' => '#0EA5E9',
            ])
            ->assertRedirect();

        $this->assertSame('#0EA5E9', $staff->fresh()->profile->diary_color);
    }

    private function makeAdmin(string $email, ?string $diaryColor = null): Admin
    {
        $admin = Admin::query()->create([
            'name' => 'Admin '.$email,
            'email' => $email,
            'password' => 'password',
            'is_active' => true,
        ]);
        $admin->profile()->create([
            'diary_color' => $diaryColor,
        ]);

        return $admin;
    }

    private function makeStaff(string $email, ?string $diaryColor = null): Staff
    {
        $staff = Staff::query()->create([
            'name' => 'Staff '.$email,
            'email' => $email,
            'password' => 'password',
            'is_active' => true,
        ]);
        $staff->profile()->create([
            'diary_color' => $diaryColor,
        ]);

        return $staff;
    }
}
