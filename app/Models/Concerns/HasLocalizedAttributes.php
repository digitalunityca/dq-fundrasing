<?php

namespace App\Models\Concerns;

use App\Enums\Locale;

/**
 * FR/EN text is stored in plain `{attribute}_fr` / `{attribute}_en` columns.
 * French is the required source text, so a blank translation falls back to
 * French (not to app.fallback_locale, which is English for the UI strings).
 */
trait HasLocalizedAttributes
{
    public function localized(string $attribute, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();

        return $this->getAttribute("{$attribute}_{$locale}")
            ?? $this->getAttribute("{$attribute}_".Locale::French->value);
    }
}
