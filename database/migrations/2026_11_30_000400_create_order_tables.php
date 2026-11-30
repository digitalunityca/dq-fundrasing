<?php

use App\Models\Campaign;
use App\Models\Design;
use App\Models\Flavour;
use App\Models\Order;
use App\Models\Size;
use App\Models\Student;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number')->nullable()->unique(); // format still to decide
            $table->foreignIdFor(Campaign::class)->constrained();
            $table->foreignIdFor(Student::class)->nullable()->constrained(); // null = no reference
            $table->string('typed_student_code')->nullable();
            // Personal data, encrypted at rest.
            $table->text('buyer_first_name');
            $table->text('buyer_last_name');
            $table->text('buyer_email');
            $table->text('buyer_phone');
            $table->char('buyer_email_hash', 64)->index(); // exact-email lookup
            $table->date('pickup_date')->index();
            $table->unsignedInteger('subtotal_cents');
            $table->unsignedInteger('tax_cents')->default(0); // always 0 in v1
            $table->unsignedInteger('total_cents');
            $table->string('locale', 2)->default('fr');
            $table->string('status')->default('pending_payment')->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Order::class)->constrained();
            $table->foreignIdFor(Design::class)->constrained();
            $table->foreignIdFor(Size::class)->constrained();
            $table->foreignIdFor(Flavour::class)->nullable()->constrained();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('unit_price_cents'); // snapshot at time of order
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Order::class)->constrained();
            $table->string('connector');
            $table->string('external_id')->nullable()->index();
            $table->string('status')->default('pending')->index();
            $table->unsignedInteger('amount_cents');
            $table->json('responses')->nullable(); // raw connector responses and webhook payloads
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
