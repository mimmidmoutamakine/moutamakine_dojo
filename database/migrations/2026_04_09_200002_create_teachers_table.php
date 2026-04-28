<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('full_name');
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('specialty')->nullable();        // languages they teach
            $table->string('payment_method', 30)->default('cash'); // cash|bank|mobile
            // salary_model: fixed_per_group | percentage_per_student | mixed
            $table->string('salary_model', 30)->default('fixed_per_group');
            $table->text('contract_notes')->nullable();
            $table->string('rib')->nullable();              // bank RIB
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teachers');
    }
};
