<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Vacation/break periods per group or center-wide (group_id null = center-wide)
        Schema::create('group_breaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->nullable()->constrained()->nullOnDelete();
            $table->string('label');               // "Vacances Eid", "Pause Ramadan"
            $table->date('starts_at');
            $table->date('ends_at');
            // scope: group | center
            $table->string('scope', 10)->default('group');
            $table->unsignedInteger('sessions_missed')->default(0);
            $table->boolean('needs_compensation')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_breaks');
    }
};
