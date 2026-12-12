<?php

namespace Tests\Feature\Diary;

use App\Models\Admin;
use App\Models\DiaryEntry;
use App\Models\EventType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DiarySeriesTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private EventType $eventType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('X-Requested-With', 'XMLHttpRequest');
        Mail::fake();

        $this->admin = Admin::query()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $this->admin->profile()->create([]);

        $this->eventType = EventType::query()->create([
            'name' => 'Meeting',
            'slug' => 'meeting',
            'color' => '#2563EB',
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    public function test_recurring_create_materialises_a_series(): void
    {
        $this->createWeeklySeries();

        $entries = $this->entries();

        $this->assertCount(4, $entries);
        $this->assertCount(1, $entries->pluck('series_uuid')->unique());
        $this->assertSame(
            ['2027-01-06 10:00', '2027-01-13 10:00', '2027-01-20 10:00', '2027-01-27 10:00'],
            $entries->map(fn (DiaryEntry $e) => $e->start_at->format('Y-m-d H:i'))->all(),
        );
        $this->assertTrue($entries->every(fn (DiaryEntry $e) => $e->is_recurring && $e->repeat_until->toDateString() === '2027-01-27'));
    }

    public function test_repeat_until_before_start_is_rejected(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.diary.store'), $this->payload([
                'is_recurring' => true,
                'recurrence_frequency' => 'weekly',
                'repeat_until' => '2027-01-05',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['repeat_until']);

        $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.diary.store'), $this->payload([
                'end_at' => '2027-01-06T09:00',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['end_at']);

        $this->assertSame(0, DiaryEntry::query()->count());
    }

    public function test_editing_one_occurrence_only_changes_that_entry(): void
    {
        $this->createWeeklySeries();
        $second = $this->entries()[1];

        $this->actingAs($this->admin, 'admin')
            ->putJson(route('admin.diary.update', $second), $this->payload([
                'start_at' => '2027-01-13T14:00',
                'end_at' => '2027-01-13T15:00',
                'note' => 'Moved',
                'is_recurring' => true,
                'recurrence_frequency' => 'weekly',
                'repeat_until' => '2027-01-27',
                'scope' => 'occurrence',
            ]))
            ->assertOk();

        $entries = $this->entries();
        $second->refresh();

        $this->assertCount(4, $entries);
        $this->assertSame('2027-01-13 14:00', $second->start_at->format('Y-m-d H:i'));
        $this->assertTrue($second->is_exception);
        $this->assertSame(1, $entries->where('note', 'Moved')->count());
        $this->assertCount(1, $entries->pluck('series_uuid')->unique());
    }

    public function test_editing_this_and_future_splits_the_series(): void
    {
        $this->createWeeklySeries();
        $original = $this->entries();
        $third = $original[2];

        $this->actingAs($this->admin, 'admin')
            ->putJson(route('admin.diary.update', $third), $this->payload([
                'start_at' => '2027-01-20T16:00',
                'end_at' => '2027-01-20T16:30',
                'is_recurring' => true,
                'recurrence_frequency' => 'weekly',
                'repeat_until' => '2027-02-10',
                'scope' => 'series',
            ]))
            ->assertOk();

        $entries = $this->entries();

        $this->assertSame(
            ['2027-01-06 10:00', '2027-01-13 10:00', '2027-01-20 16:00', '2027-01-27 16:00', '2027-02-03 16:00', '2027-02-10 16:00'],
            $entries->map(fn (DiaryEntry $e) => $e->start_at->format('Y-m-d H:i'))->all(),
        );

        $earlier = $entries->take(2);
        $later = $entries->slice(2);

        $this->assertTrue($earlier->every(fn (DiaryEntry $e) => $e->repeat_until->toDateString() === '2027-01-19'));
        $this->assertCount(1, $later->pluck('series_uuid')->unique());
        $this->assertNotSame($earlier->first()->series_uuid, $later->first()->series_uuid);
        $this->assertSame($third->id, $later->first()->id);
    }

    public function test_deleting_this_and_future_keeps_earlier_occurrences(): void
    {
        $this->createWeeklySeries();
        $second = $this->entries()[1];

        $this->actingAs($this->admin, 'admin')
            ->deleteJson(route('admin.diary.destroy', $second), ['scope' => 'series'])
            ->assertOk()
            ->assertJsonPath('removed', 3);

        $entries = $this->entries();

        $this->assertCount(1, $entries);
        $this->assertSame('2027-01-12', $entries->first()->repeat_until->toDateString());
    }

    public function test_deleting_one_occurrence_keeps_the_rest(): void
    {
        $this->createWeeklySeries();
        $second = $this->entries()[1];

        $this->actingAs($this->admin, 'admin')
            ->deleteJson(route('admin.diary.destroy', $second), ['scope' => 'occurrence'])
            ->assertOk();

        $this->assertCount(3, $this->entries());
        $this->assertDatabaseMissing('diary_entries', ['id' => $second->id]);
    }

    private function createWeeklySeries(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.diary.store'), $this->payload([
                'is_recurring' => true,
                'recurrence_frequency' => 'weekly',
                'repeat_until' => '2027-01-27',
            ]))
            ->assertCreated();
    }

    /**
     * @return Collection<int, DiaryEntry>
     */
    private function entries(): Collection
    {
        return DiaryEntry::query()->orderBy('start_at')->get()->values();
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
}
