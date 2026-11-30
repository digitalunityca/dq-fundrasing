<?php

namespace App\Support;

/**
 * Money is stored in cents. People type dollars, with a comma or a dot
 * as the decimal separator ("39,99" or "39.99"), and see it formatted
 * for their language ("39,99 $" in French, "$39.99" in English).
 */
class Money
{
    /** "39,99" → "39.99"; anything that isn't a plain amount is returned as typed, for validation to reject. */
    public static function normalize(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $value = str_replace([' ', "\u{00A0}", "\u{202F}", '$'], '', trim($value));

        return $value === '' ? null : str_replace(',', '.', $value);
    }

    public static function toCents(mixed $dollars): ?int
    {
        $dollars = self::normalize($dollars);

        if (! is_numeric($dollars)) {
            return null;
        }

        return (int) round(((float) $dollars) * 100);
    }

    /** 3999 → "39,99" in French or "39.99" in English, the value a price input shows. */
    public static function toDollars(?int $cents, ?string $locale = null): ?string
    {
        if ($cents === null) {
            return null;
        }

        return number_format($cents / 100, 2, ($locale ?? app()->getLocale()) === 'fr' ? ',' : '.', '');
    }

    public static function format(?int $cents, ?string $locale = null): ?string
    {
        if ($cents === null) {
            return null;
        }

        $locale ??= app()->getLocale();

        // Formatted by hand: the container's ICU data has no fr_CA currency format.
        return $locale === 'fr'
            ? number_format($cents / 100, 2, ',', "\u{00A0}")."\u{00A0}$"
            : '$'.number_format($cents / 100, 2);
    }
}
