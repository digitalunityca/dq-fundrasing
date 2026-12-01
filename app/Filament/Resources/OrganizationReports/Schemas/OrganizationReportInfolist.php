<?php

namespace App\Filament\Resources\OrganizationReports\Schemas;

use App\Models\Campaign;
use App\Support\AdminDates;
use App\Support\Money;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrganizationReportInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make()
                    ->columns(['default' => 2, 'lg' => 5])
                    ->schema([
                        TextEntry::make('counted_orders_count')
                            ->label(__('Orders'))
                            ->numeric()
                            ->size('lg')
                            ->weight('bold'),
                        TextEntry::make('sales')
                            ->label(__('Sales before tax'))
                            ->state(fn (Campaign $record): string => Money::format($record->salesSubtotalCents()))
                            ->size('lg')
                            ->weight('bold'),
                        TextEntry::make('earned')
                            ->label(fn (Campaign $record): string => __('Earned (:percentage %)', ['percentage' => (float) $record->earned_percentage]))
                            ->state(fn (Campaign $record): string => Money::format($record->earnedCents()))
                            ->size('lg')
                            ->weight('bold'),
                        TextEntry::make('paid_out')
                            ->label(__('Paid out'))
                            ->state(fn (Campaign $record): string => Money::format($record->paidOutCents()))
                            ->size('lg')
                            ->weight('bold'),
                        TextEntry::make('balance')
                            ->label(__('Owed'))
                            ->state(fn (Campaign $record): string => Money::format($record->balanceCents()))
                            ->color(fn (Campaign $record): string => $record->balanceCents() > 0 ? 'warning' : 'success')
                            ->size('lg')
                            ->weight('bold'),
                        TextEntry::make('sales_period')
                            ->label(__('Sales'))
                            ->state(fn (Campaign $record): string => $record->sale_starts_on->format(AdminDates::DATE).' → '.$record->sale_ends_on->format(AdminDates::DATE))
                            ->color('gray'),
                        TextEntry::make('store.name')
                            ->label(__('Store'))
                            ->color('gray'),
                        TextEntry::make('no_reference')
                            ->label(__('Without a student code'))
                            ->state(function (Campaign $record): string {
                                $orders = $record->orders()->counted()->whereNull('student_id');

                                return trans_choice(':count order|:count orders', $count = (clone $orders)->count(), ['count' => $count])
                                    .' · '.Money::format((int) $orders->sum('subtotal_cents'));
                            })
                            ->helperText(__('Credited to the organization only.'))
                            ->color('gray')
                            ->columnSpan(['default' => 2, 'lg' => 3]),
                    ]),
            ]);
    }
}
