<?php

namespace Database\Seeders;

use App\Actions\Storefront\PlaceOrder;
use App\Enums\OrderStatus;
use App\Models\Campaign;
use App\Models\CampaignDesign;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Participant;
use App\Models\Size;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Sample orders (local only) for the campaigns whose sales have started, so
 * the reports, the production list and the dashboard show data until the
 * storefront checkout creates real ones. Mostly paid; a few picked up,
 * refunded, cancelled or left unpaid, and some for the organization in general.
 */
class OrderSeeder extends Seeder
{
    /** @var Collection<int, Customer> */
    private Collection $customers;

    public function run(): void
    {
        $this->customers = new Collection;

        $campaigns = Campaign::query()
            ->whereDate('sale_starts_on', '<=', today())
            ->whereDoesntHave('orders')
            ->with(['participants', 'designs.design', 'designs.sizes', 'designs.flavours'])
            ->get();

        foreach ($campaigns as $campaign) {
            $count = $campaign->sale_ends_on->isPast() ? 45 : 25;

            for ($i = 0; $i < $count; $i++) {
                $this->placeOrder($campaign, $campaign->participants->isNotEmpty() && fake()->boolean(85) ? $campaign->participants->random() : null);
            }
        }
    }

    /** Mostly new buyers, with some coming back for another order. */
    private function customer(): Customer
    {
        if ($this->customers->isNotEmpty() && fake()->boolean(20)) {
            return $this->customers->random();
        }

        $customer = Customer::factory()->create();
        $this->customers->push($customer);

        return $customer;
    }

    private function placeOrder(Campaign $campaign, ?Participant $participant): void
    {
        $status = fake()->randomElement([...array_fill(0, 14, OrderStatus::Paid), OrderStatus::PickedUp, OrderStatus::PickedUp, OrderStatus::Refunded, OrderStatus::Cancelled, OrderStatus::PendingPayment]);
        $saleEnd = $campaign->sale_ends_on->min(today());
        $placedAt = Carbon::instance(fake()->dateTimeBetween($campaign->sale_starts_on, $saleEnd->copy()->endOfDay()))->min(now());
        $pickupDate = Carbon::instance(fake()->dateTimeBetween($campaign->pickup_starts_on, $campaign->pickup_ends_on))->startOfDay();

        // Paid orders whose pickup day has passed were picked up, and none was picked up early.
        $status = match (true) {
            $status === OrderStatus::Paid && $pickupDate->isPast() => OrderStatus::PickedUp,
            $status === OrderStatus::PickedUp && $pickupDate->isFuture() => OrderStatus::Paid,
            default => $status,
        };

        $order = Order::create([
            'number' => PlaceOrder::newNumber(),
            'campaign_id' => $campaign->id,
            'participant_id' => $participant?->id,
            'customer_id' => $this->customer()->id,
            'pickup_date' => $pickupDate->toDateString(),
            'subtotal_cents' => 0,
            'tax_cents' => 0,
            'total_cents' => 0,
            'locale' => fake()->randomElement(['fr', 'fr', 'fr', 'en']),
            'status' => $status,
            'paid_at' => $status === OrderStatus::PendingPayment || $status === OrderStatus::Cancelled ? null : $placedAt,
            'picked_up_at' => $status === OrderStatus::PickedUp ? $pickupDate->copy()->setTime(15, 30) : null,
            'refunded_at' => $status === OrderStatus::Refunded ? $placedAt->copy()->addDay()->min(now()) : null,
            'cancelled_at' => $status === OrderStatus::Cancelled ? $placedAt : null,
        ]);

        $order->forceFill(['created_at' => $placedAt, 'updated_at' => $placedAt])->saveQuietly();

        $subtotal = 0;

        foreach (range(1, fake()->randomElement([1, 1, 1, 2, 2, 3])) as $ignored) {
            /** @var CampaignDesign $offer */
            $offer = $campaign->designs->random();
            /** @var Size $size */
            $size = $offer->sizes->random();
            $quantity = fake()->randomElement([1, 1, 1, 2]);

            $order->items()->create([
                'design_id' => $offer->design_id,
                'size_id' => $size->id,
                'flavour_id' => $offer->flavours->isNotEmpty() ? $offer->flavours->random()->id : null,
                'quantity' => $quantity,
                'unit_price_cents' => $size->price_cents,
            ]);

            $subtotal += $quantity * $size->price_cents;
        }

        $order->update(['subtotal_cents' => $subtotal, 'total_cents' => $subtotal]);
    }
}
