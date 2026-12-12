<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\DiaryEntry;
use App\Models\EventType;
use App\Models\Staff;
use App\Repositories\Contracts\EventTypeRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventTypeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_create_update_and_delete_event_types(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.settings.event-types.index'))
            ->assertOk()
            ->assertSee('Event Types');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.settings.event-types.create'))
            ->assertOk()
            ->assertSee('type="color"', false);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.settings.event-types.store'), [
                'name' => 'Site Visit',
                'color' => '#0d9488',
                'is_active' => 1,
                'sort_order' => 3,
            ])
            ->assertRedirect(route('admin.settings.event-types.index'));

        $eventType = EventType::query()->where('name', 'Site Visit')->firstOrFail();
        $this->assertSame('site-visit', $eventType->slug);
        $this->assertSame('#0D9488', $eventType->color);
        $this->assertTrue($eventType->is_active);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.settings.event-types.edit', $eventType))
            ->assertOk()
            ->assertSee('#0D9488');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.event-types.update', $eventType), [
                'name' => 'Property Visit',
                'color' => '#2563EB',
                'sort_order' => 1,
            ])
            ->assertRedirect(route('admin.settings.event-types.index'));

        $eventType->refresh();
        $this->assertSame('Property Visit', $eventType->name);
        $this->assertSame('site-visit', $eventType->slug);
        $this->assertSame('#2563EB', $eventType->color);
        $this->assertFalse($eventType->is_active);

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.settings.event-types.destroy', $eventType))
            ->assertRedirect(route('admin.settings.event-types.index'));

        $this->assertDatabaseMissing('event_types', ['id' => $eventType->id]);
    }

    public function test_color_must_be_a_six_digit_hex_and_name_unique(): void
    {
        $admin = $this->makeAdmin();
        $this->makeType('Meeting', '#2563EB');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.settings.event-types.store'), [
                'name' => 'Meeting',
                'color' => 'blue',
            ])
            ->assertSessionHasErrors(['name', 'color']);

        $this->assertSame(1, EventType::query()->count());
    }

    public function test_only_active_types_are_offered_but_current_inactive_type_is_kept_on_edit(): void
    {
        $active = $this->makeType('Meeting', '#2563EB');
        $inactive = $this->makeType('Old Type', '#64748B', false);
        $repository = app(EventTypeRepositoryInterface::class);

        $this->assertSame([$active->id], $repository->listActive()->pluck('id')->all());
        $this->assertEqualsCanonicalizing(
            [$active->id, $inactive->id],
            $repository->listForDiaryForm($inactive->id)->pluck('id')->all(),
        );

        $this->actingAs($this->makeAdmin(), 'admin')
            ->get(route('admin.diary.index'))
            ->assertOk()
            ->assertSee('Meeting')
            ->assertDontSee('Old Type');
    }

    public function test_event_type_used_by_diary_entries_cannot_be_deleted(): void
    {
        $admin = $this->makeAdmin();
        $eventType = $this->makeType('Meeting', '#2563EB');

        DiaryEntry::query()->create([
            'event_type_id' => $eventType->id,
            'creator_type' => 'admin',
            'creator_id' => $admin->id,
            'start_at' => now()->addDay(),
            'end_at' => now()->addDay()->addHour(),
        ]);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.settings.event-types.index'))
            ->delete(route('admin.settings.event-types.destroy', $eventType))
            ->assertRedirect(route('admin.settings.event-types.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('event_types', ['id' => $eventType->id]);
    }

    public function test_staff_cannot_manage_event_types(): void
    {
        $staff = Staff::query()->create([
            'name' => 'Staff User',
            'email' => 'staff@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $staff->profile()->create([]);

        $this->actingAs($staff, 'staff')
            ->get(route('admin.settings.event-types.index'))
            ->assertForbidden();

        $this->actingAs($staff, 'staff')
            ->post(route('admin.settings.event-types.store'), ['name' => 'Sneaky', 'color' => '#000000'])
            ->assertForbidden();

        $this->assertDatabaseMissing('event_types', ['name' => 'Sneaky']);
    }

    public function test_settings_sidebar_links_to_event_types(): void
    {
        $this->actingAs($this->makeAdmin(), 'admin')
            ->get(route('admin.settings.property-types.index'))
            ->assertOk()
            ->assertSee(route('admin.settings.event-types.index'), false);
    }

    private function makeType(string $name, string $color, bool $active = true): EventType
    {
        return EventType::query()->create([
            'name' => $name,
            'slug' => str($name)->slug()->toString(),
            'color' => $color,
            'is_active' => $active,
            'sort_order' => 0,
        ]);
    }

    private function makeAdmin(): Admin
    {
        $admin = Admin::query()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $admin->profile()->create([]);

        return $admin;
    }
}
