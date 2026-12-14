<?php

namespace App\Filament\Resources\Taxes\Tables;

use App\Models\Tax;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class TaxesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name_fr')
                    ->label(__('Name (FR)')),
                TextColumn::make('name_en')
                    ->label(__('Name (EN)')),
                TextColumn::make('rate')
                    ->label(__('Rate'))
                    ->state(fn (Tax $record): string => $record->rateLabel()),
            ])
            ->defaultSort('position')
            ->paginated(false)
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->modalDescription(__('Categories stop carrying this tax on new orders. Orders already placed keep it.')),
                RestoreAction::make(),
            ]);
    }
}
