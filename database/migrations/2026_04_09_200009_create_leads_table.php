<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('phone', 30);
            $table->string('whatsapp', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('age_range', 20)->nullable(); // "20-25", "adulte", "enfant"
            $table->string('language_interest', 10)->nullable(); // DE, FR, EN…
            $table->string('desired_level', 20)->nullable();
            // source: facebook | instagram | referral | website | walk_in | other
            $table->string('source', 30)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_converted')->default(false);
            // student_id added via later migration to avoid circular dependency
            $table->timestamps();
            $table->softDeletes();

            $table->index(['phone']);
            $table->index(['language_interest']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
