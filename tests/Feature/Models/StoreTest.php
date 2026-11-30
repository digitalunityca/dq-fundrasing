<?php

use App\Models\Store;
use Illuminate\Support\Facades\DB;

it('encrypts payment credentials and hides them from serialization', function () {
    $store = Store::factory()->create(['payment_credentials' => ['secret_key' => 'sk_test_123']]);

    expect(DB::table('stores')->value('payment_credentials'))->not->toContain('sk_test_123')
        ->and($store->fresh()->payment_credentials)->toBe(['secret_key' => 'sk_test_123'])
        ->and($store->toArray())->not->toHaveKey('payment_credentials');
});

it('formats its full address and falls back to French text', function () {
    $store = Store::factory()->create([
        'address' => '600 boul. des Laurentides',
        'city' => 'Saint-Jérôme',
        'postal_code' => 'j7z4m5',
        'pickup_instructions_fr' => 'Au comptoir',
        'pickup_instructions_en' => null,
    ]);

    expect($store->full_address)->toBe('600 boul. des Laurentides, Saint-Jérôme, QC J7Z 4M5')
        ->and($store->localized('pickup_instructions', 'en'))->toBe('Au comptoir');
});
