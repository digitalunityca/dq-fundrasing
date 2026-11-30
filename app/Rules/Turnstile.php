<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;

/** A Cloudflare Turnstile token, checked with Cloudflare's siteverify API. */
class Turnstile implements ValidationRule
{
    public const string VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function __construct(private ?string $ip = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            $fail(__('Please confirm you are not a robot.'));

            return;
        }

        $response = Http::asForm()->timeout(10)->post(self::VERIFY_URL, array_filter([
            'secret' => config('services.turnstile.secret_key'),
            'response' => $value,
            'remoteip' => $this->ip,
        ]));

        if (! $response->successful() || $response->json('success') !== true) {
            $fail(__('The robot check failed. Please try again.'));
        }
    }
}
