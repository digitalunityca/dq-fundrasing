<?php

namespace Database\Factories;

use App\Models\Design;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Size;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OrderItem> */
class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'design_id' => Design::factory(),
            'size_id' => fn (array $attributes) => Size::factory()->state(['category_id' => Design::find($attributes['design_id'])->category_id]),
            'quantity' => 1,
            'unit_price_cents' => fn (array $attributes): int => Size::find($attributes['size_id'])->price_cents,
        ];
    }
}
