<?php

namespace Database\Factories;

use App\Models\Tax;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Tax> */
class TaxFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name_fr' => 'TVQ',
            'name_en' => 'QST',
            'rate' => '9.975',
            'position' => 2,
        ];
    }

    public function tps(): static
    {
        return $this->state(['name_fr' => 'TPS', 'name_en' => 'GST', 'rate' => '5.000', 'position' => 1]);
    }
}
