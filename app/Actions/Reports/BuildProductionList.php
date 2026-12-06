<?php

namespace App\Actions\Reports;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Store;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * What a store must make for one pickup day: the number of cakes per
 * design, size and flavour, in catalogue order, and the orders to hand
 * over. Paid and picked-up orders count; unpaid, cancelled and refunded
 * ones don't.
 */
class BuildProductionList
{
    use AsAction;

    /**
     * @return array{
     *     store: Store,
     *     date: CarbonInterface,
     *     lines: Collection<int, array{category: string, design: string, size: string, flavour: ?string, quantity: int}>,
     *     cakes_count: int,
     *     orders: Collection<int, Order>,
     * }
     */
    public function handle(Store $store, CarbonInterface $date): array
    {
        $orders = Order::query()
            ->counted()
            ->whereDate('pickup_date', $date)
            ->whereHas('campaign', fn ($query) => $query->withTrashed()->where('store_id', $store->id))
            ->with(['campaign' => fn ($query) => $query->withTrashed(), 'campaign.organization', 'customer', 'participant', 'items.design.category' => fn ($query) => $query->withTrashed(), 'items.size', 'items.flavour'])
            ->orderBy('id')
            ->get();

        $lines = $orders
            ->flatMap(fn (Order $order): Collection => $order->items)
            ->groupBy(fn (OrderItem $item): string => "{$item->design_id}-{$item->size_id}-{$item->flavour_id}")
            ->map(function (Collection $items): array {
                /** @var OrderItem $item */
                $item = $items->first();

                return [
                    'sort' => [$item->design->category->position, $item->design->category_id, $item->design->position, $item->design_id, $item->size->position, $item->size_id, $item->flavour?->localized('name') ?? ''],
                    'category' => $item->design->category->localized('name'),
                    'design' => $item->design->localized('name'),
                    'size' => $item->size->localized('name'),
                    'flavour' => $item->flavour?->localized('name'),
                    'quantity' => (int) $items->sum('quantity'),
                ];
            })
            ->sortBy('sort')
            ->map(fn (array $line): array => collect($line)->except('sort')->all())
            ->values();

        return [
            'store' => $store,
            'date' => $date,
            'lines' => $lines,
            'cakes_count' => (int) $lines->sum('quantity'),
            'orders' => $orders,
        ];
    }

    /** The next day, from today, with something to make at this store; today when there is none. */
    public static function nextPickupDate(Store $store): CarbonInterface
    {
        $next = Order::query()
            ->counted()
            ->whereDate('pickup_date', '>=', today())
            ->whereHas('campaign', fn ($query) => $query->withTrashed()->where('store_id', $store->id))
            ->min('pickup_date');

        return $next ? Carbon::parse($next)->startOfDay() : today();
    }

    /**
     * The pickup days with something to make at this store, from a month ago
     * to a year ahead: the number of orders and cakes on each.
     *
     * @return array<string, array{orders: int, cakes: int}> keyed by Y-m-d
     */
    public static function pickupDays(Store $store): array
    {
        $orders = Order::query()
            ->counted()
            ->whereBetween('pickup_date', [today()->subMonth()->toDateString(), today()->addYear()->toDateString()])
            ->whereHas('campaign', fn ($query) => $query->withTrashed()->where('store_id', $store->id));

        $cakes = OrderItem::query()
            ->whereIn('order_id', (clone $orders)->select('id'))
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->selectRaw('orders.pickup_date as day, sum(order_items.quantity) as cakes')
            ->groupBy('orders.pickup_date')
            ->pluck('cakes', 'day');

        return (clone $orders)
            ->selectRaw('pickup_date as day, count(*) as orders')
            ->groupBy('pickup_date')
            ->pluck('orders', 'day')
            ->mapWithKeys(fn (int $count, string $day): array => [
                Carbon::parse($day)->toDateString() => ['orders' => $count, 'cakes' => (int) ($cakes[$day] ?? 0)],
            ])
            ->all();
    }

    /** "production-dq-laval-2027-03-20.pdf" */
    public static function fileName(Store $store, CarbonInterface $date): string
    {
        return 'production-'.str($store->name)->slug().'-'.$date->toDateString().'.pdf';
    }
}
