<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An inactive category or design stays in the catalogue (and in the
 * campaigns that already sell it) but can't be added to a new campaign.
 * Designs get a catalogue order, which a new campaign starts from.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('position')->index();
        });

        Schema::table('designs', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('description_en')->index();
            $table->unsignedInteger('position')->default(0)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('designs', function (Blueprint $table) {
            $table->dropColumn(['is_active', 'position']);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
