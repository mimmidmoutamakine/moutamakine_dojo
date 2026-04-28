<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('phone', 30)->nullable();
            $table->string('whatsapp', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('age_range', 20)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('address')->nullable();
            // status: active | paused | completed | dropped | pending
            $table->string('status', 20)->default('active');
            $table->foreignId('group_id')->nullable()->constrained()->nullOnDelete();
            // Lead origin (if converted from a lead)
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->date('enrolled_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['group_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
