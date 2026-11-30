<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A phone number as people write it in Quebec: 514-555-0123,
 * (450) 555 0123, +1 514 555 0123, optionally with an extension
 * (poste 12, ext. 12, x12). Ten to fifteen digits before the extension.
 */
class PhoneNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail(__('The :attribute is not a valid phone number.'));

            return;
        }

        $parts = preg_split('/\s*(?:poste|ext\.?|x)\s*(?=\d{1,6}$)/iu', trim($value));
        $number = $parts[0];
        $digits = preg_replace('/\D/', '', $number);

        if (preg_match('/^\+?[\d\s().\-]+$/', $number) !== 1 || strlen($digits) < 10 || strlen($digits) > 15) {
            $fail(__('The :attribute is not a valid phone number.'));
        }
    }
}
