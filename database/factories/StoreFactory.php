<?php

namespace Database\Factories;

use App\Enums\PaymentGateway;
use App\Enums\Province;
use App\Models\PaymentMethod;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Store> */
class StoreFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'DQ '.fake()->unique()->city(),
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'province' => Province::Quebec,
            'postal_code' => 'J7Z 4M5',
            'contact_email' => fake()->unique()->safeEmail(),
            'phone' => '(514) 555-0123',
            'opening_hours_fr' => "Lundi – vendredi : 11 h – 22 h\nSamedi – dimanche : 11 h – 23 h",
            'opening_hours_en' => "Monday – Friday: 11 a.m. – 10 p.m.\nSaturday – Sunday: 11 a.m. – 11 p.m.",
        ];
    }

    public function withStripe(bool $enabled = true): static
    {
        return $this->afterCreating(function (Store $store) use ($enabled): void {
            $store->paymentMethods()->attach(PaymentMethod::query()->where('gateway', PaymentGateway::Stripe)->value('id'), [
                'is_enabled' => $enabled,
                'credentials' => [
                    'publishable_key' => 'pk_test_'.str_repeat('c', 20).'0000',
                    'secret_key' => 'sk_test_'.str_repeat('a', 20).'1234',
                    'webhook_secret' => 'whsec_'.str_repeat('b', 20).'5678',
                ],
            ]);
        });
    }
}
