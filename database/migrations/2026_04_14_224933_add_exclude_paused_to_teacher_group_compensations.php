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
        Schema::table('teacher_group_compensations', function (Blueprint $table) {
            $table->boolean('exclude_paused')->default(false)->after('percentage');
        });
    }

    public function down(): void
    {
        Schema::table('teacher_group_compensations', function (Blueprint $table) {
            $table->dropColumn('exclude_paused');
        });
    }
};
