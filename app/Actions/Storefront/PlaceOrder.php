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
 * today's size prices. The student code typed (or remembered from the QR)
 * credits the order to that student when it is one of the campaign's;
 * otherwise the code is kept for a Manager to assign later.
 */
class PlaceOrder
{
    use AsAction;

    /**
     * @param  array{first_name: string, last_name: string, email: string, phone: string, pickup_date: string, student_code?: ?string}  $details
     */
    public function handle(Campaign $campaign, Cart $cart, array $details, string $locale): Order
    {
        $lines = $cart->lines();

        if ($lines->isEmpty()) {
            throw ValidationException::withMessages(['cart' => __('Your cart is empty.')]);
        }

        $typedCode = filled($details['student_code'] ?? null) ? mb_strtoupper(trim($details['student_code'])) : null;
        $student = $typedCode === null ? null : $campaign->students()->where('code', $typedCode)->first();

        return DB::transaction(function () use ($campaign, $lines, $details, $locale, $typedCode, $student): Order {
            $subtotal = $lines->sum(fn (CartLine $line): int => $line->totalCents());

            $order = Order::create([
                'number' => self::newNumber(),
                'campaign_id' => $campaign->id,
                'student_id' => $student?->id,
                'typed_student_code' => $student === null ? $typedCode : null,
                'buyer_first_name' => trim($details['first_name']),
                'buyer_last_name' => trim($details['last_name']),
                'buyer_email' => mb_strtolower(trim($details['email'])),
                'buyer_phone' => Text::phone($details['phone']),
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
        $alphabet = config('platform.referral.alphabet');

        do {
            $number = 'DQ-';

            for ($i = 0; $i < 6; $i++) {
                $number .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (Order::withTrashed()->where('number', $number)->exists());

        return $number;
    }
}
