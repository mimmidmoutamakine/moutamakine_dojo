<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'full_name', 'phone', 'whatsapp', 'email', 'age_range',
        'language_interest', 'desired_level', 'source', 'notes',
        'is_converted', 'student_id', 'status', 'group_interest_id',
    ];

    protected $casts = [
        'is_converted' => 'boolean',
    ];

    // ── Lead-level status pipeline ──
    const S_NEW       = 'new';
    const S_CONTACTED = 'contacted';
    const S_INTRO     = 'intro';
    const S_CONFIRMED = 'confirmed';
    const S_ENROLLED  = 'enrolled';
    const S_DROPPED   = 'dropped';

    public static function leadStatuses(): array
    {
        return [
            self::S_NEW       => 'Nouveau',
            self::S_CONTACTED => 'Contacté',
            self::S_INTRO     => 'Intro planifiée',
            self::S_CONFIRMED => 'Confirmé',
            self::S_ENROLLED  => 'Inscrit',
            self::S_DROPPED   => 'Abandonné',
        ];
    }

    public static function leadStatusColor(string $status): string
    {
        return match($status) {
            'new'       => 'gray',
            'contacted' => 'blue',
            'intro'     => 'indigo',
            'confirmed' => 'yellow',
            'enrolled'  => 'green',
            'dropped'   => 'red',
            default     => 'gray',
        };
    }

    // ── Campaign-entry status constants (kept for campaign module) ──
    const STATUS_PAID         = 'paid';
    const STATUS_CONFIRMED    = 'confirmed';
    const STATUS_INTROSESSION = 'introsession';
    const STATUS_NEUGIERIG    = 'neugierig';
    const STATUS_CONTACT      = 'contact';
    const STATUS_ANNULE       = 'annule';
    const STATUS_PHONEISSUES  = 'phoneissues';
    const STATUS_MISC         = 'misc';

    public static function allStatuses(): array
    {
        return [
            self::STATUS_PAID,
            self::STATUS_CONFIRMED,
            self::STATUS_INTROSESSION,
            self::STATUS_NEUGIERIG,
            self::STATUS_CONTACT,
            self::STATUS_ANNULE,
            self::STATUS_PHONEISSUES,
            self::STATUS_MISC,
        ];
    }

    public static function statusColor(string $status): string
    {
        return match($status) {
            'paid'          => 'green',
            'confirmed'     => 'blue',
            'introsession'  => 'indigo',
            'neugierig'     => 'yellow',
            'contact'       => 'gray',
            'annule'        => 'red',
            'phoneissues'   => 'orange',
            default         => 'gray',
        };
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function groupInterest(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'group_interest_id');
    }

    public function campaignEntries(): HasMany
    {
        return $this->hasMany(LeadCampaignEntry::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(LeadStatusHistory::class)->latest();
    }

    /** Groups this lead has been part of (via campaign entries) */
    public function triedGroups()
    {
        return $this->hasManyThrough(
            Group::class,
            LeadCampaignEntry::class,
            'lead_id',       // FK on lead_campaign_entries
            'id',            // FK on groups
            'id',            // local key on leads
            'lead_campaign_id' // local key on lead_campaign_entries -> need campaign -> group
        );
    }

    /** WhatsApp phone: prefer whatsapp field, fallback to phone */
    public function getWhatsappNumberAttribute(): string
    {
        $num = $this->whatsapp ?: $this->phone;
        // Normalize Moroccan numbers: 06/07 -> +2126/+2127
        $num = preg_replace('/\s+/', '', $num);
        if (str_starts_with($num, '0')) {
            $num = '+212'.substr($num, 1);
        }
        return $num;
    }

    public function scopeNotConverted($query)
    {
        return $query->where('is_converted', false);
    }
}
