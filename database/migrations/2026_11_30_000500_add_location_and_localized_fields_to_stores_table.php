<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Store details as shown on the owner's site (dqsj.ca): a street line,
 * city, province and postal code, a map link, and opening hours plus
 * pickup instructions written in French and English.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->string('city')->nullable()->after('address');
            $table->string('province', 2)->default('QC')->after('city');
            $table->string('postal_code', 7)->nullable()->after('province');
            $table->string('map_url')->nullable()->after('postal_code');
            $table->text('opening_hours_fr')->nullable()->after('phone');
            $table->text('opening_hours_en')->nullable()->after('opening_hours_fr');
            $table->text('pickup_instructions_fr')->nullable()->after('opening_hours_en');
            $table->text('pickup_instructions_en')->nullable()->after('pickup_instructions_fr');
        });

        DB::table('stores')->update(['opening_hours_fr' => DB::raw('opening_hours')]);

        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn('opening_hours');
        });
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->text('opening_hours')->nullable()->after('phone');
        });

        DB::table('stores')->update(['opening_hours' => DB::raw('opening_hours_fr')]);

        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn(['city', 'province', 'postal_code', 'map_url', 'opening_hours_fr', 'opening_hours_en', 'pickup_instructions_fr', 'pickup_instructions_en']);
        });
    }
};
