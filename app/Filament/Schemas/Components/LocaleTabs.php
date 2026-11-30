<?php

namespace App\Filament\Schemas\Components;

use App\Enums\Locale;
use Closure;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

/**
 * The FR/EN toggle of admin forms: one tab per language, French first,
 * each holding the `{attribute}_{locale}` fields of that language.
 *
 * LocaleTabs::make(fn (Locale $locale): array => [
 *     Textarea::make("description_{$locale->value}"),
 * ])
 */
class LocaleTabs
{
    /** @param  Closure(Locale): array<Component>  $fields */
    public static function make(Closure $fields, string $key = 'locale_tabs'): Tabs
    {
        return Tabs::make(__('Language'))
            ->key($key)
            ->contained(false)
            ->tabs(array_map(
                fn (Locale $locale): Tab => Tab::make($locale->getLabel())
                    ->key("{$key}_{$locale->value}")
                    ->schema($fields($locale)),
                Locale::cases(),
            ));
    }
}
