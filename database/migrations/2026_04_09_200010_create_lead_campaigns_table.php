<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One campaign per group (created when group is created/launched)
        Schema::create('lead_campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            // status: open | active | closed | archived
            $table->string('status', 20)->default('open');
            $table->date('started_at')->nullable();
            $table->date('closed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Pivot: leads can be in multiple campaigns (old leads resurface in new campaigns)
        Schema::create('lead_campaign_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lead_campaign_id')->constrained()->cascadeOnDelete();
            // status for this specific campaign entry
            // paid | confirmed | introsession | neugierig | contact | annule | phoneissues | misc
            $table->string('status', 30)->default('contact');
            $table->text('notes')->nullable();
            $table->boolean('is_auto_added')->default(false); // auto-added from prior campaign
            $table->timestamps();

            $table->unique(['lead_id', 'lead_campaign_id']);
            $table->index(['status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_campaign_entries');
        Schema::dropIfExists('lead_campaigns');
    }
};
