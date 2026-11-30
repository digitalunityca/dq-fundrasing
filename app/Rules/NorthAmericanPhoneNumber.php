<?php

namespace App\Rules;

use App\Support\Text;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A ten-digit North American number, as the admin phone mask types it:
 * (514) 555-0123. Any punctuation or a leading +1 is accepted, since it is
 * stored through Text::phone(); area codes and exchanges never start with 0 or 1.
 */
class NorthAmericanPhoneNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/^\([2-9]\d{2}\) [2-9]\d{2}-\d{4}$/', (string) Text::phone($value)) !== 1) {
            $fail(__('The :attribute must be a 10-digit phone number, e.g. (514) 555-0123.'));
        }
    }
}
