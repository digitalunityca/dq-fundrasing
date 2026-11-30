<?php

use App\Models\Size;
use App\Models\Store;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Prices are global, not per store: each size of a category carries one
 * price, the same for every design of that category and in every store.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sizes', function (Blueprint $table) {
            $table->unsignedInteger('price_cents')->default(0)->after('servings_en');
        });

        Schema::dropIfExists('store_prices');
    }

    public function down(): void
    {
        Schema::create('store_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Store::class)->constrained();
            $table->foreignIdFor(Size::class)->constrained();
            $table->unsignedInteger('price_cents');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['store_id', 'size_id']);
        });

        Schema::table('sizes', function (Blueprint $table) {
            $table->dropColumn('price_cents');
        });
    }
};
