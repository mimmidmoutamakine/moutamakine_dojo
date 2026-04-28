<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // category: book | supplies | printed | service | misc
            $table->string('category', 30)->default('misc');
            $table->string('type', 30)->nullable();       // sub-type if needed
            $table->string('code', 50)->nullable()->unique(); // barcode/internal code
            $table->decimal('unit_price', 10, 2)->default(0);
            $table->unsignedInteger('quantity')->default(0);
            $table->unsignedInteger('low_stock_threshold')->default(3);
            $table->string('supplier')->nullable();
            // For books
            $table->string('book_language', 10)->nullable();
            $table->string('book_level', 20)->nullable();
            $table->string('book_author')->nullable();
            $table->string('book_publisher')->nullable();
            $table->foreignId('formation_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_items');
    }
};
