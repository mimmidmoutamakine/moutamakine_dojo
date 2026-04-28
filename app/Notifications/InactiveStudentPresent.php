<?php

namespace App\Notifications;

use App\Models\Student;
use App\Models\GroupSession;
use Illuminate\Notifications\Notification;

class InactiveStudentPresent extends Notification
{
    public function __construct(
        public Student      $student,
        public GroupSession $session,
        public string       $attendanceStatus,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $statusLabel = match($this->attendanceStatus) {
            'present' => 'présent(e)',
            'late'    => 'en retard',
            'excused' => 'excusé(e)',
            default   => $this->attendanceStatus,
        };

        $studentStatusLabel = match($this->student->status) {
            'paused'  => 'en pause',
            'dropped' => 'abandon',
            default   => $this->student->status,
        };

        return [
            'type'              => 'inactive_student_present',
            'message'           => $this->student->full_name
                                   . ' (' . $studentStatusLabel . ') était '
                                   . $statusLabel . ' — ' . $this->session->group?->code,
            'student_id'        => $this->student->id,
            'student_name'      => $this->student->full_name,
            'student_status'    => $this->student->status,
            'attendance_status' => $this->attendanceStatus,
            'session_id'        => $this->session->id,
            'group_code'        => $this->session->group?->code,
            'session_date'      => $this->session->scheduled_at->format('d/m/Y'),
        ];
    }
}
