<?php

namespace App\Rules;

use App\Models\Campaign;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A campaign's address (/campagne/{slug}): 3 to 63 lowercase letters,
 * digits and inner hyphens ("ecole-laurier-2027"), not used by any other
 * campaign, archived ones included, so an old shared link never lands on
 * another organization's campaign.
 */
class CampaignSlug implements ValidationRule
{
    public function __construct(private readonly ?Campaign $ignore = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $slug = (string) $value;

        if (! preg_match('/^[a-z0-9](?:[a-z0-9-]{1,61})[a-z0-9]$/', $slug) || str_contains($slug, '--')) {
            $fail(__('Use 3 to 63 lowercase letters, digits or hyphens, without accents or spaces, e.g. ecole-laurier.'));

            return;
        }

        $taken = Campaign::withTrashed()
            ->where('slug', $slug)
            ->when($this->ignore?->exists, fn ($query) => $query->whereKeyNot($this->ignore->getKey()))
            ->exists();

        if ($taken) {
            $fail(__('Another campaign already uses this address.'));
        }
    }
}
