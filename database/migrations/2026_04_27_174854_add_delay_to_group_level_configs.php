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
            $table->unsignedTinyInteger('delay_months')->default(0)->after('months');
            $table->string('delay_note', 200)->nullable()->after('delay_months');
        });
    }

    public function down(): void
    {
        Schema::table('group_level_configs', function (Blueprint $table) {
            $table->dropColumn(['delay_months', 'delay_note']);
        });
    }
};
