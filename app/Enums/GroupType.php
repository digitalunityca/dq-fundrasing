<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** The kind of group asking to run a campaign, from the public request form. */
enum GroupType: string implements HasLabel
{
    case School = 'school';
    case SchoolTrip = 'school_trip';
    case SportsTeam = 'sports_team';
    case ArtsGroup = 'arts_group';
    case Community = 'community';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::School => __('School or parents committee'),
            self::SchoolTrip => __('School trip or graduation'),
            self::SportsTeam => __('Sports team or club'),
            self::ArtsGroup => __('Choir, band or troupe'),
            self::Community => __('Community or charitable organization'),
            self::Other => __('Other'),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type): array => [$type->value => $type->getLabel()])->all();
    }
}
