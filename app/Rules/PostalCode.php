<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A Canadian postal code (J7Z 4M5, j7z4m5). Letters D, F, I, O, Q and U
 * never appear, and W and Z never start one.
 */
class PostalCode implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $pattern = '/^[ABCEGHJ-NPRSTVXY]\d[ABCEGHJ-NPRSTV-Z]\s?\d[ABCEGHJ-NPRSTV-Z]\d$/i';

        if (! is_string($value) || preg_match($pattern, trim($value)) !== 1) {
            $fail(__('The :attribute is not a valid Canadian postal code.'));
        }
    }
}
