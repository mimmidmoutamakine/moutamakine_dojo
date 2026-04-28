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
        Schema::table('groups', function (Blueprint $table) {
            $table->string('type', 20)->default('language')->after('code');
            $table->string('course_name', 100)->nullable()->after('type');
            $table->unsignedTinyInteger('level_months')->nullable()->after('level');
        });
    }

    public function down(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->dropColumn(['type', 'course_name', 'level_months']);
        });
    }
};
