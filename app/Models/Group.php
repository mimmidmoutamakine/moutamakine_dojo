<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Group extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code', 'type', 'course_name', 'language', 'level', 'level_months',
        'formation_id', 'teacher_id', 'classroom_id', 'status', 'launch_date', 'end_date',
        'planned_threshold', 'schedule', 'session_duration_min', 'monthly_price', 'notes',
    ];

    protected $casts = [
        'schedule'      => 'array',
        'launch_date'   => 'date',
        'end_date'      => 'date',
        'monthly_price' => 'decimal:2',
    ];

    // Statuses
    const STATUS_FUTURE    = 'future';
    const STATUS_INTRO     = 'intro';
    const STATUS_ACTIVE    = 'active';
    const STATUS_PAUSED    = 'paused';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    /** Flag image HTML for a language code (uses flagcdn.com) */
    public static function langFlag(string $lang): string
    {
        $code = match(strtoupper($lang)) {
            'DE' => 'de',
            'FR' => 'fr',
            'EN' => 'gb',
            'AR' => 'ma',
            'ES' => 'es',
            'IT' => 'it',
            default => null,
        };

        if (!$code) {
            return '<span class="text-xs text-gray-400">🌐</span>';
        }

        return '<img src="https://flagcdn.com/20x15/' . $code . '.png" '
             . 'srcset="https://flagcdn.com/40x30/' . $code . '.png 2x" '
             . 'width="20" height="15" alt="' . e(strtoupper($lang)) . '" '
             . 'class="inline-block rounded-sm shadow-sm" style="vertical-align:middle;">';
    }

    /** Tailwind color name for a CEFR level */
    public static function levelColor(string $level): string
    {
        return match(strtoupper(substr(trim($level), 0, 2))) {
            'A1' => 'emerald',
            'A2' => 'teal',
            'B1' => 'blue',
            'B2' => 'indigo',
            'C1' => 'purple',
            'C2' => 'rose',
            default => 'gray',
        };
    }

    /** Human-readable display name for the group type/language (plain text, no HTML) */
    public function getDisplayTitleAttribute(): string
    {
        if ($this->type === 'misc') {
            return $this->course_name ?? $this->code;
        }
        return trim(($this->language ?? '') . ' — ' . ($this->level ?? ''), ' —');
    }

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Classroom::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function activeStudents(): HasMany
    {
        return $this->hasMany(Student::class)->where('status', 'active');
    }

    public function packs(): HasMany
    {
        return $this->hasMany(GroupPack::class);
    }

    // ── Level progression ──

    public function levelConfigs(): HasMany
    {
        return $this->hasMany(GroupLevelConfig::class)->orderBy('order');
    }

    /** The level currently in progress (started, not completed) */
    public function getCurrentLevelConfigAttribute(): ?GroupLevelConfig
    {
        return $this->levelConfigs()
            ->whereNotNull('started_at')
            ->whereNull('completed_at')
            ->first();
    }

    /** The next level waiting to start */
    public function getNextLevelConfigAttribute(): ?GroupLevelConfig
    {
        $currentOrder = $this->current_level_config?->order ?? -1;
        return $this->levelConfigs()
            ->whereNull('started_at')
            ->where('order', '>', $currentOrder)
            ->first();
    }

    /** True if current level duration has elapsed and there is a next level */
    public function getShouldAdvanceAttribute(): bool
    {
        return ($this->current_level_config?->due_to_advance ?? false)
            && $this->next_level_config !== null;
    }

    /**
     * Advance to the next level: mark current complete, start next,
     * sync group fields, create a pack for the new level, and
     * generate the first payment for all active students.
     */
    public function advanceLevel(): bool
    {
        $current = $this->current_level_config;
        $next    = $this->next_level_config;

        if (!$next) return false;

        $advanceDate = $current?->expected_end_date ?? \Carbon\Carbon::today();

        // Complete current level
        $current?->update(['completed_at' => $advanceDate]);

        // Start next level
        $next->update(['started_at' => $advanceDate]);

        // Sync group cache fields
        $this->update([
            'level'         => $next->level,
            'monthly_price' => $next->monthly_price,
            'level_months'  => $next->months,
        ]);

        // Create/update pack for new level
        if ($next->pack_price) {
            $this->packs()->updateOrCreate(
                ['label' => 'Pack '.$next->level],
                ['months' => $next->months, 'price' => $next->pack_price, 'is_default' => true]
            );
        }

        // Generate first monthly payment for each active student at new level price
        $this->load('activeStudents');
        foreach ($this->activeStudents as $student) {
            Payment::generateForLevelAdvance($student, $next, $advanceDate);
        }

        return true;
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(GroupSession::class)->orderBy('scheduled_at');
    }

    public function introSessions(): HasMany
    {
        return $this->hasMany(GroupSession::class)->where('type', 'intro')->orderBy('scheduled_at');
    }

    public function regularSessions(): HasMany
    {
        return $this->hasMany(GroupSession::class)->where('type', 'regular')->orderBy('scheduled_at');
    }

    public function breaks(): HasMany
    {
        return $this->hasMany(GroupBreak::class);
    }

    public function campaign(): HasOne
    {
        return $this->hasOne(LeadCampaign::class);
    }

    public function teacherCompensation(): HasOne
    {
        return $this->hasOne(TeacherGroupCompensation::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function calendarEvents(): HasMany
    {
        return $this->hasMany(CalendarEvent::class);
    }

    /** Count of skipped sessions awaiting compensation */
    public function getSkippedSessionsCountAttribute(): int
    {
        return $this->sessions()
            ->where('status', 'skipped')
            ->whereDoesntHave('compensatedBy')
            ->count();
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeByLanguage($query, string $lang)
    {
        return $query->where('language', $lang);
    }

    /** Schedule badge e.g. "Lun/Mer 18h00" */
    public function getScheduleLabelAttribute(): string
    {
        if (!$this->schedule) return '—';
        return collect($this->schedule)
            ->map(fn($s) => ($s['day'] ?? '').' '.($s['time'] ?? ''))
            ->implode(' · ');
    }
}
