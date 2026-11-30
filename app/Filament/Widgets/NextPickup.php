<?php

namespace App\Filament\Widgets;

use App\Actions\Reports\BuildProductionList;
use App\Enums\Permission;
use App\Filament\Pages\ProductionList;
use App\Models\Store;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** For each of the user's stores, the next pickup day and how many cakes to make for it. */
class NextPickup extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = null;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can(Permission::ViewProductionList->value);
    }

    protected function getHeading(): ?string
    {
        return __('Next pickups');
    }

    protected function getStats(): array
    {
        /** @var User $user */
        $user = auth()->user();

        return Store::query()->visibleTo($user)->orderBy('name')->limit(4)->get()
            ->map(function (Store $store): Stat {
                $list = BuildProductionList::run($store, $date = BuildProductionList::nextPickupDate($store));

                if ($list['orders']->isEmpty()) {
                    return Stat::make($store->name, '—')
                        ->description(__('No pickup scheduled'))
                        ->icon('heroicon-o-cake');
                }

                return Stat::make($store->name, trans_choice(':count cake|:count cakes', $list['cakes_count'], ['count' => $list['cakes_count']]))
                    ->description(ucfirst($date->translatedFormat('l')).' '.$date->format('d/m/Y').' · '.trans_choice(':count order|:count orders', $list['orders']->count(), ['count' => $list['orders']->count()]))
                    ->icon('heroicon-o-cake')
                    ->url(ProductionList::getUrl());
            })
            ->all();
    }
}
