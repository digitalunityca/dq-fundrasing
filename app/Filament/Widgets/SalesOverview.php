<?php

namespace App\Filament\Widgets;

use App\Enums\CampaignStatus;
use App\Enums\OrderStatus;
use App\Enums\Permission;
use App\Filament\Resources\OrganizationReports\OrganizationReportResource;
use App\Models\Campaign;
use App\Models\Order;
use App\Models\User;
use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

/** Key numbers for the stores the user runs: campaigns, sales, orders and what organizations are owed. */
class SalesOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can(Permission::ViewReports->value);
    }

    protected function getStats(): array
    {
        /** @var User $user */
        $user = auth()->user();

        $campaigns = Campaign::query()->visibleTo($user);
        $orders = Order::query()->counted()->whereHas('campaign', fn (Builder $query) => $query->withTrashed()->visibleTo($user));
        $published = (clone $campaigns)->where('status', '!=', CampaignStatus::Draft)->withEarnings()->get();
        $owed = $published->map(fn (Campaign $campaign): int => max($campaign->balanceCents(), 0));

        return [
            Stat::make(__('Open campaigns'), (clone $campaigns)->whereCurrentStatus(CampaignStatus::Open)->count())
                ->description(trans_choice(':count scheduled|:count scheduled', $scheduled = (clone $campaigns)->whereCurrentStatus(CampaignStatus::Scheduled)->count(), ['count' => $scheduled]))
                ->icon('heroicon-o-megaphone'),
            Stat::make(__('Sales before tax'), Money::format((int) (clone $orders)->sum('subtotal_cents')))
                ->description(__(':amount in the last 7 days', ['amount' => Money::format((int) (clone $orders)->where('paid_at', '>=', now()->subDays(7))->sum('subtotal_cents'))]))
                ->icon('heroicon-o-banknotes'),
            Stat::make(__('Paid orders'), (clone $orders)->count())
                ->description(trans_choice(':count to pick up|:count to pick up', $toPickUp = (clone $orders)->where('status', OrderStatus::Paid)->count(), ['count' => $toPickUp]))
                ->icon('heroicon-o-shopping-bag'),
            Stat::make(__('Owed to organizations'), Money::format($owed->sum()))
                ->description(trans_choice(':count campaign to pay out|:count campaigns to pay out', $count = $owed->filter()->count(), ['count' => $count]))
                ->descriptionColor($count > 0 ? 'warning' : 'gray')
                ->icon('heroicon-o-academic-cap')
                ->url(OrganizationReportResource::getUrl()),
        ];
    }
}
