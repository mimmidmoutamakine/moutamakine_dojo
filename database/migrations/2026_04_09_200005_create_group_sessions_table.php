<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Individual sessions: intro, regular, compensation, makeup
        Schema::create('group_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            // type: intro | regular | compensation | makeup
            $table->string('type', 20)->default('regular');
            $table->dateTime('scheduled_at');
            $table->dateTime('conducted_at')->nullable();
            // status: scheduled | conducted | cancelled | skipped
            $table->string('status', 20)->default('scheduled');
            $table->unsignedInteger('duration_min')->default(90);
            $table->string('topic')->nullable();
            $table->text('notes')->nullable();
            // If this is a compensation for a skipped session
            $table->foreignId('compensates_session_id')->nullable()->constrained('group_sessions')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_sessions');
    }
};
