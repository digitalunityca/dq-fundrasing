<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Campaign;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        $subtotal = fake()->numberBetween(2000, 9000);

        return [
            'campaign_id' => Campaign::factory(),
            'buyer_first_name' => fake()->firstName(),
            'buyer_last_name' => fake()->lastName(),
            'buyer_email' => fake()->safeEmail(),
            'buyer_phone' => fake()->phoneNumber(),
            'pickup_date' => now()->addWeeks(3)->toDateString(),
            'subtotal_cents' => $subtotal,
            'tax_cents' => 0,
            'total_cents' => $subtotal,
            'locale' => 'fr',
            'status' => OrderStatus::PendingPayment,
        ];
    }
}
