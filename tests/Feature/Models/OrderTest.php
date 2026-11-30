<?php

use App\Models\Order;
use Illuminate\Support\Facades\DB;

it('encrypts buyer personal data at rest', function () {
    $order = Order::factory()->create([
        'buyer_first_name' => 'Marie',
        'buyer_email' => 'marie@example.com',
        'buyer_phone' => '514-555-0100',
    ]);

    $raw = DB::table('orders')->find($order->id);

    expect($raw->buyer_first_name)->not->toContain('Marie')
        ->and($raw->buyer_email)->not->toContain('marie@example.com')
        ->and($raw->buyer_phone)->not->toContain('514-555-0100')
        ->and($order->fresh()->buyer_email)->toBe('marie@example.com');
});

it('finds an order by exact email, ignoring case and spaces', function () {
    $order = Order::factory()->create(['buyer_email' => 'Marie@Example.com']);
    Order::factory()->create(['buyer_email' => 'someone@example.com']);

    expect(Order::whereBuyerEmail('  marie@example.COM ')->pluck('id')->all())->toBe([$order->id]);
});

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
