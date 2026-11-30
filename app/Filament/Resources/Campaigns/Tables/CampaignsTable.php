<?php

namespace App\Filament\Resources\Campaigns\Tables;

use App\Enums\CampaignStatus;
use App\Filament\Resources\Campaigns\Actions\DuplicateCampaignAction;
use App\Models\Campaign;
use App\Models\Store;
use App\Models\User;
use Carbon\CarbonInterface;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CampaignsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('Campaign'))
                    ->description(fn (Campaign $record): ?string => $record->school?->name)
                    ->searchable(['name', 'slug'])
                    ->sortable(),
                TextColumn::make('store.name')
                    ->label(__('Store'))
                    ->sortable(),
                TextColumn::make('slug')
                    ->label(__('Address'))
                    ->formatStateUsing(fn (Campaign $record): string => $record->host())
                    ->url(fn (Campaign $record): string => $record->url(), shouldOpenInNewTab: true)
                    ->color('gray'),
                TextColumn::make('sale_starts_on')
                    ->label(__('Sales'))
                    ->formatStateUsing(fn (Campaign $record): string => self::period($record->sale_starts_on, $record->sale_ends_on))
                    ->sortable(),
                TextColumn::make('pickup_starts_on')
                    ->label(__('Pickup'))
                    ->formatStateUsing(fn (Campaign $record): string => self::period($record->pickup_starts_on, $record->pickup_ends_on))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->state(fn (Campaign $record): CampaignStatus => $record->currentStatus())
                    ->badge(),
                TextColumn::make('students_count')
                    ->label(__('Codes'))
                    ->numeric()
                    ->sortable(),
            ])
            ->defaultSort('sale_starts_on', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(CampaignStatus::class)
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
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    DuplicateCampaignAction::make(),
                    DeleteAction::make()->authorizationTooltip(),
                    RestoreAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->authorizeIndividualRecords('delete'),
                    RestoreBulkAction::make()->authorizeIndividualRecords('restore'),
                ]),
            ]);
    }

    /** "3 févr. → 14 févr. 2027" */
    private static function period(?CarbonInterface $start, ?CarbonInterface $end): string
    {
        if ($start === null || $end === null) {
            return '';
        }

        $startFormat = $start->year === $end->year ? 'j M' : 'j M Y';

        return $start->translatedFormat($startFormat).' → '.$end->translatedFormat('j M Y');
    }
}
