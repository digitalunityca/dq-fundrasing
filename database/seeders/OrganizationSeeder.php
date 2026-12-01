<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\Store;
use Illuminate\Database\Seeder;

class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        $organizationsByStore = [
            'DQ Laval' => ['École primaire Les Explorateurs', 'École Saint-Martin', 'Club de soccer FC Laval'],
            'DQ Montréal Plateau' => ['École Laurier', 'École Paul-Bruchési', 'Troupe de théâtre Le Rideau'],
            'DQ Longueuil' => ['École Pierre-D\'Iberville', 'Collège Charles-Lemoyne'],
        ];

        foreach (Store::query()->whereIn('name', array_keys($organizationsByStore))->get() as $store) {
            foreach ($organizationsByStore[$store->name] as $organizationName) {
                Organization::firstOrCreate(
                    ['store_id' => $store->id, 'name' => $organizationName],
                    [
                        'contact_name' => fake()->name(),
                        'contact_email' => fake()->safeEmail(),
                        'contact_phone' => fake()->numerify('514-555-####'),
                        'default_earned_percentage' => 20,
                    ],
                );
            }
        }
    }
}
