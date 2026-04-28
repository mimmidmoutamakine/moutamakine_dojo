<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('full_name');
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('cin', 20)->nullable();         // Moroccan ID
            $table->string('cnss', 30)->nullable();        // social security
            $table->string('rib', 50)->nullable();         // bank account
            $table->string('address')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('role_title')->nullable();      // "Secretary", "Admin", "Teacher"
            $table->string('contract_type', 30)->nullable(); // CDI, CDD, freelance
            $table->date('hire_date')->nullable();
            $table->date('contract_end')->nullable();
            $table->decimal('base_salary', 10, 2)->nullable();
            // status: active | inactive | on_leave | terminated
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_profiles');
    }
};
