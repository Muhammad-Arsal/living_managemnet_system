<?php

namespace Tests\Feature\Diary;

use App\Enums\DiaryNotificationPreference;
use App\Mail\TemplateMailable;
use App\Models\Admin;
use App\Models\DiaryEntry;
use App\Models\EventType;
use App\Models\Staff;
use App\Notifications\DiaryAssignmentNotification;
use App\Services\Diary\DiaryReminderService;
use Database\Seeders\EmailTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DiaryReminderTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Staff $creator;

    private Staff $colleague;

    private EventType $eventType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('X-Requested-With', 'XMLHttpRequest');
        $this->seed(EmailTemplateSeeder::class);

        Carbon::setTestNow('2027-01-06 09:00:00');

        $this->admin = $this->makeAdmin('admin@example.com');
        $this->creator = $this->makeStaff('creator@example.com');
        $this->colleague = $this->makeStaff('colleague@example.com');
        $this->eventType = EventType::query()->create([
            'name' => 'Training',
            'slug' => 'training',
            'color' => '#16A34A',
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_creating_an_entry_stores_remind_at_from_preference(): void
    {
        $this->actingAs($this->creator, 'staff')
            ->postJson(route('staff.diary.store'), $this->payload([
                'notification' => DiaryNotificationPreference::Hour1->value,
                'start_at' => '2027-01-06T11:00',
                'end_at' => '2027-01-06T12:00',
            ]))
            ->assertCreated();

        $entry = DiaryEntry::query()->firstOrFail();

        $this->assertSame(DiaryNotificationPreference::Hour1, $entry->notification);
        $this->assertTrue($entry->remind_at->equalTo(Carbon::parse('2027-01-06 10:00:00')));
        $this->assertNull($entry->reminder_sent_at);
    }

    public function test_due_reminders_email_creator_and_assignees_once(): void
    {
        Mail::fake();
        Notification::fake();

        $this->actingAs($this->creator, 'staff')
            ->postJson(route('staff.diary.store'), $this->payload([
                'notification' => DiaryNotificationPreference::Hour1->value,
                'start_at' => '2027-01-06T10:00',
                'end_at' => '2027-01-06T11:00',
                'assigned_admin_ids' => [$this->admin->id],
                'assigned_staff_ids' => [$this->colleague->id],
            ]))
            ->assertCreated();

        Mail::fake();
        Notification::fake();

        $this->assertSame(1, app(DiaryReminderService::class)->sendDue(Carbon::parse('2027-01-06 09:00:00')));

        Mail::assertSent(TemplateMailable::class, 3);
        Mail::assertSent(TemplateMailable::class, fn (TemplateMailable $mail) => $mail->hasTo($this->creator->email)
            && str_contains($mail->subject, 'Reminder'));
        Mail::assertSent(TemplateMailable::class, fn (TemplateMailable $mail) => $mail->hasTo($this->colleague->email));
        Mail::assertSent(TemplateMailable::class, fn (TemplateMailable $mail) => $mail->hasTo($this->admin->email));

        Notification::assertSentTo($this->creator, DiaryAssignmentNotification::class, function (DiaryAssignmentNotification $notification) {
            return $notification->payload['event'] === 'reminder';
        });
        Notification::assertSentTo($this->colleague, DiaryAssignmentNotification::class);
        Notification::assertSentTo($this->admin, DiaryAssignmentNotification::class);

        $entry = DiaryEntry::query()->firstOrFail();
        $this->assertNotNull($entry->reminder_sent_at);

        Mail::fake();
        Notification::fake();

        $this->assertSame(0, app(DiaryReminderService::class)->sendDue(Carbon::parse('2027-01-06 09:05:00')));
        Mail::assertNothingSent();
        Notification::assertNothingSent();
    }

    public function test_artisan_command_sends_due_reminders(): void
    {
        Mail::fake();

        $this->actingAs($this->creator, 'staff')
            ->postJson(route('staff.diary.store'), $this->payload([
                'notification' => DiaryNotificationPreference::Minutes15->value,
                'start_at' => '2027-01-06T09:10',
                'end_at' => '2027-01-06T10:00',
            ]))
            ->assertCreated();

        Mail::fake();

        Artisan::call('diary:send-reminders');

        Mail::assertSent(TemplateMailable::class, 1);
        $this->assertNotNull(DiaryEntry::query()->firstOrFail()->reminder_sent_at);
    }

    public function test_changing_start_time_resets_reminder_sent_at(): void
    {
        Mail::fake();
        Notification::fake();

        $this->actingAs($this->creator, 'staff')
            ->postJson(route('staff.diary.store'), $this->payload([
                'notification' => DiaryNotificationPreference::AtStart->value,
                'start_at' => '2027-01-06T09:00',
                'end_at' => '2027-01-06T10:00',
            ]))
            ->assertCreated();

        app(DiaryReminderService::class)->sendDue(Carbon::parse('2027-01-06 09:00:00'));
        $entry = DiaryEntry::query()->firstOrFail();
        $this->assertNotNull($entry->reminder_sent_at);

        $this->actingAs($this->creator, 'staff')
            ->putJson(route('staff.diary.update', $entry), $this->payload([
                'notification' => DiaryNotificationPreference::AtStart->value,
                'start_at' => '2027-01-06T11:00',
                'end_at' => '2027-01-06T12:00',
            ]))
            ->assertOk();

        $entry->refresh();
        $this->assertNull($entry->reminder_sent_at);
        $this->assertTrue($entry->remind_at->equalTo(Carbon::parse('2027-01-06 11:00:00')));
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
            'name' => 'Admin User',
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
