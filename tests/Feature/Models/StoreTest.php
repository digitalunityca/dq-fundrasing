<?php

use App\Models\PaymentMethod;
use App\Models\Store;
use Illuminate\Support\Facades\DB;

it('keeps payment credentials encrypted and out of serialization', function () {
    $store = Store::factory()->withStripe()->create();

    expect(DB::table('payment_method_store')->value('credentials'))->not->toContain('sk_test_')
        ->and($store->paymentLink(PaymentMethod::sole())->credentials['secret_key'])->toEndWith('1234')
        ->and($store->load('paymentMethods')->toArray()['payment_methods'][0]['pivot'])->not->toHaveKey('credentials');
});

it('accepts online payment only with an enabled method whose keys are all set', function () {
    expect(Store::factory()->withStripe()->create()->acceptsOnlinePayment())->toBeTrue()
        ->and(Store::factory()->withStripe(enabled: false)->create()->acceptsOnlinePayment())->toBeFalse()
        ->and(Store::factory()->create()->acceptsOnlinePayment())->toBeFalse();
});

it('formats its full address, a map link, and falls back to French text', function () {
    $store = Store::factory()->create([
        'name' => 'DQ Saint-Jérôme',
        'address' => '600 boul. des Laurentides',
        'city' => 'Saint-Jérôme',
        'postal_code' => 'j7z4m5',
        'pickup_instructions_fr' => 'Au comptoir',
        'pickup_instructions_en' => null,
    ]);

    expect($store->full_address)->toBe('600 boul. des Laurentides, Saint-Jérôme, QC J7Z 4M5')
        ->and($store->mapSearchUrl())->toBe('https://www.google.com/maps/search/?api=1&query=DQ%20Saint-J%C3%A9r%C3%B4me%2C%20600%20boul.%20des%20Laurentides%2C%20Saint-J%C3%A9r%C3%B4me%2C%20QC%20J7Z%204M5')
        ->and($store->localized('pickup_instructions', 'en'))->toBe('Au comptoir');
});

it('seeds Stripe as the first payment method', function () {
    expect(PaymentMethod::query()->offered()->first())
        ->name->toBe('Stripe')
        ->gateway->value->toBe('stripe');
});
