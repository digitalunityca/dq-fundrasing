<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Languages offered in the admin panel and on storefronts. Each label is
 * written in its own language so it reads correctly whatever the UI locale.
 */
enum Locale: string implements HasLabel
{
    case French = 'fr';
    case English = 'en';

    public function getLabel(): string
    {
        return match ($this) {
            self::French => 'Français',
            self::English => 'English',
        };
    }
}
