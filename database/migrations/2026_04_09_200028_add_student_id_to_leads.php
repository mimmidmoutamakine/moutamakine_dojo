<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Add student_id FK to leads after students table is created
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->foreignId('student_id')->nullable()->after('is_converted')
                  ->constrained('students')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('student_id');
        });
    }
};
