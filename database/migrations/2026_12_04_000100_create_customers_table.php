<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Buyers get their own table (Oleg, 2026-12-04): one customer per email,
 * found by the email's keyed hash, still guest checkout with no login. The
 * name, email and phone move off the orders; the billing address stays on
 * each order as given at the time.
 *
 * Existing orders are grouped by their email hash, and each customer takes
 * the details of their latest order. The values are already encrypted with
 * the app key, so they are copied as they are, never decrypted.
 */
return new class extends Migration
{
    /** @var list<string> */
    private const array BUYER_COLUMNS = ['buyer_first_name', 'buyer_last_name', 'buyer_email', 'buyer_phone'];

    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            // Personal data, encrypted at rest.
            $table->text('first_name');
            $table->text('last_name');
            $table->text('email');
            $table->text('phone');
            $table->char('email_hash', 64)->unique(); // exact-email lookup, one customer per email
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('participant_id')->constrained();
        });

        $this->moveBuyersToCustomers();

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['buyer_email_hash']);
            $table->dropColumn([...self::BUYER_COLUMNS, 'buyer_email_hash']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->text('buyer_first_name')->nullable()->after('customer_id');
            $table->text('buyer_last_name')->nullable()->after('buyer_first_name');
            $table->text('buyer_email')->nullable()->after('buyer_last_name');
            $table->text('buyer_phone')->nullable()->after('buyer_email');
            $table->char('buyer_email_hash', 64)->nullable()->index()->after('buyer_phone');
        });

        DB::table('customers')->orderBy('id')->each(function (object $customer): void {
            DB::table('orders')->where('customer_id', $customer->id)->update([
                'buyer_first_name' => $customer->first_name,
                'buyer_last_name' => $customer->last_name,
                'buyer_email' => $customer->email,
                'buyer_phone' => $customer->phone,
                'buyer_email_hash' => $customer->email_hash,
            ]);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropColumn('customer_id');
        });

        Schema::dropIfExists('customers');
    }

    /** One customer per email hash (soft-deleted orders included), with the latest order's details. */
    private function moveBuyersToCustomers(): void
    {
        DB::table('orders')
            ->select('buyer_email_hash')
            ->selectRaw('MAX(id) as latest_order_id, MIN(created_at) as first_ordered_at')
            ->groupBy('buyer_email_hash')
            ->orderBy('latest_order_id')
            ->each(function (object $buyer): void {
                $latest = DB::table('orders')->find($buyer->latest_order_id);

                $customerId = DB::table('customers')->insertGetId([
                    'first_name' => $latest->buyer_first_name,
                    'last_name' => $latest->buyer_last_name,
                    'email' => $latest->buyer_email,
                    'phone' => $latest->buyer_phone,
                    'email_hash' => $buyer->buyer_email_hash,
                    'created_at' => $buyer->first_ordered_at,
                    'updated_at' => $latest->updated_at,
                ]);

                DB::table('orders')->where('buyer_email_hash', $buyer->buyer_email_hash)->update(['customer_id' => $customerId]);
            }, 500);
    }
};
