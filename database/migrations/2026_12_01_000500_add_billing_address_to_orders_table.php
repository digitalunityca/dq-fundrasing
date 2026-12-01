<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The buyer's billing address, asked at checkout. Encrypted like the rest
 * of the buyer's details, so stored as text; empty on older orders.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->text('billing_address')->nullable()->after('buyer_phone');
            $table->text('billing_unit')->nullable()->after('billing_address');
            $table->text('billing_city')->nullable()->after('billing_unit');
            $table->text('billing_province')->nullable()->after('billing_city');
            $table->text('billing_postal_code')->nullable()->after('billing_province');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['billing_address', 'billing_unit', 'billing_city', 'billing_province', 'billing_postal_code']);
        });
    }
};
