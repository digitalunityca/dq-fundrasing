<?php

use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One row per thing that happened to a payment (created, buyer's return,
 * webhook, marked refunded), so an order's transactions can be listed and
 * filtered. The provider's raw responses stay on payments.responses.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Payment::class)->constrained();
            $table->string('source'); // create, return, webhook, admin
            $table->string('type')->nullable(); // e.g. payment_intent.succeeded
            $table->string('provider_status')->nullable(); // e.g. succeeded, requires_payment_method
            $table->unsignedInteger('amount_cents')->nullable();
            $table->boolean('is_live')->default(false);
            $table->foreignIdFor(User::class)->nullable()->constrained()->nullOnDelete();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();
        });

        // The events recorded so far live in payments.responses.
        DB::table('payments')->orderBy('id')->each(function (object $payment): void {
            foreach (json_decode($payment->responses ?? '[]', true) ?: [] as $response) {
                $data = $response['data'] ?? [];

                DB::table('payment_events')->insert([
                    'payment_id' => $payment->id,
                    'source' => $response['source'] ?? 'create',
                    'type' => $data['webhook_event'] ?? null,
                    'provider_status' => $data['status'] ?? null,
                    'amount_cents' => $data['amount'] ?? null,
                    'is_live' => (bool) ($data['livemode'] ?? false),
                    'occurred_at' => isset($response['at']) ? date('Y-m-d H:i:s', strtotime($response['at'])) : $payment->created_at,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_events');
    }
};
