<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_item_id')->constrained()->cascadeOnDelete();
            // type: restock | sale | adjustment | return | loss
            $table->string('type', 20);
            $table->integer('quantity_change');   // positive = in, negative = out
            $table->unsignedInteger('quantity_after');
            $table->decimal('unit_price', 10, 2)->nullable();
            $table->string('reference_type')->nullable(); // purchase | manual
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
