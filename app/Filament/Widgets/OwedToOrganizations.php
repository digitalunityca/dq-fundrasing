<?php

namespace App\Filament\Widgets;

use App\Enums\CampaignStatus;
use App\Enums\Permission;
use App\Filament\Resources\OrganizationReports\OrganizationReportResource;
use App\Models\Campaign;
use App\Models\User;
use App\Support\Money;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Published campaigns whose organization is still owed money, oldest sales first. */
class OwedToOrganizations extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can(Permission::ViewReports->value);
    }

    public function table(Table $table): Table
    {
        /** @var User $user */
        $user = auth()->user();

        $owedIds = Campaign::query()->visibleTo($user)->where('status', '!=', CampaignStatus::Draft)->withEarnings()->get()
            ->filter(fn (Campaign $campaign): bool => $campaign->balanceCents() > 0)
            ->modelKeys();

        return $table
            ->heading(__('Owed to organizations'))
            ->query(Campaign::query()->whereKey($owedIds)->with('organization')->withEarnings())
            ->defaultSort('sale_ends_on')
            ->columns([
                TextColumn::make('name')
                    ->label(__('Campaign'))
                    ->description(fn (Campaign $record): ?string => $record->organization?->name),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->state(fn (Campaign $record): CampaignStatus => $record->currentStatus())
                    ->badge(),
                TextColumn::make('sale_ends_on')
                    ->label(__('Sales end'))
                    ->date(),
                TextColumn::make('earned')
                    ->label(__('Earned'))
                    ->state(fn (Campaign $record): string => Money::format($record->earnedCents()))
                    ->alignEnd(),
                TextColumn::make('balance')
                    ->label(__('Owed'))
                    ->state(fn (Campaign $record): string => Money::format($record->balanceCents()))
                    ->weight('semibold')
                    ->color('warning')
                    ->alignEnd(),
            ])
            ->recordUrl(fn (Campaign $record): string => OrganizationReportResource::getUrl('view', ['record' => $record]))
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading(__('Every organization has been paid.'))
            ->emptyStateIcon('heroicon-o-check-circle');
    }
}
