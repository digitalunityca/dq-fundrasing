<?php

namespace App\Filament\Resources\Organizations\Tables;

use App\Models\Store;
use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class OrganizationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('logo')
                    ->label(__('Logo'))
                    ->collection('logo')
                    ->conversion('thumb')
                    ->circular()
                    ->imageSize(32),
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('store.name')
                    ->label(__('Store'))
                    ->sortable(),
                TextColumn::make('contact_name')
                    ->label(__('Contact name'))
                    ->searchable(),
                TextColumn::make('contact_email')
                    ->label(__('Contact email'))
                    ->copyable(),
                TextColumn::make('contact_phone')
                    ->label(__('Contact phone')),
                TextColumn::make('default_earned_percentage')
                    ->label(__('Earned %'))
                    ->suffix(' %')
                    ->sortable(),
            ])
            ->defaultSort('name')
            ->filters([
                SelectFilter::make('store_id')
                    ->label(__('Store'))
                    ->options(function (): array {
                        /** @var User $user */
                        $user = auth()->user();

                        return Store::query()->visibleTo($user)->orderBy('name')->pluck('name', 'id')->all();
                    }),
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
