<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Models\Customer;
use App\Support\Money;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Names and emails are encrypted, so the search finds an exact email (by its hash). */
class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->state(fn (Customer $record): string => $record->name())
                    ->description(fn (Customer $record): string => $record->email)
                    ->weight('bold')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereEmail($search)),
                TextColumn::make('phone')
                    ->label(__('Phone')),
                TextColumn::make('paid_orders_count')
                    ->label(__('Paid orders'))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('paid_total_cents')
                    ->label(__('Total'))
                    ->formatStateUsing(fn (?int $state): string => Money::format((int) $state))
                    ->placeholder(Money::format(0))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('last_ordered_at')
                    ->label(__('Last order'))
                    ->date()
                    ->sortable(),
            ])
            ->defaultSort('last_ordered_at', 'desc')
            ->searchPlaceholder(__('Exact email'))
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
