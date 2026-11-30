<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Canadian provinces and territories, by their postal abbreviation. */
enum Province: string implements HasLabel
{
    case Quebec = 'QC';
    case Ontario = 'ON';
    case NewBrunswick = 'NB';
    case NovaScotia = 'NS';
    case PrinceEdwardIsland = 'PE';
    case NewfoundlandAndLabrador = 'NL';
    case Manitoba = 'MB';
    case Saskatchewan = 'SK';
    case Alberta = 'AB';
    case BritishColumbia = 'BC';
    case Yukon = 'YT';
    case NorthwestTerritories = 'NT';
    case Nunavut = 'NU';

    public function getLabel(): string
    {
        return match ($this) {
            self::Quebec => __('Quebec'),
            self::Ontario => __('Ontario'),
            self::NewBrunswick => __('New Brunswick'),
            self::NovaScotia => __('Nova Scotia'),
            self::PrinceEdwardIsland => __('Prince Edward Island'),
            self::NewfoundlandAndLabrador => __('Newfoundland and Labrador'),
            self::Manitoba => __('Manitoba'),
            self::Saskatchewan => __('Saskatchewan'),
            self::Alberta => __('Alberta'),
            self::BritishColumbia => __('British Columbia'),
            self::Yukon => __('Yukon'),
            self::NorthwestTerritories => __('Northwest Territories'),
            self::Nunavut => __('Nunavut'),
        };
    }
}
