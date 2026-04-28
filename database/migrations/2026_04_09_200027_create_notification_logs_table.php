<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            // channel: whatsapp | sms | email | internal
            $table->string('channel', 20)->default('whatsapp');
            // type: payment_due | payment_overdue | lead_followup | intro_reminder | purchase_reminder
            $table->string('type', 40);
            $table->string('recipient_name');
            $table->string('recipient_phone', 30)->nullable();
            $table->text('message');
            $table->string('notifiable_type')->nullable();
            $table->unsignedBigInteger('notifiable_id')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['notifiable_type', 'notifiable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};
