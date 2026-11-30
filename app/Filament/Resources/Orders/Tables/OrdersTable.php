<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Actions\Orders\MarkOrderRefunded;
use App\Enums\OrderStatus;
use App\Models\Campaign;
use App\Models\Order;
use App\Models\User;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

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
                TextColumn::make('campaign.school.name')
                    ->label(__('School'))
                    ->description(fn (Order $record): ?string => $record->campaign?->name),
                TextColumn::make('buyer')
                    ->label(__('Buyer'))
                    ->state(fn (Order $record): string => $record->buyerName()),
                TextColumn::make('pickup_date')
                    ->label(__('Pickup'))
                    ->date()
                    ->sortable(),
                TextColumn::make('student.code')
                    ->label(__('Student code'))
                    ->fontFamily('mono')
                    ->placeholder(fn (Order $record): string => $record->typed_student_code ? $record->typed_student_code.' ?' : '—'),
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
                SelectFilter::make('campaign_id')
                    ->label(__('Campaign'))
                    ->options(fn (): array => Campaign::query()->visibleTo(self::user())->with('school')->orderByDesc('sale_starts_on')->get()
                        ->mapWithKeys(fn (Campaign $campaign): array => [$campaign->id => "{$campaign->school?->name} · {$campaign->name}"])->all())
                    ->searchable(),
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(OrderStatus::class)
                    ->default(OrderStatus::Paid->value),
            ])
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
            ->modalDescription(__('Nothing is refunded through the app: refund the buyer in the store\'s Stripe dashboard first. The order then leaves the school\'s sales, payouts and the production list. This can\'t be undone.'))
            ->visible(fn (Order $record): bool => $record->isRefundable() && self::user()->can('refund', $record))
            ->action(function (Order $record): void {
                MarkOrderRefunded::run(self::user(), $record);
                Notification::make()->success()->title(__('Order marked refunded'))->send();
            });
    }

    /** "DQ-7K3M9P", part of it, or the buyer's exact email (looked up by its hash). */
    private static function search(Builder $query, string $search): Builder
    {
        $search = trim($search);

        return str_contains($search, '@')
            ? $query->whereBuyerEmail($search)
            : $query->where('number', 'like', '%'.mb_strtoupper($search).'%');
    }

    private static function user(): User
    {
        /** @var User */
        return auth()->user();
    }
}
