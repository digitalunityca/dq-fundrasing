<?php

namespace App\Filament\Resources\Stores\Tables;

use App\Models\Store;
use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class StoresTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->description(fn (Store $record): string => $record->address)
                    ->searchable(['name', 'address'])
                    ->sortable(),
                TextColumn::make('city')
                    ->label(__('City'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone')
                    ->label(__('Phone')),
                TextColumn::make('contact_email')
                    ->label(__('Email'))
                    ->copyable(),
                TextColumn::make('organizations_count')
                    ->label(__('Organizations'))
                    ->counts('organizations')
                    ->alignEnd()
                    ->sortable(),
                IconColumn::make('online_payment')
                    ->label(__('Online payment'))
                    ->state(fn (Store $record): bool => $record->acceptsOnlinePayment())
                    ->boolean()
                    ->alignCenter(),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('paymentMethods'))
            ->defaultSort('name')
            ->filters([
                TrashedFilter::make()
                    ->visible(fn (): bool => self::actor()->can('deleteAny', Store::class)),
            ])
            ->recordActions([
                ViewAction::make()->hidden(fn (Store $record): bool => self::actor()->can('update', $record)),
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

    private static function actor(): User
    {
        /** @var User */
        return auth()->user();
    }
}
