<?php

namespace App\Filament\Resources\OrganizationReports\Tables;

use App\Enums\CampaignStatus;
use App\Filament\Resources\OrganizationReports\OrganizationReportResource;
use App\Models\Campaign;
use App\Models\Store;
use App\Models\User;
use App\Support\Money;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrganizationReportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('Campaign'))
                    ->description(fn (Campaign $record): ?string => $record->organization?->name)
                    ->searchable(['name'])
                    ->sortable(),
                TextColumn::make('store.name')
                    ->label(__('Store'))
                    ->toggleable(),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->state(fn (Campaign $record): CampaignStatus => $record->currentStatus())
                    ->badge(),
                TextColumn::make('counted_orders_count')
                    ->label(__('Orders'))
                    ->numeric()
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('sales_subtotal_cents')
                    ->label(__('Sales before tax'))
                    ->state(fn (Campaign $record): string => Money::format($record->salesSubtotalCents()))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('earned_percentage')
                    ->label(__('Organization %'))
                    ->suffix(' %')
                    ->alignEnd()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('earned')
                    ->label(__('Earned'))
                    ->state(fn (Campaign $record): string => Money::format($record->earnedCents()))
                    ->alignEnd(),
                TextColumn::make('paid_out_cents')
                    ->label(__('Paid out'))
                    ->state(fn (Campaign $record): string => Money::format($record->paidOutCents()))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('balance')
                    ->label(__('Owed'))
                    ->state(fn (Campaign $record): string => Money::format($record->balanceCents()))
                    ->color(fn (Campaign $record): string => $record->balanceCents() > 0 ? 'warning' : 'gray')
                    ->weight('semibold')
                    ->alignEnd(),
            ])
            ->defaultSort('sale_starts_on', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(collect(CampaignStatus::cases())->reject(fn (CampaignStatus $status): bool => $status === CampaignStatus::Draft)
                        ->mapWithKeys(fn (CampaignStatus $status): array => [$status->value => $status->getLabel()])->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'])
                        ? $query->whereCurrentStatus(CampaignStatus::from($data['value']))
                        : $query),
                SelectFilter::make('store_id')
                    ->label(__('Store'))
                    ->options(function (): array {
                        /** @var User $user */
                        $user = auth()->user();

                        return Store::query()->visibleTo($user)->orderBy('name')->pluck('name', 'id')->all();
                    }),
            ])
            ->recordActions([
                ViewAction::make()->label(__('Report')),
            ])
            ->recordUrl(fn (Campaign $record): string => OrganizationReportResource::getUrl('view', ['record' => $record]));
    }
}
