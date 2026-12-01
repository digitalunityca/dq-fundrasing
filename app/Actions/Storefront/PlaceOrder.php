<?php

namespace App\Actions\Storefront;

use App\Enums\OrderStatus;
use App\Models\Campaign;
use App\Models\Order;
use App\Support\Cart;
use App\Support\CartLine;
use App\Support\Text;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Turns the cart into an order waiting for payment, with prices frozen at
 * today's size prices, credited to the participant the buyer picked (one of
 * the campaign's), or to the organization in general when none is given.
 */
class PlaceOrder
{
    use AsAction;

    /**
     * @param  array{first_name: string, last_name: string, email: string, phone: string, billing_address: string, billing_unit?: ?string, billing_city: string, billing_province: string, billing_postal_code: string, pickup_date: string, participant_id?: ?int}  $details
     */
    public function handle(Campaign $campaign, Cart $cart, array $details, string $locale): Order
    {
        $lines = $cart->lines();

        if ($lines->isEmpty()) {
            throw ValidationException::withMessages(['cart' => __('Your cart is empty.')]);
        }

        $participantId = $details['participant_id'] ?? null;

        if ($participantId !== null && ! $campaign->participants()->whereKey($participantId)->exists()) {
            throw ValidationException::withMessages(['participant' => __('Choose who you are supporting.')]);
        }

        return DB::transaction(function () use ($campaign, $lines, $details, $locale, $participantId): Order {
            $subtotal = $lines->sum(fn (CartLine $line): int => $line->totalCents());

            $order = Order::create([
                'number' => self::newNumber(),
                'campaign_id' => $campaign->id,
                'participant_id' => $participantId,
                'buyer_first_name' => trim($details['first_name']),
                'buyer_last_name' => trim($details['last_name']),
                'buyer_email' => mb_strtolower(trim($details['email'])),
                'buyer_phone' => Text::phone($details['phone']),
                'billing_address' => trim($details['billing_address']),
                'billing_unit' => filled($details['billing_unit'] ?? null) ? trim($details['billing_unit']) : null,
                'billing_city' => trim($details['billing_city']),
                'billing_province' => $details['billing_province'],
                'billing_postal_code' => Text::postalCode($details['billing_postal_code']),
                'pickup_date' => $details['pickup_date'],
                'subtotal_cents' => $subtotal,
                'tax_cents' => 0,
                'total_cents' => $subtotal,
                'locale' => $locale,
                'status' => OrderStatus::PendingPayment,
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'design_id' => $line->campaignDesign->design_id,
                    'size_id' => $line->size->id,
                    'flavour_id' => $line->flavour?->id,
                    'quantity' => $line->quantity,
                    'unit_price_cents' => $line->unitPriceCents(),
                ]);
            }

            return $order;
        });
    }

    /** "DQ-7K3M9P": short enough to read out at the counter, without look-alike characters. */
    public static function newNumber(): string
    {
        $alphabet = config('platform.order_number_alphabet');

        do {
            $number = 'DQ-';

            for ($i = 0; $i < 6; $i++) {
                $number .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (Order::withTrashed()->where('number', $number)->exists());

        return $number;
    }
}
