<?php

namespace Database\Factories;

use App\Models\Flavour;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Flavour> */
class FlavourFactory extends Factory
{
    public function definition(): array
    {
        $word = fake()->unique()->word();

        return [
            'name_fr' => 'Saveur '.$word,
            'name_en' => ucfirst($word).' flavour',
        ];
    }
}
