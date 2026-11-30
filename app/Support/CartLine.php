<?php

namespace App\Support;

use App\Models\CampaignDesign;
use App\Models\Flavour;
use App\Models\Size;

/** One cart line, resolved against what the campaign offers, at today's size price. */
final readonly class CartLine
{
    public function __construct(
        public string $key,
        public CampaignDesign $campaignDesign,
        public Size $size,
        public ?Flavour $flavour,
        public int $quantity,
    ) {}

    public function unitPriceCents(): int
    {
        return $this->size->price_cents;
    }

    public function totalCents(): int
    {
        return $this->unitPriceCents() * $this->quantity;
    }

    /** "Blizzard Oreo — 8 po rond, Vanille" */
    public function description(?string $locale = null): string
    {
        $details = collect([$this->size->localized('name', $locale), $this->flavour?->localized('name', $locale)])->filter()->implode(', ');

        return $this->campaignDesign->design->localized('name', $locale).' — '.$details;
    }
}
