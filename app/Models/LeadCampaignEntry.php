<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadCampaignEntry extends Model
{
    protected $fillable = [
        'lead_id', 'lead_campaign_id', 'status', 'notes', 'is_auto_added',
    ];

    protected $casts = [
        'is_auto_added' => 'boolean',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(LeadCampaign::class, 'lead_campaign_id');
    }

    /** Update status and record history */
    public function updateStatus(string $newStatus, ?string $note = null): void
    {
        $old = $this->status;
        $this->update(['status' => $newStatus]);

        LeadStatusHistory::create([
            'lead_id'          => $this->lead_id,
            'lead_campaign_id' => $this->lead_campaign_id,
            'from_status'      => $old,
            'to_status'        => $newStatus,
            'changed_by'       => auth()->id(),
            'changed_by_name'  => auth()->user()?->name,
            'note'             => $note,
        ]);
    }
}
