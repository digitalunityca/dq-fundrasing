<?php

namespace App\Filament\Schemas\Components;

use App\Enums\Locale;
use Closure;
use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;

/**
 * The FR/EN fields of an admin form. Every language's fields are in the
 * page, but only the language picked in the page header's Français /
 * English switch shows; each field carries an "FR" or "EN" hint. When a
 * save fails on a hidden language, the switch jumps to it (Filament
 * dispatches `expand` up from the first error).
 *
 * LocaleFields::make(fn (Locale $locale): array => [
 *     TextInput::make("name_{$locale->value}")->required(),
 * ])
 */
class LocaleFields
{
    /** @param  Closure(Locale): array<Component>  $fields */
    public static function make(Closure $fields): Group
    {
        return Group::make(array_map(
            fn (Locale $locale): Group => Group::make(array_map(
                fn (Component $component): Component => $component instanceof Field
                    ? $component->hint(strtoupper($locale->value))
                    : $component,
                $fields($locale),
            ))->extraAttributes([
                'data-form-locale' => $locale->value,
                'x-show' => "\$store.formLocale.current === '{$locale->value}'",
                'x-on:expand' => "\$store.formLocale.current = '{$locale->value}'",
                'x-cloak' => $locale !== Locale::French,
            ]),
            Locale::cases(),
        ))->extraAttributes(['class' => 'dq-locale-fields']);
    }
}
