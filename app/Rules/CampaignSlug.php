<?php

namespace App\Rules;

use App\Models\Campaign;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A campaign subdomain: 3 to 63 lowercase letters, digits and inner
 * hyphens ("ecole-laurier-2027"), not one the platform keeps for itself,
 * and not used by any other campaign, archived ones included, so an old
 * QR card never lands on another organization's shop.
 */
class CampaignSlug implements ValidationRule
{
    /** @var list<string> */
    public const array RESERVED = ['www', 'api', 'app', 'mail', 'email', 'smtp', 'ftp', 'cdn', 'static', 'assets', 'staging', 'dev', 'test', 'demo', 'webhooks', 'stripe', 'support', 'help', 'status'];

    public function __construct(private readonly ?Campaign $ignore = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $slug = (string) $value;

        if (! preg_match('/^[a-z0-9](?:[a-z0-9-]{1,61})[a-z0-9]$/', $slug) || str_contains($slug, '--')) {
            $fail(__('Use 3 to 63 lowercase letters, digits or hyphens, without accents or spaces, e.g. ecole-laurier.'));

            return;
        }

        if (in_array($slug, [...self::RESERVED, config('platform.admin_subdomain')], true)) {
            $fail(__('This subdomain is reserved. Choose another one.'));

            return;
        }

        $taken = Campaign::withTrashed()
            ->where('slug', $slug)
            ->when($this->ignore?->exists, fn ($query) => $query->whereKeyNot($this->ignore->getKey()))
            ->exists();

        if ($taken) {
            $fail(__('Another campaign already uses this subdomain.'));
        }
    }
}
