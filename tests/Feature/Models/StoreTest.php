<?php

use App\Models\Store;
use Illuminate\Support\Facades\DB;

it('encrypts payment credentials and hides them from serialization', function () {
    $store = Store::factory()->create(['payment_credentials' => ['secret_key' => 'sk_test_123']]);

    expect(DB::table('stores')->value('payment_credentials'))->not->toContain('sk_test_123')
        ->and($store->fresh()->payment_credentials)->toBe(['secret_key' => 'sk_test_123'])
        ->and($store->toArray())->not->toHaveKey('payment_credentials');
});
