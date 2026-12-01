<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Where a campaign request stands. Converted is only set by turning the lead into an organization. */
enum LeadStatus: string implements HasColor, HasLabel
{
    case New = 'new';
    case Contacted = 'contacted';
    case Qualified = 'qualified';
    case Converted = 'converted';
    case Lost = 'lost';

    /** @return array<string, string> The statuses staff can pick by hand. */
    public static function selectable(): array
    {
        $options = [];

        foreach (self::cases() as $status) {
            if ($status !== self::Converted) {
                $options[$status->value] = $status->getLabel();
            }
        }

        return $options;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::New => __('New'),
            self::Contacted => __('Contacted'),
            self::Qualified => __('Qualified'),
            self::Converted => __('Converted'),
            self::Lost => __('Lost'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'info',
            self::Contacted => 'warning',
            self::Qualified => 'primary',
            self::Converted => 'success',
            self::Lost => 'gray',
        };
    }
}
