<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Normalizes what people type so the same name or email is always stored
 * the same way: no stray or doubled spaces, one kind of apostrophe
 * ("D’Iberville" and "D'Iberville" are the same organization), lowercase emails.
 * Accents are kept as typed; the utf8mb4_unicode_ci collation already
 * compares "École" and "ecole" as equal.
 */
class Text
{
    public static function name(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = Str::squish(str_replace(['’', '‘', 'ʼ', '`'], "'", $value));

        return $value === '' ? null : $value;
    }

    public static function email(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = Str::lower(trim($value));

        return $value === '' ? null : $value;
    }

    /** Canadian postal code as "J7Z 4M5", whatever the case or spacing typed. */
    public static function postalCode(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $compact = Str::upper(preg_replace('/\s+/', '', $value));

        if ($compact === '') {
            return null;
        }

        return strlen($compact) === 6 ? substr($compact, 0, 3).' '.substr($compact, 3) : $compact;
    }

    /**
     * A ten-digit North American number as "(514) 555-0123", whatever the
     * punctuation typed or a leading +1. Anything else is only squished, so
     * validation can still reject it.
     */
    public static function phone(?string $value): ?string
    {
        $value = self::name($value);

        if ($value === null) {
            return null;
        }

        if (preg_match('/^(?:\+?1[\s.\-]?)?\(?(\d{3})\)?[\s.\-]?(\d{3})[\s.\-]?(\d{4})$/', $value, $matches) !== 1) {
            return $value;
        }

        return "({$matches[1]}) {$matches[2]}-{$matches[3]}";
    }
}
