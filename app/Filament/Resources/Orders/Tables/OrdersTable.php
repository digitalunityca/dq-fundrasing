<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Actions\Orders\ChangeOrderParticipant;
use App\Actions\Orders\MarkOrderRefunded;
use App\Enums\OrderStatus;
use App\Models\Campaign;
use App\Models\Order;
use App\Models\Organization;
use App\Models\Store;
use App\Models\User;
use App\Support\AdminDates;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')
                    ->label(__('Order'))
                    ->state(fn (Order $record): string => $record->reference())
                    ->fontFamily('mono')
                    ->weight('bold')
                    ->searchable(query: fn (Builder $query, string $search): Builder => self::search($query, $search)),
                TextColumn::make('created_at')
                    ->label(__('Date'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('campaign.organization.name')
                    ->label(__('Organization'))
                    ->description(fn (Order $record): ?string => $record->campaign?->name),
                TextColumn::make('campaign.store.name')
                    ->label(__('Store'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('customer')
                    ->label(__('Buyer'))
                    ->state(fn (Order $record): string => $record->customer->name()),
                TextColumn::make('pickup_date')
                    ->label(__('Pickup'))
                    ->date()
                    ->sortable(),
                TextColumn::make('participant.name')
                    ->label(__('Participant'))
                    ->placeholder(__('General')),
                TextColumn::make('total_cents')
                    ->label(__('Total'))
                    ->formatStateUsing(fn (int $state): string => Money::format($state))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge(),
            ])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder(__('Order number or exact email'))
            ->filters([
                self::originFilter(),
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(OrderStatus::class)
                    ->default(OrderStatus::Paid->value),
                self::dateRangeFilter('pickup_date', __('Pickup')),
                self::dateRangeFilter('created_at', __('Order date')),
            ])
            ->filtersFormColumns(1)
            ->recordActions([
                ViewAction::make(),
                self::refundAction(),
            ]);
    }

    /** Takes the order out of sales once the store has refunded the buyer itself. */
    public static function refundAction(): Action
    {
        return Action::make('markRefunded')
            ->label(__('Mark refunded'))
            ->icon(Heroicon::OutlinedReceiptRefund)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(fn (Order $record): string => __('Mark order :number refunded?', ['number' => $record->reference()]))
            ->modalDescription(__('Nothing is refunded through the app: refund the buyer in the store\'s Stripe dashboard first. The order then leaves the organization\'s sales, payouts and the production list. This can\'t be undone.'))
            ->visible(fn (Order $record): bool => $record->isRefundable() && self::user()->can('refund', $record))
            ->action(function (Order $record): void {
                MarkOrderRefunded::run(self::user(), $record);
                Notification::make()->success()->title(__('Order marked refunded'))->send();
            });
    }

    public static function changeParticipantAction(): Action
    {
        return Action::make('changeParticipant')
            ->label(__('Change participant'))
            ->icon(Heroicon::OutlinedUser)
            ->color('gray')
            ->visible(fn (Order $record): bool => self::user()->can('changeParticipant', $record) && $record->campaign->participants()->exists())
            ->fillForm(fn (Order $record): array => ['participant_id' => $record->participant_id])
            ->schema(fn (Order $record): array => [
                Select::make('participant_id')
                    ->label(__('Participant'))
                    ->options(fn (): array => $record->campaign->participants()->pluck('name', 'id')->all())
                    ->placeholder(__('General'))
                    ->searchable()
                    ->helperText(__('Leave empty for the organization in general. Items and amounts don\'t change.')),
            ])
            ->action(function (Order $record, array $data): void {
                ChangeOrderParticipant::run(self::user(), $record, filled($data['participant_id'] ?? null) ? (int) $data['participant_id'] : null);
                Notification::make()->success()->title(__('Participant changed'))->send();
            });
    }

    /**
     * Store, then organization, then campaign: each list only offers what fits the
     * choice above it, within the user's stores. The store is hidden for
     * someone who runs only one.
     */
    private static function originFilter(): Filter
    {
        return Filter::make('origin')
            ->schema([
                Select::make('store_id')
                    ->label(__('Store'))
                    ->options(fn (): array => Store::query()->visibleTo(self::user())->orderBy('name')->pluck('name', 'id')->all())
                    ->visible(fn (): bool => Store::query()->visibleTo(self::user())->count() > 1)
                    ->live()
                    ->afterStateUpdated(function (Set $set): void {
                        $set('organization_id', null);
                        $set('campaign_id', null);
                    }),
                Select::make('organization_id')
                    ->label(__('Organization'))
                    ->options(fn (Get $get): array => Organization::query()
                        ->whereHas('campaigns', fn (Builder $campaigns) => $campaigns->withTrashed()->visibleTo(self::user())
                            ->when($get('store_id'), fn (Builder $query, mixed $storeId) => $query->where('store_id', $storeId)))
                        ->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('campaign_id', null)),
                Select::make('campaign_id')
                    ->label(__('Campaign'))
                    ->options(fn (Get $get): array => Campaign::query()->visibleTo(self::user())
                        ->when($get('store_id'), fn (Builder $query, mixed $storeId) => $query->where('store_id', $storeId))
                        ->when($get('organization_id'), fn (Builder $query, mixed $organizationId) => $query->where('organization_id', $organizationId))
                        ->with('organization')->orderByDesc('sale_starts_on')->get()
                        ->mapWithKeys(fn (Campaign $campaign): array => [$campaign->id => $get('organization_id') ? $campaign->name : "{$campaign->organization?->name} · {$campaign->name}"])->all())
                    ->searchable(),
            ])
            ->columns(1)
            ->columnSpanFull()
            ->query(fn (Builder $query, array $data): Builder => $query
                ->when($data['store_id'] ?? null, fn (Builder $query, mixed $storeId) => $query->whereHas('campaign', fn (Builder $campaign) => $campaign->where('store_id', $storeId)))
                ->when($data['organization_id'] ?? null, fn (Builder $query, mixed $organizationId) => $query->whereHas('campaign', fn (Builder $campaign) => $campaign->where('organization_id', $organizationId)))
                ->when($data['campaign_id'] ?? null, fn (Builder $query, mixed $campaignId) => $query->where('campaign_id', $campaignId)))
            ->indicateUsing(function (array $data): array {
                $indicators = [];

                if (filled($data['store_id'] ?? null)) {
                    $indicators[] = Indicator::make(__('Store').' : '.Store::find($data['store_id'])?->name)->removeField('store_id');
                }

                if (filled($data['organization_id'] ?? null)) {
                    $indicators[] = Indicator::make(__('Organization').' : '.Organization::find($data['organization_id'])?->name)->removeField('organization_id');
                }

                if (filled($data['campaign_id'] ?? null)) {
                    $indicators[] = Indicator::make(__('Campaign').' : '.Campaign::find($data['campaign_id'])?->name)->removeField('campaign_id');
                }

                return $indicators;
            });
    }

    /** From / to dates on one column, both optional. */
    private static function dateRangeFilter(string $column, string $label): Filter
    {
        return Filter::make($column)
            ->schema([
                Fieldset::make($label)
                    ->columns(2)
                    ->schema([
                        DatePicker::make('from')->label(__('From'))->native(false),
                        DatePicker::make('until')->label(__('To'))->native(false),
                    ]),
            ])
            ->query(fn (Builder $query, array $data): Builder => $query
                ->when($data['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate($column, '>=', $date))
                ->when($data['until'] ?? null, fn (Builder $query, string $date) => $query->whereDate($column, '<=', $date)))
            ->indicateUsing(function (array $data) use ($label): array {
                $indicators = [];

                if (filled($data['from'] ?? null)) {
                    $indicators[] = Indicator::make($label.' ≥ '.Carbon::parse($data['from'])->format(AdminDates::DATE))->removeField('from');
                }

                if (filled($data['until'] ?? null)) {
                    $indicators[] = Indicator::make($label.' ≤ '.Carbon::parse($data['until'])->format(AdminDates::DATE))->removeField('until');
                }

                return $indicators;
            });
    }

    /** "DQ-7K3M9P", part of it, or the buyer's exact email (looked up by its hash). */
    private static function search(Builder $query, string $search): Builder
    {
        $search = trim($search);

        return str_contains($search, '@')
            ? $query->whereCustomerEmail($search)
            : $query->where('number', 'like', '%'.mb_strtoupper($search).'%');
    }

    private static function user(): User
    {
        /** @var User */
        return auth()->user();
    }
}
