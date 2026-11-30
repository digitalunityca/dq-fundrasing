<?php

namespace App\Filament\Resources\Flavours\Tables;

use App\Models\Flavour;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class FlavoursTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('image')
                    ->label(__('Picture'))
                    ->collection('image')
                    ->conversion('thumb')
                    ->imageSize(40)
                    ->extraImgAttributes(['class' => 'rounded-lg']),
                TextColumn::make('name_fr')
                    ->label(__('Name (FR)'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name_en')
                    ->label(__('Name (EN)'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('categories')
                    ->label(__('Categories'))
                    ->state(fn (Flavour $record): array => $record->categories->map->localized('name')->all())
                    ->placeholder(__('No category'))
                    ->badge(),
            ])
            ->defaultSort('name_fr')
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->authorizeIndividualRecords('delete'),
                    RestoreBulkAction::make()->authorizeIndividualRecords('restore'),
                ]),
            ]);
    }
}
