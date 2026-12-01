<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Campaign requests sent from the public "Organize a campaign" page. The
 * contact's name, email and phone are encrypted (email_hash finds a lead
 * by exact email). A converted lead points to the organization it became.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('organization_name');
            $table->text('contact_name');
            $table->text('email');
            $table->string('email_hash', 64)->index();
            $table->text('phone');
            $table->string('city');
            $table->string('group_type', 30);
            $table->unsignedInteger('expected_participants')->nullable();
            $table->string('desired_period')->nullable();
            $table->text('message')->nullable();
            $table->string('locale', 2)->default('fr');
            $table->string('status', 20)->default('new')->index();
            $table->text('notes')->nullable();
            $table->foreignId('organization_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->timestamp('converted_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
