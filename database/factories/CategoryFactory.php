<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Size;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Category> */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        $word = fake()->unique()->word();

        return [
            'name_fr' => 'Gâteaux '.$word,
            'name_en' => ucfirst($word).' Cakes',
            'position' => 0,
        ];
    }

    /** With an 8" and a 10" round size. */
    public function withSizes(): static
    {
        return $this->afterCreating(function (Category $category): void {
            Size::factory()->for($category)->create(['name_fr' => '8 po rond', 'name_en' => '8" round', 'price_cents' => 3999, 'position' => 0]);
            Size::factory()->for($category)->create(['name_fr' => '10 po rond', 'name_en' => '10" round', 'price_cents' => 4999, 'position' => 1]);
        });
    }
}
