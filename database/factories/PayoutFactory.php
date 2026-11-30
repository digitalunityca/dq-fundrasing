<?php

namespace Database\Factories;

use App\Enums\PayoutMethod;
use App\Models\Campaign;
use App\Models\Payout;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Payout> */
class PayoutFactory extends Factory
{
    public function definition(): array
    {
        return [
            'campaign_id' => Campaign::factory(),
            'amount_cents' => fake()->numberBetween(5000, 50000),
            'paid_on' => today()->toDateString(),
            'method' => PayoutMethod::Cheque,
            'reference' => (string) fake()->numberBetween(1000, 9999),
        ];
    }
}
