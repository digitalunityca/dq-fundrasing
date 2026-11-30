<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Normalizes what people type so the same name or email is always stored
 * the same way: no stray or doubled spaces, one kind of apostrophe
 * ("D’Iberville" and "D'Iberville" are the same school), lowercase emails.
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
}
