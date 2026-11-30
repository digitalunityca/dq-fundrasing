<?php

use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('address');
            $table->string('contact_email');
            $table->string('phone');
            $table->text('opening_hours')->nullable();
            $table->string('payment_connector')->default('stripe_checkout');
            $table->text('payment_credentials')->nullable(); // encrypted
            $table->timestamps();
            $table->softDeletes();
        });

        // Managers link to many stores, Store staff to one (enforced in the app).
        Schema::create('store_user', function (Blueprint $table) {
            $table->foreignIdFor(Store::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(User::class)->constrained()->cascadeOnDelete();
            $table->primary(['store_id', 'user_id']);
        });

        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Store::class)->constrained();
            $table->string('name');
            $table->string('contact_name')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->decimal('default_earned_percentage', 5, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schools');
        Schema::dropIfExists('store_user');
        Schema::dropIfExists('stores');
    }
};
