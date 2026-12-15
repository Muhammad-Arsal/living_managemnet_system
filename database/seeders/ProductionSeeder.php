<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Safe for live deploys — catalog / settings only, no dummy tenants or properties.
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SiteSettingSeeder::class,
            EmailTemplateSeeder::class,
            TicketCatalogSeeder::class,
            PropertyTypeSeeder::class,
            EventTypeSeeder::class,
        ]);
    }
}
