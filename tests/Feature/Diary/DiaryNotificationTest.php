<?php

namespace Tests\Feature\Diary;

use App\Jobs\SendDiaryAssignmentNotificationsJob;
use App\Mail\TemplateMailable;
use App\Models\Admin;
use App\Models\DiaryEntry;
use App\Models\EventType;
use App\Models\Staff;
use App\Notifications\DiaryAssignmentNotification;
use Database\Seeders\EmailTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class DiaryNotificationTest extends TestCase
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

        $this->admin = $this->makeAdmin('admin@example.com');
        $this->creator = $this->makeStaff('creator@example.com');
        $this->colleague = $this->makeStaff('colleague@example.com');
        $this->eventType = EventType::query()->create([
            'name' => 'Tenant Visit',
            'slug' => 'tenant-visit',
            'color' => '#0D9488',
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    public function test_assigned_admins_and_staff_are_emailed_even_for_private_staff_entries(): void
    {
        Mail::fake();
        Notification::fake();

        $this->actingAs($this->creator, 'staff')
            ->postJson(route('staff.diary.store'), $this->payload([
                'is_private' => true,
                'note' => 'Bring the <b>inventory</b> form',
                'assigned_admin_ids' => [$this->admin->id],
                'assigned_staff_ids' => [$this->colleague->id, $this->creator->id],
            ]))
            ->assertCreated();

        $entry = DiaryEntry::query()->firstOrFail();

        Mail::assertSent(TemplateMailable::class, 2);

        Mail::assertSent(TemplateMailable::class, function (TemplateMailable $mail) use ($entry) {
            return $mail->hasTo($this->admin->email)
                && str_contains($mail->subject, 'Tenant Visit')
                && str_contains($mail->emailContent, $this->creator->name)
                && str_contains($mail->emailContent, route('admin.diary.index'))
                && ! str_contains($mail->emailContent, route('admin.diary.show', $entry))
                && str_contains($mail->emailContent, 'Bring the inventory form');
        });

        Mail::assertSent(TemplateMailable::class, function (TemplateMailable $mail) use ($entry) {
            return $mail->hasTo($this->colleague->email)
                && str_contains($mail->emailContent, route('staff.diary.index'))
                && ! str_contains($mail->emailContent, route('staff.diary.show', $entry));
        });

        Mail::assertNotSent(TemplateMailable::class, fn (TemplateMailable $mail) => $mail->hasTo($this->creator->email));

        Notification::assertSentTo($this->admin, DiaryAssignmentNotification::class, function (DiaryAssignmentNotification $notification) {
            return $notification->payload['url'] === route('admin.diary.index')
                && $notification->payload['title'] === 'Diary event assigned to you';
        });

        Notification::assertSentTo($this->colleague, DiaryAssignmentNotification::class, function (DiaryAssignmentNotification $notification) {
            return $notification->payload['url'] === route('staff.diary.index');
        });

        Notification::assertNotSentTo($this->creator, DiaryAssignmentNotification::class);
    }

    public function test_recurring_entries_send_one_email_per_assignee(): void
    {
        Mail::fake();

        $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.diary.store'), $this->payload([
                'assigned_staff_ids' => [$this->colleague->id],
                'is_recurring' => true,
                'recurrence_frequency' => 'weekly',
                'repeat_until' => '2027-01-27',
            ]))
            ->assertCreated();

        $this->assertSame(4, DiaryEntry::query()->count());
        Mail::assertSent(TemplateMailable::class, 1);
        Mail::assertSent(TemplateMailable::class, fn (TemplateMailable $mail) => $mail->hasTo($this->colleague->email));
    }

    public function test_updating_an_entry_only_emails_newly_assigned_people(): void
    {
        Mail::fake();
        Notification::fake();

        $this->actingAs($this->creator, 'staff')
            ->postJson(route('staff.diary.store'), $this->payload([
                'assigned_staff_ids' => [$this->colleague->id],
            ]))
            ->assertCreated();

        $entry = DiaryEntry::query()->firstOrFail();

        Notification::assertSentTo($this->colleague, DiaryAssignmentNotification::class);
        Notification::assertNotSentTo($this->admin, DiaryAssignmentNotification::class);

        $this->actingAs($this->creator, 'staff')
            ->putJson(route('staff.diary.update', $entry), $this->payload([
                'assigned_staff_ids' => [$this->colleague->id],
                'assigned_admin_ids' => [$this->admin->id],
            ]))
            ->assertOk();

        Mail::assertSent(TemplateMailable::class, 2);
        Mail::assertSent(TemplateMailable::class, fn (TemplateMailable $mail) => $mail->hasTo($this->colleague->email));
        Mail::assertSent(TemplateMailable::class, fn (TemplateMailable $mail) => $mail->hasTo($this->admin->email));

        Notification::assertSentToTimes($this->colleague, DiaryAssignmentNotification::class, 1);
        Notification::assertSentTo($this->admin, DiaryAssignmentNotification::class);
    }

    public function test_job_is_queued_only_when_entry_has_assignees(): void
    {
        Queue::fake();

        $this->actingAs($this->creator, 'staff')
            ->postJson(route('staff.diary.store'), $this->payload())
            ->assertCreated();

        Queue::assertNotPushed(SendDiaryAssignmentNotificationsJob::class);

        $this->actingAs($this->creator, 'staff')
            ->postJson(route('staff.diary.store'), $this->payload([
                'is_private' => true,
                'assigned_staff_ids' => [$this->colleague->id],
            ]))
            ->assertCreated();

        Queue::assertPushed(SendDiaryAssignmentNotificationsJob::class, 1);
    }

    public function test_inactive_people_cannot_be_assigned(): void
    {
        Mail::fake();

        $this->colleague->update(['is_active' => false]);

        $this->actingAs($this->creator, 'staff')
            ->postJson(route('staff.diary.store'), $this->payload([
                'assigned_staff_ids' => [$this->colleague->id],
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['assigned_staff_ids.0']);

        Mail::assertNothingSent();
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
            'notification' => '1_hour',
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
