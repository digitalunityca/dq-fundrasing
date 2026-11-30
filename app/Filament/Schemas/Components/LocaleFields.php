<?php

namespace App\Filament\Schemas\Components;

use App\Enums\Locale;
use Closure;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\View;

/**
 * The FR/EN fields of an admin form, topped by a Français / English
 * switch, so the switch only appears where there is something to
 * translate (e.g. only in the tab holding these fields). Every
 * language's fields are in the page but only the picked one shows; all
 * switches on a page stay in sync. When a save fails on a hidden language, the switch jumps
 * to it (Filament dispatches `expand` up from the first error).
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
        return Group::make([
            View::make('filament.admin.locale.switch'),
            ...array_map(
                fn (Locale $locale): Group => Group::make($fields($locale))->extraAttributes([
                    'data-form-locale' => $locale->value,
                    'x-show' => "\$store.formLocale.current === '{$locale->value}'",
                    'x-on:expand' => "\$store.formLocale.current = '{$locale->value}'",
                    'x-cloak' => $locale !== Locale::French,
                ]),
                Locale::cases(),
            ),
        ])->extraAttributes(['class' => 'dq-locale-fields']);
    }
}
