<?php

namespace App\Filament\Resources\Categories\Tables;

use App\Models\Category;
use App\Support\Money;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class CategoriesTable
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
                    ->searchable(),
                TextColumn::make('name_en')
                    ->label(__('Name (EN)'))
                    ->searchable(),
                TextColumn::make('sizes')
                    ->label(__('Sizes and prices'))
                    ->state(fn (Category $record): array => $record->sizes
                        ->map(fn ($size): string => $size->localized('name').' · '.Money::format($size->price_cents))
                        ->all())
                    ->listWithLineBreaks()
                    ->limitList(3)
                    ->expandableLimitedList(),
                TextColumn::make('designs_count')
                    ->label(__('Designs'))
                    ->numeric(),
                TextColumn::make('flavours_count')
                    ->label(__('Flavours'))
                    ->numeric(),
                IconColumn::make('is_active')
                    ->label(__('Active'))
                    ->boolean(),
            ])
            ->defaultSort('position')
            ->reorderable('position')
            ->filters([
                TernaryFilter::make('is_active')
                    ->label(__('Active'))
                    ->default(true),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->authorizationTooltip(),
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
