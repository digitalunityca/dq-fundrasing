<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Campaign;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Participant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        $subtotal = fake()->numberBetween(2000, 9000);

        return [
            'campaign_id' => Campaign::factory(),
            'buyer_first_name' => fake()->firstName(),
            'buyer_last_name' => fake()->lastName(),
            'buyer_email' => fake()->safeEmail(),
            'buyer_phone' => fake()->numerify('(514) 555-####'),
            'billing_address' => fake()->buildingNumber().' rue '.fake()->lastName(),
            'billing_city' => 'Montréal',
            'billing_province' => 'QC',
            'billing_postal_code' => 'H2X 1Y4',
            'pickup_date' => now()->addWeeks(3)->toDateString(),
            'subtotal_cents' => $subtotal,
            'tax_cents' => 0,
            'total_cents' => $subtotal,
            'locale' => 'fr',
            'status' => OrderStatus::PendingPayment,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (): array => ['status' => OrderStatus::Paid, 'paid_at' => now()]);
    }

    public function pickedUp(): static
    {
        return $this->state(fn (): array => ['status' => OrderStatus::PickedUp, 'paid_at' => now()->subDay(), 'picked_up_at' => now()]);
    }

    public function refunded(): static
    {
        return $this->state(fn (): array => ['status' => OrderStatus::Refunded, 'paid_at' => now()->subDay(), 'refunded_at' => now()]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => ['status' => OrderStatus::Cancelled, 'cancelled_at' => now()]);
    }

    /** Credited to this participant, in the participant's campaign. */
    public function forParticipant(Participant $participant): static
    {
        return $this->state(fn (): array => ['campaign_id' => $participant->campaign_id, 'participant_id' => $participant->id]);
    }

    /** Recomputes the subtotal and total from the items created with the order. */
    public function configure(): static
    {
        return $this->afterCreating(function (Order $order): void {
            $items = $order->items()->get();

            if ($items->isEmpty()) {
                return;
            }

            $subtotal = $items->sum(fn (OrderItem $item): int => $item->lineTotalCents());
            $order->update(['subtotal_cents' => $subtotal, 'total_cents' => $subtotal + $order->tax_cents]);
        });
    }
}
