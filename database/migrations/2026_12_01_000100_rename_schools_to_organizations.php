<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Campaigns are no longer only for schools: any group (team, club,
 * foundation…) runs one, so schools become organizations. The data,
 * logos and the Managers' permission carry over.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->rename(
            from: ['table' => 'schools', 'column' => 'school_id', 'model' => 'App\\Models\\School', 'permission' => 'manage schools'],
            to: ['table' => 'organizations', 'column' => 'organization_id', 'model' => 'App\\Models\\Organization', 'permission' => 'manage organizations'],
        );
    }

    public function down(): void
    {
        $this->rename(
            from: ['table' => 'organizations', 'column' => 'organization_id', 'model' => 'App\\Models\\Organization', 'permission' => 'manage organizations'],
            to: ['table' => 'schools', 'column' => 'school_id', 'model' => 'App\\Models\\School', 'permission' => 'manage schools'],
        );
    }

    /**
     * @param  array{table: string, column: string, model: string, permission: string}  $from
     * @param  array{table: string, column: string, model: string, permission: string}  $to
     */
    private function rename(array $from, array $to): void
    {
        foreach (['campaigns', 'payouts'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) use ($from): void {
                $blueprint->dropForeign([$from['column']]);
            });
        }

        Schema::rename($from['table'], $to['table']);

        foreach (['campaigns', 'payouts'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) use ($from, $to): void {
                $blueprint->renameColumn($from['column'], $to['column']);
            });

            Schema::table($table, function (Blueprint $blueprint) use ($to): void {
                $blueprint->foreign($to['column'])->references('id')->on($to['table']);
            });
        }

        DB::table('media')->where('model_type', $from['model'])->update(['model_type' => $to['model']]);

        if (Schema::hasTable('permissions')) {
            DB::table('permissions')->where('name', $from['permission'])->update(['name' => $to['permission']]);
        }
    }
};
