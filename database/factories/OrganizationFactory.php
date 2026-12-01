<?php

namespace Database\Factories;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Organization> */
class OrganizationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'École '.fake()->lastName(),
            'contact_name' => fake()->name(),
            'contact_email' => fake()->safeEmail(),
            'default_earned_percentage' => 20,
        ];
    }
}
