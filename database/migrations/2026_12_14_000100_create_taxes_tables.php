<?php

use App\Models\Category;
use App\Models\Order;
use App\Models\Tax;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sales taxes (Oleg, 2026-12-14): a tax has a rate (TPS 5 %, TVQ 9,975 %),
 * a category says which taxes it carries from which day, and every order
 * keeps a copy of the taxes it was charged, so later changes never touch it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taxes', function (Blueprint $table) {
            $table->id();
            $table->string('name_fr');
            $table->string('name_en');
            $table->decimal('rate', 6, 3); // percent: 9.975 means 9,975 %
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('category_tax', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Category::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(Tax::class)->constrained();
            $table->date('starts_on');
            $table->date('ends_on')->nullable(); // null = no end
            $table->timestamps();
            $table->index(['category_id', 'starts_on']);
        });

        Schema::create('order_taxes', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Order::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(Tax::class)->nullable()->constrained()->nullOnDelete();
            // Copied from the tax when the order was placed.
            $table->string('name_fr');
            $table->string('name_en');
            $table->decimal('rate', 6, 3);
            $table->unsignedInteger('taxable_cents');
            $table->unsignedInteger('amount_cents');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_taxes');
        Schema::dropIfExists('category_tax');
        Schema::dropIfExists('taxes');
    }
};
