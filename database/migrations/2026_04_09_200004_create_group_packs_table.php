<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Payment packs configured at group creation
        // e.g. "1 month = 350 dh", "3 months = 950 dh", "Full course = 1500 dh"
        Schema::create('group_packs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->string('label');              // "1 Mois", "3 Mois", "Cours Complet"
            $table->unsignedInteger('months')->default(1);
            $table->decimal('price', 10, 2);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_packs');
    }
};
