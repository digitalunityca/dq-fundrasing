<?php

namespace App\Filament\Resources\Customers;

use App\Enums\OrderStatus;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\Customers\RelationManagers\OrdersRelationManager;
use App\Filament\Resources\Customers\Schemas\CustomerInfolist;
use App\Filament\Resources\Customers\Tables\CustomersTable;
use App\Models\Customer;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Storefront buyers, one per email, read-only: their details and their
 * orders. Staff only see the customers and orders of their own stores.
 */
class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('Sales');
    }

    public static function getModelLabel(): string
    {
        return __('customer');
    }

    public static function getPluralModelLabel(): string
    {
        return __('customers');
    }

    public static function infolist(Schema $schema): Schema
    {
        return CustomerInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CustomersTable::configure($table);
    }

    /** With the paid orders the user can see: how many, how much, and the latest. */
    public static function getEloquentQuery(): Builder
    {
        /** @var User $user */
        $user = auth()->user();

        $countedOrders = fn (Builder $orders): Builder => $orders->visibleTo($user)->whereIn('status', OrderStatus::counted());

        return parent::getEloquentQuery()
            ->visibleTo($user)
            ->withCount(['orders as paid_orders_count' => $countedOrders])
            ->withSum(['orders as paid_total_cents' => $countedOrders], 'total_cents')
            ->withMax(['orders as last_ordered_at' => fn (Builder $orders): Builder => $orders->visibleTo($user)], 'created_at');
    }

    public static function getRelations(): array
    {
        return [
            'orders' => OrdersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'view' => ViewCustomer::route('/{record}'),
        ];
    }
}
