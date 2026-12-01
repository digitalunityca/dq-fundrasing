<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An organization no longer belongs to one store: each campaign picks the
 * store that makes and sells its cakes (campaigns.store_id), so the same
 * organization can work with several stores.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropForeign('schools_store_id_foreign');
            $table->dropColumn('store_id');
        });
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->foreignId('store_id')->nullable()->after('id')->constrained();
        });
    }
};
