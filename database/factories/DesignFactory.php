<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Design;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Design> */
class DesignFactory extends Factory
{
    public function definition(): array
    {
        $color = fake()->unique()->colorName();

        return [
            'category_id' => Category::factory(),
            'name_fr' => 'Design '.$color,
            'name_en' => ucfirst($color).' design',
        ];
    }
}
