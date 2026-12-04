<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Order;
use App\Support\AdminDates;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;

/**
 * The order's Details tab: items and totals on the left; on the right what
 * the counter needs first (status, pickup day), then where the order comes
 * from, the buyer, and the dates in a quieter group.
 */
class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Section::make(__('Items'))
                    ->contained(false)
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        ViewEntry::make('items')
                            ->hiddenLabel()
                            ->view('filament.orders.order-items'),
                    ]),
                // The side card, bordered like a form's narrow side section.
                Section::make()->schema([
                    Section::make(__('Order'))
                        ->contained(false)
                        ->columns(2)
                        ->schema([
                            TextEntry::make('pickup_date')
                                ->label(__('Pickup'))
                                ->formatStateUsing(fn (Order $record): string => ucfirst($record->pickup_date->translatedFormat('l')).' '.$record->pickup_date->format(AdminDates::DATE))
                                ->size(TextSize::Large)
                                ->weight('bold')
                                ->columnSpanFull(),
                            TextEntry::make('status')->label(__('Status'))->badge(),
                            TextEntry::make('participant.name')->label(__('Participant'))
                                ->placeholder(__('General')),
                            TextEntry::make('campaign.organization.name')->label(__('Organization'))
                                ->helperText(fn (Order $record): ?string => $record->campaign?->name),
                            TextEntry::make('campaign.store.name')->label(__('Store')),
                        ]),
                    Section::make(__('Buyer'))
                        ->contained(false)
                        ->dense()
                        ->schema([
                            TextEntry::make('customer_name')->hiddenLabel()
                                ->state(fn (Order $record): string => $record->customer->name())
                                ->weight('bold')
                                ->url(fn (Order $record): ?string => auth()->user()->can('view', $record->customer) ? CustomerResource::getUrl('view', ['record' => $record->customer]) : null),
                            TextEntry::make('customer.email')->hiddenLabel()
                                ->icon(Heroicon::OutlinedEnvelope)
                                ->url(fn (Order $record): string => 'mailto:'.$record->customer->email)
                                ->copyable(),
                            TextEntry::make('customer.phone')->hiddenLabel()
                                ->icon(Heroicon::OutlinedPhone)
                                ->url(fn (Order $record): string => 'tel:+1'.preg_replace('/\D/', '', $record->customer->phone)),
                            TextEntry::make('billing_address')->hiddenLabel()
                                ->icon(Heroicon::OutlinedMapPin)
                                ->tooltip(__('Billing address'))
                                ->state(fn (Order $record): array => $record->billingAddressLines())
                                ->listWithLineBreaks()
                                ->visible(fn (Order $record): bool => $record->billingAddressLines() !== []),
                        ]),
                    Section::make(__('History'))
                        ->contained(false)
                        ->columns(2)
                        ->dense()
                        ->schema([
                            self::muted(TextEntry::make('created_at')->label(__('Placed'))->dateTime()),
                            self::muted(TextEntry::make('paid_at')->label(__('Paid'))->dateTime()->placeholder('—')),
                            self::muted(TextEntry::make('picked_up_at')->label(__('Picked up'))->dateTime()->visible(fn (Order $record): bool => $record->picked_up_at !== null)),
                            self::muted(TextEntry::make('refunded_at')->label(__('Refunded'))->dateTime()->visible(fn (Order $record): bool => $record->refunded_at !== null)),
                            self::muted(TextEntry::make('locale')->label(__('Language'))->formatStateUsing(fn (string $state): string => $state === 'en' ? 'English' : 'Français')),
                        ]),
                ]),
            ]);
    }

    private static function muted(TextEntry $entry): TextEntry
    {
        return $entry->size(TextSize::Small)->color('gray');
    }
}
