<?php

use App\Models\Order;

it('soft deletes', function () {
    $order = Order::factory()->create();
    $order->delete();

    expect(Order::count())->toBe(0)
        ->and(Order::withTrashed()->count())->toBe(1);
});

it('counts only paid and picked-up orders towards sales', function () {
    $paid = Order::factory()->paid()->create();
    $pickedUp = Order::factory()->pickedUp()->create();
    Order::factory()->create();
    Order::factory()->refunded()->create();
    Order::factory()->cancelled()->create();

    expect(Order::counted()->pluck('id')->sort()->values()->all())->toBe([$paid->id, $pickedUp->id]);
});
