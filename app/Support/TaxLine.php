<?php

namespace App\Support;

use App\Models\Tax;

/** One tax on a sale: the part of the subtotal it applies to and what it adds. */
final readonly class TaxLine
{
    public function __construct(
        public Tax $tax,
        public int $taxableCents,
        public int $amountCents,
    ) {}

    /** "TVQ (9,975 %)" */
    public function label(?string $locale = null): string
    {
        return $this->tax->label($locale);
    }
}
