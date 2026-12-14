<?php

namespace Database\Seeders;

use App\Actions\SyncRolesAndPermissions;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Local development data only. Production data comes from deploy operations. */
    public function run(): void
    {
        SyncRolesAndPermissions::run();

        $this->call([
            StoreSeeder::class,
            UserSeeder::class,
            OrganizationSeeder::class,
            CatalogueSeeder::class,
            TaxSeeder::class,
            CampaignSeeder::class,
            OrderSeeder::class,
            LeadSeeder::class,
        ]);
    }
}
