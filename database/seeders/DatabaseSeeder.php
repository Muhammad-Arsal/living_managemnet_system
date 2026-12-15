<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SiteSettingSeeder::class,
            EmailTemplateSeeder::class,
            TicketCatalogSeeder::class,
            PropertyTypeSeeder::class,
            EventTypeSeeder::class,
            PortalAccountSeeder::class,
            DemoDataSeeder::class,
            ReferralSeeder::class,
            MaintenanceSeeder::class,
            SupportVisitSeeder::class,
        ]);
    }
}
