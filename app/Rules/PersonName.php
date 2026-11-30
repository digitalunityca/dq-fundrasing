<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A person's name in any language: letters with accents (Hélène, Gagné,
 * Nguyễn), spaces, apostrophes (O'Neil, D’Amour), hyphens and periods.
 * No digits or other symbols.
 */
class PersonName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match("/^\\pL[\\pL\\pM\\s'’.\\-]*$/u", trim($value)) !== 1) {
            $fail(__('The :attribute may only contain letters, spaces, apostrophes, hyphens and periods.'));
        }
    }
}
