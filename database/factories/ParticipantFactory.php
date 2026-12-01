<?php

namespace Database\Factories;

use App\Models\Campaign;
use App\Models\Participant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Participant> */
class ParticipantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'campaign_id' => Campaign::factory(),
            'name' => fake()->firstName().' '.fake()->lastName(),
        ];
    }
}
