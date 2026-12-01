<?php

namespace App\Filament\Resources\OrganizationReports\RelationManagers;

use App\Support\Money;
use BackedEnum;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Sales per participant: what the organization uses to thank or reward each person. */
class ParticipantSalesRelationManager extends RelationManager
{
    protected static string|BackedEnum|null $icon = Heroicon::OutlinedTableCells;

    protected static string $relationship = 'participants';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Sales per participant');
    }

    /** The report page already checked "View reports" for this campaign's store. */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(null)
            ->modelLabel(__('participant'))
            ->pluralModelLabel(__('participants'))
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->withCount(['orders as counted_orders_count' => fn (Builder $query) => $query->counted()])
                ->withSum(['orders as sales_cents' => fn (Builder $query) => $query->counted()], 'subtotal_cents'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('Participant'))
                    ->weight('semibold')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('counted_orders_count')
                    ->label(__('Orders'))
                    ->numeric()
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('sales_cents')
                    ->label(__('Sales before tax'))
                    ->formatStateUsing(fn (mixed $state): string => Money::format((int) $state))
                    ->default(0)
                    ->alignEnd()
                    ->sortable(),
            ])
            ->defaultSort('sales_cents', 'desc')
            ->paginated([25, 50, 100, 'all'])
            ->emptyStateHeading(__('No participants'))
            ->emptyStateDescription(__('All orders go to the organization in general.'));
    }
}
