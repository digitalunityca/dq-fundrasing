<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'connector' => 'stripe',
            'external_id' => 'pi_'.Str::random(24),
            'status' => PaymentStatus::Pending,
            'amount_cents' => fn (array $attributes): int => Order::find($attributes['order_id'])->total_cents,
            'responses' => [],
        ];
    }

    public function succeeded(): static
    {
        return $this->state(['status' => PaymentStatus::Succeeded]);
    }
}
