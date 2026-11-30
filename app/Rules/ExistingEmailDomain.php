<?php

namespace App\Rules;

use App\Support\EmailDomainResolver;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/**
 * The part after the @ must be a real domain that can receive mail, so a
 * typo like "gmial.con" is caught before anything is sent there. Malformed
 * addresses are left to the "email" rule.
 */
class ExistingEmailDomain implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! str_contains($value, '@')) {
            return;
        }

        $domain = Str::lower(trim(Str::afterLast($value, '@')));

        if ($domain === '' || ! app(EmailDomainResolver::class)->exists($domain)) {
            $fail(__('The domain of this email does not exist.'));
        }
    }
}
