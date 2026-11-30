<?php

namespace App\Models\Concerns;

/**
 * FR/EN text is stored in plain `{attribute}_fr` / `{attribute}_en` columns.
 */
trait HasLocalizedAttributes
{
    public function localized(string $attribute, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();

        return $this->getAttribute("{$attribute}_{$locale}")
            ?? $this->getAttribute("{$attribute}_".config('app.fallback_locale'));
    }
}
