<?php

namespace App\Rules;

use App\Support\Text;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A ten-digit number, as the phone mask types it: (514) 555-0123. Any
 * punctuation or a leading +1 is accepted, since it is stored through
 * Text::phone().
 */
class PhoneNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/^\(\d{3}\) \d{3}-\d{4}$/', (string) Text::phone($value)) !== 1) {
            $fail(__('Enter a valid 10-digit phone number.'));
        }
    }
}
