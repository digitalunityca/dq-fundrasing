<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

/**
 * The one password rule for every account: profile, user create/edit and
 * password reset all use Password::default(), which AppServiceProvider
 * points here. Production also refuses passwords found in known data
 * leaks (Have I Been Pwned); other environments skip that network call.
 */
class PasswordPolicy
{
    public const MIN_LENGTH = 12;

    public static function rule(): Password
    {
        $rule = Password::min(self::MIN_LENGTH)
            ->max(255)
            ->mixedCase()
            ->numbers()
            ->symbols();

        return app()->isProduction() ? $rule->uncompromised() : $rule;
    }

    /** The rule in words, shown under password fields. */
    public static function description(): string
    {
        return __('At least :min characters, with upper and lower case letters, a number and a symbol.', ['min' => self::MIN_LENGTH]);
    }
}
