<?php

namespace App\Support;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

/** Every date in the admin reads day/month/year: pickers, tables and infolists alike. */
class AdminDates
{
    public const string DATE = 'd/m/Y';

    public const string DATE_TIME = 'd/m/Y H:i';

    public static function configure(): void
    {
        Schema::configureUsing(fn (Schema $schema): Schema => $schema
            ->defaultDateDisplayFormat(self::DATE)
            ->defaultDateTimeDisplayFormat(self::DATE_TIME));

        Table::configureUsing(fn (Table $table): Table => $table
            ->defaultDateDisplayFormat(self::DATE)
            ->defaultDateTimeDisplayFormat(self::DATE_TIME));

        foreach ([DateTimePicker::class, DatePicker::class] as $picker) {
            $picker::configureUsing(fn (DateTimePicker $component): DateTimePicker => $component
                ->defaultDateDisplayFormat(self::DATE)
                ->defaultDateTimeDisplayFormat(self::DATE_TIME));
        }
    }
}
