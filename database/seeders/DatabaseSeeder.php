<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Catalog / settings (safe). Live deploy uses ProductionSeeder directly.
        $this->call([
            ProductionSeeder::class,
        ]);

        if (app()->environment('production')) {
            $this->command?->warn('Production environment — skipping demo/dummy seeders.');

            return;
        }

        $this->call([
            PortalAccountSeeder::class,
            DemoDataSeeder::class,
            ReferralSeeder::class,
            MaintenanceSeeder::class,
            SupportVisitSeeder::class,
            TenantOnboardingSeeder::class,
        ]);
    }
}
