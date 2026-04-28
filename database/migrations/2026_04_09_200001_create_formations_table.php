<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('formations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('language', 10);         // DE, FR, EN, AR, ES…
            $table->string('level', 20)->nullable(); // A1, A2, B1…
            $table->string('code', 30)->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('duration_weeks')->nullable();
            $table->decimal('reference_price', 10, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('formations');
    }
};
