<?php

namespace Database\Factories;

use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Store> */
class StoreFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'DQ '.fake()->city(),
            'address' => fake()->streetAddress(),
            'contact_email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'opening_hours' => 'Lun-Dim 11h-22h',
        ];
    }
}
