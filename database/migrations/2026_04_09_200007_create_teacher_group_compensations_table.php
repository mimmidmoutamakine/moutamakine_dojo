<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Per-group salary configuration for each teacher
        Schema::create('teacher_group_compensations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            // model: fixed_monthly | fixed_per_session | percentage_revenue
            $table->string('model', 30)->default('fixed_monthly');
            $table->decimal('amount', 10, 2)->default(0);  // monthly amount or per-session amount
            $table->decimal('percentage', 5, 2)->nullable(); // if percentage model
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_group_compensations');
    }
};
