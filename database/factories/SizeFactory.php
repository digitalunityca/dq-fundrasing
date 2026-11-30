<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Size;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Size> */
class SizeFactory extends Factory
{
    public function definition(): array
    {
        $inches = fake()->unique()->numberBetween(4, 40);

        return [
            'category_id' => Category::factory(),
            'name_fr' => "{$inches} po rond",
            'name_en' => "{$inches}\" round",
            'servings_fr' => '8 à 10 personnes',
            'servings_en' => 'Serves 8 to 10',
            'price_cents' => fake()->numberBetween(2000, 8000),
            'position' => 0,
        ];
    }
}
