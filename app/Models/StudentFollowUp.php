<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentFollowUp extends Model
{
    protected $fillable = [
        'student_id', 'group_id', 'created_by', 'type',
        'note', 'resolved_at', 'resolved_by', 'resolution_note',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    const TYPES = [
        'payment_unclear'      => ['label' => 'Paiement flou',         'color' => 'amber',  'emoji' => '💸'],
        'absent_no_reason'     => ['label' => 'Absent sans raison',    'color' => 'orange', 'emoji' => '🚫'],
        'no_communication'     => ['label' => 'Sans nouvelles',        'color' => 'red',    'emoji' => '📵'],
        'considering_leaving'  => ['label' => 'Envisage d\'arrêter',  'color' => 'purple', 'emoji' => '🤔'],
        'financial_difficulty' => ['label' => 'Difficulté financière', 'color' => 'sky',    'emoji' => '💰'],
        'other'                => ['label' => 'Autre',                 'color' => 'gray',   'emoji' => '💬'],
    ];

    // Full static Tailwind class strings so the scanner can find them
    const TYPE_BADGE_CLASSES = [
        'payment_unclear'      => 'bg-amber-100 text-amber-800 border-amber-200',
        'absent_no_reason'     => 'bg-orange-100 text-orange-800 border-orange-200',
        'no_communication'     => 'bg-red-100 text-red-800 border-red-200',
        'considering_leaving'  => 'bg-purple-100 text-purple-800 border-purple-200',
        'financial_difficulty' => 'bg-sky-100 text-sky-800 border-sky-200',
        'other'                => 'bg-gray-100 text-gray-700 border-gray-200',
    ];

    const TYPE_DOT_CLASSES = [
        'payment_unclear'      => 'bg-amber-500',
        'absent_no_reason'     => 'bg-orange-500',
        'no_communication'     => 'bg-red-500',
        'considering_leaving'  => 'bg-purple-500',
        'financial_difficulty' => 'bg-sky-500',
        'other'                => 'bg-gray-400',
    ];

    public function student(): BelongsTo  { return $this->belongsTo(Student::class); }
    public function group(): BelongsTo    { return $this->belongsTo(Group::class); }
    public function creator(): BelongsTo  { return $this->belongsTo(User::class, 'created_by'); }
    public function resolver(): BelongsTo { return $this->belongsTo(User::class, 'resolved_by'); }

    public function scopeOpen($query)     { return $query->whereNull('resolved_at'); }
    public function scopeResolved($query) { return $query->whereNotNull('resolved_at'); }

    public function getIsOpenAttribute(): bool       { return $this->resolved_at === null; }
    public function getTypeConfigAttribute(): array  { return static::TYPES[$this->type] ?? static::TYPES['other']; }
    public function getBadgeClassAttribute(): string { return static::TYPE_BADGE_CLASSES[$this->type] ?? static::TYPE_BADGE_CLASSES['other']; }
    public function getDotClassAttribute(): string   { return static::TYPE_DOT_CLASSES[$this->type] ?? static::TYPE_DOT_CLASSES['other']; }
}
