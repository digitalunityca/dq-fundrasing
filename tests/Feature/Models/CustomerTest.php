<?php

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

it('encrypts the customer\'s personal data at rest', function () {
    $customer = Customer::factory()->create([
        'first_name' => 'Marie',
        'email' => 'marie@example.com',
        'phone' => '514-555-0100',
    ]);

    $raw = DB::table('customers')->find($customer->id);

    expect($raw->first_name)->not->toContain('Marie')
        ->and($raw->email)->not->toContain('marie@example.com')
        ->and($raw->phone)->not->toContain('514-555-0100')
        ->and($customer->fresh()->email)->toBe('marie@example.com');
});

it('finds a customer and their orders by exact email, ignoring case and spaces', function () {
    $customer = Customer::factory()->create(['email' => 'Marie@Example.com']);
    $order = Order::factory()->for($customer)->create();
    Order::factory()->for(Customer::factory()->state(['email' => 'someone@example.com']))->create();

    expect(Customer::whereEmail('  marie@example.COM ')->pluck('id')->all())->toBe([$customer->id])
        ->and(Order::whereCustomerEmail('  marie@example.COM ')->pluck('id')->all())->toBe([$order->id]);
});
