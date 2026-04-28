<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('groups', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();         // DE125, FR226…
            $table->string('language', 10);               // DE, FR, EN…
            $table->string('level', 20)->nullable();      // A1, A2, B1…
            $table->foreignId('formation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            // status: future | intro | active | paused | completed | cancelled
            $table->string('status', 20)->default('future');
            $table->date('launch_date')->nullable();      // official first session date
            $table->date('end_date')->nullable();
            $table->unsignedInteger('planned_threshold')->default(6); // min students to launch
            // Schedule (flexible, stored as JSON)
            $table->json('schedule')->nullable();         // [{day:'Mon',time:'18:00'}]
            $table->unsignedInteger('session_duration_min')->default(90);
            $table->decimal('monthly_price', 10, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('groups');
    }
};
