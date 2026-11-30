<?php

namespace App\Payments;

/** A hosted checkout as the payment provider reports it. */
final readonly class CheckoutSession
{
    /** @param  array<string, mixed>  $raw  the provider's full response, kept on the Payment */
    public function __construct(
        public string $id,
        public ?string $url,
        public bool $isPaid,
        public ?string $paymentReference,
        public array $raw,
    ) {}
}
