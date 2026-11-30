<?php

namespace App\Rules;

use App\Support\Text;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A ten-digit Canadian number, as the phone mask types it: (514) 555-0123.
 * Any punctuation or a leading +1 is accepted, since it is stored through
 * Text::phone(). The area code must be a Canadian geographic one
 * (config/phone.php) and the exchange never starts with 0 or 1.
 */
class CanadianPhoneNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)
            || preg_match('/^\((\d{3})\) [2-9]\d{2}-\d{4}$/', (string) Text::phone($value), $matches) !== 1
            || ! in_array($matches[1], config('phone.canadian_area_codes'), true)) {
            $fail(__('Enter a valid Canadian phone number.'));
        }
    }
}
