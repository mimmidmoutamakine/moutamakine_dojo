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
        Schema::create('group_level_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->string('level', 20);          // A1, A2, B1, custom…
            $table->unsignedTinyInteger('order');  // sequence within group
            $table->unsignedTinyInteger('months'); // duration of this level
            $table->decimal('monthly_price', 10, 2);
            $table->decimal('pack_price', 10, 2)->nullable();
            $table->date('started_at')->nullable(); // null = not started yet
            $table->date('completed_at')->nullable(); // null = not done yet
            $table->timestamps();

            $table->unique(['group_id', 'order']);
            $table->index(['group_id', 'started_at', 'completed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('group_level_configs');
    }
};
