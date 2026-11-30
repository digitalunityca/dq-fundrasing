<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps what Stripe returned with each transaction (the PaymentIntent, the
 * webhook's object, the payment error), without the client secret, so
 * staff can read the details from the order.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_events', function (Blueprint $table) {
            $table->json('payload')->nullable()->after('user_id');
        });

        // Events were backfilled from payments.responses in the same order.
        DB::table('payments')->orderBy('id')->each(function (object $payment): void {
            $responses = json_decode($payment->responses ?? '[]', true) ?: [];
            $events = DB::table('payment_events')->where('payment_id', $payment->id)->where('source', '!=', 'admin')->orderBy('id')->pluck('id');

            foreach ($events as $index => $eventId) {
                if (isset($responses[$index]['data'])) {
                    $data = $responses[$index]['data'];
                    unset($data['client_secret']);
                    DB::table('payment_events')->where('id', $eventId)->update(['payload' => json_encode($data)]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('payment_events', function (Blueprint $table) {
            $table->dropColumn('payload');
        });
    }
};
