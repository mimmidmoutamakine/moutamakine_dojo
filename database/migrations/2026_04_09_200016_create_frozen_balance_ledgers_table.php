<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Records frozen balances when student pauses.
        // Tracks consumed portion vs frozen credit.
        Schema::create('frozen_balance_ledgers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            // type: freeze | use | refund | adjustment
            $table->string('type', 20);
            $table->decimal('amount_consumed', 10, 2)->default(0);  // earned/used by center
            $table->decimal('amount_frozen', 10, 2)->default(0);    // credit for student
            $table->decimal('sessions_consumed', 5, 1)->default(0); // e.g., 3 sessions
            $table->date('effective_date');
            $table->text('reason')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('frozen_balance_ledgers');
    }
};
