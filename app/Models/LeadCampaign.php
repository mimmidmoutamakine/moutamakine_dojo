<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeadCampaign extends Model
{
    protected $fillable = [
        'group_id', 'name', 'status', 'started_at', 'closed_at', 'notes',
    ];

    protected $casts = [
        'started_at' => 'date',
        'closed_at'  => 'date',
    ];

    const STATUS_OPEN     = 'open';
    const STATUS_ACTIVE   = 'active';
    const STATUS_CLOSED   = 'closed';
    const STATUS_ARCHIVED = 'archived';

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(LeadCampaignEntry::class);
    }

    public function leads()
    {
        return $this->hasManyThrough(Lead::class, LeadCampaignEntry::class, 'lead_campaign_id', 'id', 'id', 'lead_id');
    }

    /**
     * When a new campaign is launched, auto-pull leads from previous campaigns
     * for the same language that had warm statuses (confirmed, introsession, neugierig)
     * and did NOT convert.
     */
    public function autoAddWarmLeads(): int
    {
        $group = $this->group;

        // Find campaigns for same language groups that are closed/archived
        $warmStatuses = [Lead::STATUS_CONFIRMED, Lead::STATUS_INTROSESSION, Lead::STATUS_NEUGIERIG];

        $warmLeadIds = LeadCampaignEntry::whereIn('status', $warmStatuses)
            ->whereHas('campaign.group', fn($q) => $q->where('language', $group->language))
            ->where('lead_campaign_id', '!=', $this->id)
            ->pluck('lead_id')
            ->unique();

        // Only leads NOT converted
        $leadsToAdd = Lead::whereIn('id', $warmLeadIds)
            ->where('is_converted', false)
            ->whereNotIn('id', $this->entries()->pluck('lead_id'))
            ->get();

        foreach ($leadsToAdd as $lead) {
            LeadCampaignEntry::create([
                'lead_id'          => $lead->id,
                'lead_campaign_id' => $this->id,
                'status'           => Lead::STATUS_CONTACT,
                'is_auto_added'    => true,
            ]);
        }

        return $leadsToAdd->count();
    }
}
