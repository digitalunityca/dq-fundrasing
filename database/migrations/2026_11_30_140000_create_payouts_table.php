<?php

use App\Models\Campaign;
use App\Models\School;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A school can be paid in several payouts (e.g. an advance, then the rest),
 * so payouts get their own table instead of the single payout fields that
 * campaigns had.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Campaign::class)->constrained();
            $table->foreignIdFor(School::class)->constrained(); // copied from the campaign
            $table->foreignIdFor(Store::class)->constrained(); // copied from the campaign, for store scoping
            $table->unsignedInteger('amount_cents');
            $table->date('paid_on')->index();
            $table->string('method');
            $table->string('reference')->nullable(); // cheque or transfer number
            $table->text('note')->nullable();
            $table->foreignIdFor(User::class, 'recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropColumn(['payout_amount_cents', 'payout_date', 'payout_method', 'payout_note']);
        });
    }

    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->unsignedInteger('payout_amount_cents')->nullable();
            $table->date('payout_date')->nullable();
            $table->string('payout_method')->nullable();
            $table->text('payout_note')->nullable();
        });

        Schema::dropIfExists('payouts');
    }
};
