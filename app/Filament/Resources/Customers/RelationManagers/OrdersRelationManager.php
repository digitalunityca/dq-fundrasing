<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Models\User;
use App\Support\Money;
use BackedEnum;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** The customer's orders in the user's stores, newest first; each row opens the order. */
class OrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'orders';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedShoppingBag;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Orders');
    }

    /** The customer page already checked the user can see this customer. */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        /** @var User $user */
        $user = auth()->user();

        return $table
            ->heading(null)
            ->modelLabel(__('order'))
            ->pluralModelLabel(__('orders'))
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->visibleTo($user)->with(['campaign.organization', 'participant']))
            ->columns([
                TextColumn::make('number')
                    ->label(__('Order'))
                    ->state(fn (Order $record): string => $record->reference())
                    ->fontFamily('mono')
                    ->weight('bold'),
                TextColumn::make('created_at')
                    ->label(__('Date'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('campaign.organization.name')
                    ->label(__('Organization'))
                    ->description(fn (Order $record): ?string => $record->campaign?->name),
                TextColumn::make('participant.name')
                    ->label(__('Participant'))
                    ->placeholder(__('General')),
                TextColumn::make('pickup_date')
                    ->label(__('Pickup'))
                    ->date(),
                TextColumn::make('total_cents')
                    ->label(__('Total'))
                    ->formatStateUsing(fn (int $state): string => Money::format($state))
                    ->alignEnd(),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge(),
            ])
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record]))
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading(__('No orders'));
    }
}
