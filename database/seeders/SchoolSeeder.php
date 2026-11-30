<?php

namespace Database\Seeders;

use App\Models\School;
use App\Models\Store;
use Illuminate\Database\Seeder;

class SchoolSeeder extends Seeder
{
    public function run(): void
    {
        $schoolsByStore = [
            'DQ Laval' => ['École primaire Les Explorateurs', 'École Saint-Martin'],
            'DQ Montréal Plateau' => ['École Laurier', 'École Paul-Bruchési'],
            'DQ Longueuil' => ['École Pierre-D\'Iberville', 'Collège Charles-Lemoyne'],
        ];

        foreach (Store::query()->whereIn('name', array_keys($schoolsByStore))->get() as $store) {
            foreach ($schoolsByStore[$store->name] as $schoolName) {
                School::firstOrCreate(
                    ['store_id' => $store->id, 'name' => $schoolName],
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
