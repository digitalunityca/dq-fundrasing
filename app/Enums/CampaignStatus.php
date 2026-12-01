<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Only Draft, Scheduled and Completed are ever stored. Once a campaign is
 * published (Scheduled), Open and Closed follow from today's date and the
 * sale period: see Campaign::currentStatus().
 */
enum CampaignStatus: string implements HasColor, HasLabel
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Open = 'open';           // sales period
    case Closed = 'closed';       // sales ended, pickup period
    case Completed = 'completed'; // organization paid out

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => __('Draft'),
            self::Scheduled => __('Scheduled'),
            self::Open => __('Open'),
            self::Closed => __('Closed'),
            self::Completed => __('Completed'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Scheduled => 'info',
            self::Open => 'success',
            self::Closed => 'warning',
            self::Completed => 'primary',
        };
    }
}
