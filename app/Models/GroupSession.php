<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Carbon\Carbon;

class GroupSession extends Model
{
    protected $fillable = [
        'group_id', 'type', 'scheduled_at', 'conducted_at',
        'status', 'duration_min', 'topic', 'notes', 'compensates_session_id', 'classroom_id',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'conducted_at' => 'datetime',
    ];

    const TYPE_INTRO        = 'intro';
    const TYPE_REGULAR      = 'regular';
    const TYPE_COMPENSATION = 'compensation';
    const TYPE_MAKEUP       = 'makeup';

    const STATUS_SCHEDULED  = 'scheduled';
    const STATUS_CONDUCTED  = 'conducted';
    const STATUS_CANCELLED  = 'cancelled';
    const STATUS_SKIPPED    = 'skipped';

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Classroom::class);
    }

    /**
     * The classroom actually used for this session:
     * session-level override first, then group default.
     */
    public function getEffectiveClassroomAttribute(): ?\App\Models\Classroom
    {
        return $this->classroom ?? $this->group?->classroom;
    }

    public function getEffectiveClassroomIdAttribute(): ?int
    {
        return $this->classroom_id ?? $this->group?->classroom_id;
    }

    public function compensatesSession(): BelongsTo
    {
        return $this->belongsTo(GroupSession::class, 'compensates_session_id');
    }

    /** The compensation session for this skipped session */
    public function compensatedBy(): HasOne
    {
        return $this->hasOne(GroupSession::class, 'compensates_session_id');
    }

    public function studentAttendances(): HasMany
    {
        return $this->hasMany(StudentAttendance::class);
    }

    public function teacherAttendance(): HasOne
    {
        return $this->hasOne(TeacherAttendance::class);
    }

    public function calendarEvent(): HasOne
    {
        return $this->hasOne(CalendarEvent::class);
    }

    /**
     * Auto-mark past scheduled sessions as conducted.
     * A session is "past" when its scheduled end time has passed.
     * Returns the number of sessions updated.
     */
    public static function autoConductPast(): int
    {
        return self::where('status', 'scheduled')
            ->where(function ($q) {
                // Use scheduled_at + duration as end time; default 90 min if no duration stored
                $q->whereRaw('DATE_ADD(scheduled_at, INTERVAL COALESCE(duration_min, 90) MINUTE) < NOW()');
            })
            ->update(['status' => 'conducted', 'conducted_at' => now()]);
    }

    /**
     * Generate sessions for a group within a date range based on its schedule JSON.
     * Skips any slot that already has a session. Returns the count created.
     */
    public static function generateFromSchedule(Group $group, \Carbon\Carbon $from, \Carbon\Carbon $until): int
    {
        if (empty($group->schedule)) return 0;

        // Carbon dayOfWeek: 0=Sun, 1=Mon … 6=Sat
        $dayIndexMap = ['Sun'=>0,'Mon'=>1,'Tue'=>2,'Wed'=>3,'Thu'=>4,'Fri'=>5,'Sat'=>6];

        // Pre-load existing scheduled_at values to avoid per-slot exists() queries
        $existing = self::where('group_id', $group->id)
            ->whereBetween('scheduled_at', [$from, $until->copy()->endOfDay()])
            ->pluck('scheduled_at')
            ->map(fn($dt) => \Carbon\Carbon::parse($dt)->format('Y-m-d H:i'))
            ->flip();

        $count  = 0;
        $cursor = $from->copy()->startOfDay();

        while ($cursor->lte($until)) {
            $dayName = array_search($cursor->dayOfWeek, $dayIndexMap);
            foreach ($group->schedule as $slot) {
                if (($slot['day'] ?? '') !== $dayName) continue;
                [$hour, $minute] = explode(':', $slot['time']);
                $scheduledAt = $cursor->copy()->setHour((int)$hour)->setMinute((int)$minute)->setSecond(0);
                $key = $scheduledAt->format('Y-m-d H:i');
                if (isset($existing[$key])) continue;

                // Use endTime from schedule slot for accurate duration
                $durationMin = $group->session_duration_min ?? 90;
                if (!empty($slot['endTime'])) {
                    [$eh, $em] = explode(':', $slot['endTime']);
                    $endMins   = (int)$eh * 60 + (int)$em;
                    $startMins = (int)$hour * 60 + (int)$minute;
                    if ($endMins > $startMins) $durationMin = $endMins - $startMins;
                }

                self::create([
                    'group_id'     => $group->id,
                    'type'         => 'regular',
                    'scheduled_at' => $scheduledAt,
                    'duration_min' => $durationMin,
                    'status'       => 'scheduled',
                    'classroom_id' => ($slot['classroom_id'] ?? null) ?: null,
                ]);
                $existing[$key] = true;
                $count++;
            }
            $cursor->addDay();
        }

        return $count;
    }
}
