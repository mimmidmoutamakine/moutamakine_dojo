<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Default classroom for a group
        Schema::table('groups', function (Blueprint $table) {
            $table->foreignId('classroom_id')
                  ->nullable()
                  ->after('teacher_id')
                  ->constrained('classrooms')
                  ->nullOnDelete();
        });

        // Per-session classroom override (nullable = inherit from group)
        Schema::table('group_sessions', function (Blueprint $table) {
            $table->foreignId('classroom_id')
                  ->nullable()
                  ->after('classroom')
                  ->constrained('classrooms')
                  ->nullOnDelete();

            // Drop the old free-text classroom column
            $table->dropColumn('classroom');
        });
    }

    public function down(): void
    {
        Schema::table('group_sessions', function (Blueprint $table) {
            $table->dropForeign(['classroom_id']);
            $table->dropColumn('classroom_id');
            $table->string('classroom', 50)->nullable();
        });

        Schema::table('groups', function (Blueprint $table) {
            $table->dropForeign(['classroom_id']);
            $table->dropColumn('classroom_id');
        });
    }
};
