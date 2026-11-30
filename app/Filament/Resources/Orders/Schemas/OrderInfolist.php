<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use App\Models\OrderItem;
use App\Support\Money;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Section::make(__('Items'))
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        RepeatableEntry::make('items')
                            ->hiddenLabel()
                            ->table([
                                RepeatableEntry\TableColumn::make(__('Item')),
                                RepeatableEntry\TableColumn::make(__('Qty'))->alignment('center'),
                                RepeatableEntry\TableColumn::make(__('Unit price'))->alignment('end'),
                                RepeatableEntry\TableColumn::make(__('Total'))->alignment('end'),
                            ])
                            ->schema([
                                TextEntry::make('description')->state(fn (OrderItem $record): string => $record->description()),
                                TextEntry::make('quantity'),
                                TextEntry::make('unit_price_cents')->formatStateUsing(fn (int $state): string => Money::format($state)),
                                TextEntry::make('line_total')->state(fn (OrderItem $record): string => Money::format($record->lineTotalCents())),
                            ]),
                        TextEntry::make('total_cents')
                            ->label(__('Total'))
                            ->formatStateUsing(fn (int $state): string => Money::format($state))
                            ->weight('bold')
                            ->size('lg'),
                    ]),
                Grid::make(1)->schema([
                    Section::make()->schema([
                        TextEntry::make('status')->label(__('Status'))->badge(),
                        TextEntry::make('pickup_date')->label(__('Pickup'))->date(),
                        TextEntry::make('campaign.school.name')->label(__('School'))
                            ->helperText(fn (Order $record): ?string => $record->campaign?->name),
                        TextEntry::make('student.code')->label(__('Student code'))->fontFamily('mono')
                            ->placeholder(fn (Order $record): string => $record->typed_student_code
                                ? __(':code (not recognized)', ['code' => $record->typed_student_code])
                                : __('No reference')),
                        TextEntry::make('paid_at')->label(__('Paid'))->dateTime()->placeholder('—'),
                        TextEntry::make('refunded_at')->label(__('Refunded'))->dateTime()->visible(fn (Order $record): bool => $record->refunded_at !== null),
                    ]),
                    Section::make(__('Buyer'))->schema([
                        TextEntry::make('buyer')->hiddenLabel()->state(fn (Order $record): string => $record->buyerName())->weight('bold'),
                        TextEntry::make('buyer_email')->hiddenLabel()->copyable(),
                        TextEntry::make('buyer_phone')->hiddenLabel(),
                    ]),
                ]),
            ]);
    }
}
