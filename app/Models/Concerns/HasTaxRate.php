<?php

namespace App\Models\Concerns;

/**
 * A rate in percent with up to three decimals, kept as a decimal string
 * ("9.975") so the math stays exact: amounts are counted in thousandths
 * of a percent and rounded to the nearest cent.
 */
trait HasTaxRate
{
    /** 9.975 % → 9975. */
    public function rateThousandths(): int
    {
        return (int) round(((float) $this->rate) * 1000);
    }

    /** The tax on an amount, rounded half up to the cent. */
    public function amountOn(int $cents): int
    {
        return intdiv($cents * $this->rateThousandths() + 50_000, 100_000);
    }

    /** "9,975 %" in French, "9.975%" in English; trailing zeros dropped ("5 %"). */
    public function rateLabel(?string $locale = null): string
    {
        $number = rtrim(rtrim(number_format($this->rateThousandths() / 1000, 3, '.', ''), '0'), '.');

        return ($locale ?? app()->getLocale()) === 'fr'
            ? str_replace('.', ',', $number)."\u{00A0}%"
            : $number.'%';
    }

    /** "TVQ (9,975 %)", as on a receipt. */
    public function label(?string $locale = null): string
    {
        return $this->localized('name', $locale).' ('.$this->rateLabel($locale).')';
    }
}
