<?php

namespace Database\Factories;

use App\Enums\PaymentGateway;
use App\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PaymentMethod> */
class PaymentMethodFactory extends Factory
{
    public function definition(): array
    {
        return [
            'gateway' => PaymentGateway::Stripe,
            'name' => 'Stripe',
            'position' => 1,
            'is_active' => true,
        ];
    }
}
