<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Models\Customer;
use App\Support\Money;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;

/** The customer's contact details, and their paid orders in the user's stores. */
class CustomerInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Section::make(__('Contact'))
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        TextEntry::make('name')->hiddenLabel()
                            ->state(fn (Customer $record): string => $record->name())
                            ->weight('bold')
                            ->size(TextSize::Large),
                        TextEntry::make('email')->hiddenLabel()
                            ->icon(Heroicon::OutlinedEnvelope)
                            ->url(fn (Customer $record): string => 'mailto:'.$record->email)
                            ->copyable(),
                        TextEntry::make('phone')->hiddenLabel()
                            ->icon(Heroicon::OutlinedPhone)
                            ->url(fn (Customer $record): string => 'tel:+1'.preg_replace('/\D/', '', $record->phone)),
                    ]),
                Section::make(__('Sales'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('paid_orders_count')->label(__('Paid orders'))->numeric(),
                        TextEntry::make('paid_total_cents')->label(__('Total'))
                            ->formatStateUsing(fn (?int $state): string => Money::format((int) $state))
                            ->placeholder(Money::format(0)),
                        TextEntry::make('created_at')->label(__('First order'))->date()->size(TextSize::Small)->color('gray'),
                        TextEntry::make('last_ordered_at')->label(__('Last order'))->date()->size(TextSize::Small)->color('gray'),
                    ]),
            ]);
    }
}
