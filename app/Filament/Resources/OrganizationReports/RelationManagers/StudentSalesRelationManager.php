<?php

namespace App\Filament\Resources\OrganizationReports\RelationManagers;

use App\Models\Campaign;
use App\Models\Student;
use App\Support\Money;
use BackedEnum;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Sales per student code: what the organization uses to thank or reward each student. */
class StudentSalesRelationManager extends RelationManager
{
    protected static string|BackedEnum|null $icon = Heroicon::OutlinedTableCells;

    protected static string $relationship = 'students';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Sales per student code');
    }

    /** The report page already checked "View reports" for this campaign's store. */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        /** @var Campaign $campaign */
        $campaign = $this->getOwnerRecord();

        return $table
            ->heading(null)
            ->modelLabel(__('code'))
            ->pluralModelLabel(__('codes'))
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->withCount(['orders as counted_orders_count' => fn (Builder $query) => $query->counted()])
                ->withSum(['orders as sales_cents' => fn (Builder $query) => $query->counted()], 'subtotal_cents'))
            ->columns([
                TextColumn::make('code')
                    ->label(__('Student code'))
                    ->fontFamily('mono')
                    ->weight('semibold')
                    ->searchable(),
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
                TextColumn::make('earned')
                    ->label(__('Earned'))
                    ->state(fn (Student $record): string => Money::format(Campaign::shareOf((int) $record->sales_cents, $campaign->earned_percentage)))
                    ->alignEnd(),
            ])
            ->defaultSort('sales_cents', 'desc')
            ->paginated([25, 50, 100, 'all'])
            ->emptyStateHeading(__('No student codes'))
            ->emptyStateDescription(__('Orders without a code are credited to the organization only.'));
    }
}
