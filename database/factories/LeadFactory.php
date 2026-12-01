<?php

namespace Database\Factories;

use App\Enums\GroupType;
use App\Enums\LeadStatus;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Lead> */
class LeadFactory extends Factory
{
    public function definition(): array
    {
        return [
            'organization_name' => 'Club de soccer '.fake()->unique()->lastName(),
            'contact_name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => '(514) 555-'.fake()->numerify('####'),
            'city' => fake()->randomElement(['Laval', 'Montréal', 'Longueuil', 'Saint-Jérôme']),
            'group_type' => fake()->randomElement(GroupType::cases()),
            'expected_participants' => fake()->numberBetween(10, 120),
            'desired_period' => 'Printemps 2027',
            'message' => null,
            'locale' => 'fr',
            'status' => LeadStatus::New,
        ];
    }

    public function status(LeadStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
