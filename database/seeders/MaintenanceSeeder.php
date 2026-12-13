<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\MaintenanceJob;
use App\Models\Property;
use App\Services\Maintenance\MaintenanceJobService;
use Illuminate\Database\Seeder;

class MaintenanceSeeder extends Seeder
{
    public function run(): void
    {
        if (MaintenanceJob::query()->exists()) {
            return;
        }

        $property = Property::query()->orderBy('id')->first();

        if ($property === null) {
            return;
        }

        $jobs = app(MaintenanceJobService::class);
        $admin = Admin::query()->where('email', 'admin@example.com')->first();

        $jobs->store($property, [
            'description' => 'Boiler is not firing. The tenant has no heating or hot water.',
            'type' => 'reported_issue',
            'priority' => 'high',
            'contractor' => 'Northside Heating',
            'estimated_cost' => 180,
            'office_notes' => 'Ask the contractor to call the tenant before arriving.',
            'access_details' => 'Key safe by the front door. Code is with the office.',
        ], [], null, $admin);

        $jobs->store($property, [
            'description' => 'Communal hallway light is out on the first floor.',
            'type' => 'routine',
            'priority' => 'medium',
            'contractor' => 'Brightwork Electrical',
        ], [], null, $admin);

        $jobs->store($property, [
            'description' => 'Annual gas safety inspection.',
            'type' => 'inspection',
            'priority' => 'low',
            'contractor' => 'Northside Heating',
            'job_on' => now()->subDays(12)->toDateString(),
            'completed' => true,
            'completed_at' => now()->subDays(12)->toDateTimeString(),
        ], [], null, $admin);
    }
}
