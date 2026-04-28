<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherSalaryExclusion extends Model
{
    protected $fillable = ['teacher_id', 'group_id', 'student_id', 'reason'];

    public function teacher(): BelongsTo { return $this->belongsTo(Teacher::class); }
    public function group(): BelongsTo   { return $this->belongsTo(Group::class); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
}
