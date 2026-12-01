<?php

namespace Database\Seeders;

use App\Models\Organization;
use Illuminate\Database\Seeder;

class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'École primaire Les Explorateurs', 'École Saint-Martin', 'Club de soccer FC Laval',
            'École Laurier', 'École Paul-Bruchési', 'Troupe de théâtre Le Rideau',
            'École Pierre-D\'Iberville', 'Collège Charles-Lemoyne',
        ];

        foreach ($names as $name) {
            Organization::firstOrCreate(
                ['name' => $name],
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
