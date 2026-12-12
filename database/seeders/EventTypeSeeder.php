<?php

namespace Database\Seeders;

use App\Models\EventType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class EventTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['name' => 'Meeting', 'color' => '#2563EB'],
            ['name' => 'Tenant Visit', 'color' => '#0D9488'],
            ['name' => 'Property Inspection', 'color' => '#D97706'],
            ['name' => 'Appointment', 'color' => '#0891B2'],
            ['name' => 'Training', 'color' => '#16A34A'],
            ['name' => 'Reminder', 'color' => '#DC2626'],
            ['name' => 'Personal', 'color' => '#64748B'],
        ];

        foreach ($types as $index => $type) {
            EventType::query()->updateOrCreate(
                ['slug' => Str::slug($type['name'])],
                [
                    'name' => $type['name'],
                    'color' => $type['color'],
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ]
            );
        }
    }
}
