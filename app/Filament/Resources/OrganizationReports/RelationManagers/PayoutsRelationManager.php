<?php

namespace App\Filament\Resources\OrganizationReports\RelationManagers;

use App\Actions\Payouts\SavePayout;
use App\Filament\Resources\Payouts\Schemas\PayoutForm;
use App\Models\Campaign;
use App\Models\Payout;
use App\Models\User;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;

/** The payouts to the organization for this campaign, recorded and edited in place. */
class PayoutsRelationManager extends RelationManager
{
    protected static string|BackedEnum|null $icon = Heroicon::OutlinedBanknotes;

    protected static string $relationship = 'payouts';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Payouts');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return (bool) auth()->user()?->can('viewAny', Payout::class);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        /** @var Campaign $campaign */
        $campaign = $this->getOwnerRecord();

        return $schema->columns(2)->components(PayoutForm::fields($campaign));
    }

    public function table(Table $table): Table
    {
        $changed = fn (Component $livewire) => $livewire->dispatch('payouts-changed');

        return $table
            ->heading(null)
            ->modelLabel(__('payout'))
            ->pluralModelLabel(__('payouts'))
            ->columns([
                TextColumn::make('paid_on')
                    ->label(__('Date'))
                    ->date()
                    ->sortable(),
                TextColumn::make('amount_cents')
                    ->label(__('Amount'))
                    ->formatStateUsing(fn (int $state): string => Money::format($state))
                    ->alignEnd()
                    ->summarize(Sum::make()->label(__('Total'))->formatStateUsing(fn (mixed $state): string => Money::format((int) $state))),
                TextColumn::make('method')
                    ->label(__('Method'))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('reference')
                    ->label(__('Reference'))
                    ->placeholder('—'),
                TextColumn::make('note')
                    ->label(__('Note'))
                    ->limit(50)
                    ->placeholder('—'),
            ])
            ->defaultSort('paid_on')
            ->headerActions([
                CreateAction::make()
                    ->label(__('Record a payout'))
                    ->using(fn (array $data): Payout => SavePayout::run(self::user(), $data + ['campaign_id' => $this->getOwnerRecord()->getKey()]))
                    ->after($changed),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateRecordDataUsing(fn (array $data, Payout $record): array => PayoutForm::fillFrom($record) + $data)
                    ->using(fn (Payout $record, array $data): Payout => SavePayout::run(self::user(), $data + ['campaign_id' => $record->campaign_id], $record))
                    ->after($changed),
                DeleteAction::make()
                    ->after($changed),
            ])
            ->emptyStateHeading(__('No payout recorded yet.'))
            ->emptyStateDescription(__('Record here the money paid to the organization, outside the system.'));
    }

    private static function user(): User
    {
        /** @var User */
        return auth()->user();
    }
}
