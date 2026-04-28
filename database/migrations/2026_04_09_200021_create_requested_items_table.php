<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Items requested by students that are not in stock yet
        Schema::create('requested_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('item_name');
            $table->unsignedInteger('quantity')->default(1);
            $table->foreignId('stock_item_id')->nullable()->constrained()->nullOnDelete();
            // status: pending | fulfilled | cancelled
            $table->string('status', 20)->default('pending');
            $table->date('requested_at');
            $table->date('fulfilled_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('requested_items');
    }
};
