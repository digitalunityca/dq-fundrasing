<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Student codes and their QR cards are gone (Oleg, 2026-12-01). Staff enter
 * the names of a campaign's participants and the buyer picks one at
 * checkout. Codes held no names, so nothing is carried over: orders simply
 * lose their code and count for the organization in general.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained();
            $table->string('name');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['student_id']);
            $table->dropColumn(['student_id', 'typed_student_code']);
            $table->foreignId('participant_id')->nullable()->after('campaign_id')->constrained(); // null = for the organization in general
        });

        Schema::dropIfExists('qr_scans');
        Schema::dropIfExists('students');

        if (Schema::hasTable('permissions')) {
            DB::table('permissions')->where('name', 'manage students')->delete();
        }
    }

    public function down(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained();
            $table->string('code', 6)->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('qr_scans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained();
            $table->foreignId('student_id')->constrained();
            $table->timestamp('scanned_at');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['participant_id']);
            $table->dropColumn('participant_id');
            $table->foreignId('student_id')->nullable()->after('campaign_id')->constrained();
            $table->string('typed_student_code')->nullable()->after('student_id');
        });

        Schema::dropIfExists('participants');
    }
};
