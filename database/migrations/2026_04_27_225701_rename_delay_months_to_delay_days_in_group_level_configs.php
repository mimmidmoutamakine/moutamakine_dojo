<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('group_level_configs', function (Blueprint $table) {
            // Keep existing delay_months data by converting to days (×30 approximation)
            \DB::statement('ALTER TABLE group_level_configs ADD COLUMN delay_days SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER delay_months');
            \DB::statement('UPDATE group_level_configs SET delay_days = delay_months * 30');
            $table->dropColumn('delay_months');
        });
    }

    public function down(): void
    {
        Schema::table('group_level_configs', function (Blueprint $table) {
            $table->unsignedTinyInteger('delay_months')->default(0)->after('delay_days');
            \DB::statement('UPDATE group_level_configs SET delay_months = FLOOR(delay_days / 30)');
            $table->dropColumn('delay_days');
        });
    }
};
