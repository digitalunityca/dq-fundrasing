<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Models\PaymentEvent;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Every payment attempt of the order (one Stripe PaymentIntent each) and
 * what happened to it: created, checked on the buyer's return, reported by
 * a webhook, marked refunded. Read-only; each row opens what Stripe returned.
 */
class TransactionsRelationManager extends RelationManager
{
    protected static string $relationship = 'paymentEvents';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedCreditCard;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Transactions');
    }

    /** The order page already checked the user can see this order. */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(null)
            ->modelLabel(__('transaction'))
            ->pluralModelLabel(__('transactions'))
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['payment', 'user']))
            ->columns([
                TextColumn::make('occurred_at')
                    ->label(__('Date'))
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),
                TextColumn::make('source')
                    ->label(__('Event'))
                    ->state(fn (PaymentEvent $record): string => $record->label())
                    ->description(fn (PaymentEvent $record): ?string => $record->type ?? $record->user?->name),
                TextColumn::make('provider_status')
                    ->label(__('Stripe status'))
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'succeeded' => 'success',
                        'refunded' => 'danger',
                        'canceled', 'requires_payment_method' => 'warning',
                        default => 'gray',
                    })
                    ->placeholder('—'),
                TextColumn::make('amount_cents')
                    ->label(__('Amount'))
                    ->formatStateUsing(fn (?int $state): string => $state === null ? '—' : Money::format($state))
                    ->alignEnd(),
                TextColumn::make('payment.external_id')
                    ->label(__('Stripe ID'))
                    ->fontFamily('mono')
                    ->limit(20)
                    ->tooltip(fn (PaymentEvent $record): ?string => $record->payment?->external_id)
                    ->copyable()
                    ->url(fn (PaymentEvent $record): ?string => $record->payment?->dashboardUrl(), shouldOpenInNewTab: true)
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->iconPosition('after'),
                TextColumn::make('payment.status')
                    ->label(__('Payment'))
                    ->badge(),
                TextColumn::make('is_live')
                    ->label(__('Mode'))
                    ->state(fn (PaymentEvent $record): string => $record->is_live ? __('Live') : __('Test'))
                    ->badge()
                    ->color(fn (PaymentEvent $record): string => $record->is_live ? 'success' : 'warning')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                Action::make('details')
                    ->label(__('Details'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->modalHeading(fn (PaymentEvent $record): string => $record->label().' · '.$record->occurred_at->format('d/m/Y H:i:s'))
                    ->modalContent(fn (PaymentEvent $record): View => view('filament.orders.payment-event-details', ['event' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('Close'))
                    ->modalWidth(Width::ThreeExtraLarge),
            ])
            ->recordAction('details')
            ->defaultSort('occurred_at')
            ->paginated(false)
            ->emptyStateHeading(__('No transaction yet'))
            ->emptyStateDescription(__('The buyer has not reached the payment step.'));
    }
}
