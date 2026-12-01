<?php

namespace App\Filament\Resources\Payouts\Tables;

use App\Enums\PayoutMethod;
use App\Models\Campaign;
use App\Models\Organization;
use App\Models\Payout;
use App\Models\Store;
use App\Models\User;
use App\Support\Money;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PayoutsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('paid_on')
                    ->label(__('Date'))
                    ->date()
                    ->sortable(),
                TextColumn::make('organization.name')
                    ->label(__('Organization'))
                    ->description(fn (Payout $record): ?string => $record->campaign?->name)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('store.name')
                    ->label(__('Store'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('amount_cents')
                    ->label(__('Amount'))
                    ->formatStateUsing(fn (int $state): string => Money::format($state))
                    ->alignEnd()
                    ->sortable()
                    ->summarize(Sum::make()->label(__('Total'))->formatStateUsing(fn (mixed $state): string => Money::format((int) $state))),
                TextColumn::make('method')
                    ->label(__('Method'))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('reference')
                    ->label(__('Reference'))
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('note')
                    ->label(__('Note'))
                    ->limit(40)
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->defaultSort('paid_on', 'desc')
            ->filters([
                SelectFilter::make('organization_id')
                    ->label(__('Organization'))
                    ->options(fn (): array => Organization::query()->whereHas('campaigns', fn (Builder $campaigns) => $campaigns->withTrashed()->visibleTo(self::user()))->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable(),
                SelectFilter::make('campaign_id')
                    ->label(__('Campaign'))
                    ->options(fn (): array => Campaign::query()->visibleTo(self::user())->with('organization')->orderByDesc('sale_starts_on')->get()
                        ->mapWithKeys(fn (Campaign $campaign): array => [$campaign->id => "{$campaign->organization?->name} · {$campaign->name}"])->all())
                    ->searchable(),
                SelectFilter::make('store_id')
                    ->label(__('Store'))
                    ->options(fn (): array => Store::query()->visibleTo(self::user())->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('method')
                    ->label(__('Method'))
                    ->options(PayoutMethod::class),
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

    private static function user(): User
    {
        /** @var User */
        return auth()->user();
    }
}
