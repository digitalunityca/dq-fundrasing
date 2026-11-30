<?php

use App\Models\PaymentMethod;
use App\Models\Store;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Payment methods are rows (Stripe first) that each store links to with
 * its own encrypted credentials, replacing the single connector and
 * credentials columns on stores.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('gateway')->unique(); // App\Enums\PaymentGateway
            $table->string('name');
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('payment_method_store', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Store::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(PaymentMethod::class)->constrained()->cascadeOnDelete();
            $table->boolean('is_enabled')->default(false);
            $table->text('credentials')->nullable(); // encrypted:array
            $table->timestamps();
            $table->unique(['store_id', 'payment_method_id']);
        });

        $stripeId = DB::table('payment_methods')->insertGetId([
            'gateway' => 'stripe',
            'name' => 'Stripe',
            'position' => 1,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Same encrypted:array format on both sides, so the ciphertext moves as is.
        foreach (DB::table('stores')->whereNotNull('payment_credentials')->get(['id', 'payment_credentials']) as $store) {
            DB::table('payment_method_store')->insert([
                'store_id' => $store->id,
                'payment_method_id' => $stripeId,
                'is_enabled' => true,
                'credentials' => $store->payment_credentials,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn(['payment_connector', 'payment_credentials']);
        });
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->string('payment_connector')->default('stripe_checkout');
            $table->text('payment_credentials')->nullable();
        });

        Schema::dropIfExists('payment_method_store');
        Schema::dropIfExists('payment_methods');
    }
};
