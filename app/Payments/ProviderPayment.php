<?php

namespace App\Payments;

/** A payment as the provider reports it (for Stripe, a PaymentIntent). */
final readonly class ProviderPayment
{
    /** @param  array<string, mixed>  $raw  the provider's full response, kept on the Payment */
    public function __construct(
        public string $id,
        public ?string $clientSecret,
        public bool $isPaid,
        public array $raw,
    ) {}
}
