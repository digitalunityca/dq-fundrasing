<?php

namespace App\Filament\Resources\Designs\Tables;

use App\Models\Category;
use App\Models\Design;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DesignsTable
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
                TextColumn::make('category')
                    ->label(__('Category'))
                    ->state(fn (Design $record): ?string => $record->category?->localized('name'))
                    ->placeholder(__('Archived category'))
                    ->badge(),
                IconColumn::make('is_active')
                    ->label(__('Active'))
                    ->boolean(),
            ])
            ->defaultSort('position')
            ->reorderable('position')
            ->defaultGroup(
                Group::make('category_id')
                    ->label(__('Category'))
                    ->getTitleFromRecordUsing(fn (Design $record): string => (string) $record->category?->localized('name'))
                    ->orderQueryUsing(fn (Builder $query, string $direction): Builder => $query->orderBy(
                        Category::select('position')->whereColumn('categories.id', 'designs.category_id'),
                        $direction,
                    ))
                    ->collapsible(),
            )
            ->filters([
                TernaryFilter::make('is_active')
                    ->label(__('Active'))
                    ->default(true),
                SelectFilter::make('category_id')
                    ->label(__('Category'))
                    ->options(fn (): array => Category::query()->orderBy('position')->pluck('name_'.app()->getLocale(), 'id')->all()),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make()->authorizationTooltip(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->authorizeIndividualRecords('delete'),
                    RestoreBulkAction::make()->authorizeIndividualRecords('restore'),
                ]),
            ]);
    }
}
