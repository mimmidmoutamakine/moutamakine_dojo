<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Teacher;
use App\Models\Group;
use App\Models\Student;
use App\Models\Payment;
use App\Models\Classroom;
use App\Models\User;

class JsonDataSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/seed_data.json');

        if (!file_exists($path)) {
            $this->command->error('seed_data.json not found at ' . $path);
            $this->command->info('Upload your seed_data.json file there and re-run.');
            return;
        }

        $data  = json_decode(file_get_contents($path), true);
        $admin = User::first();

        // ── Classrooms ───────────────────────────────────────────────────────
        foreach ($data['classrooms'] ?? [] as $c) {
            Classroom::firstOrCreate(['name' => $c['name']], [
                'capacity'   => $c['capacity'],
                'is_active'  => $c['is_active'],
                'is_default' => $c['is_default'],
            ]);
        }

        // ── Teachers ─────────────────────────────────────────────────────────
        $teachers = [];
        foreach ($data['teachers'] as $t) {
            $teachers[$t['full_name']] = Teacher::updateOrCreate(
                ['full_name' => $t['full_name']],
                [
                    'phone'          => $t['phone'],
                    'email'          => $t['email'],
                    'specialty'      => $t['specialty'],
                    'salary_model'   => $t['salary_model'],
                    'payment_method' => $t['payment_method'],
                    'is_active'      => $t['is_active'],
                    'notes'          => $t['notes'],
                ]
            );
        }

        // ── Groups ───────────────────────────────────────────────────────────
        $groups = [];
        foreach ($data['groups'] as $g) {
            $group = Group::updateOrCreate(
                ['code' => $g['code']],
                [
                    'language'             => $g['language'],
                    'level'                => $g['level'],
                    'type'                 => $g['type'],
                    'course_name'          => $g['course_name'],
                    'teacher_id'           => $teachers[$g['teacher']]?->id ?? null,
                    'status'               => $g['status'],
                    'launch_date'          => $g['launch_date'],
                    'monthly_price'        => $g['monthly_price'],
                    'session_duration_min' => $g['session_duration_min'],
                    'planned_threshold'    => $g['planned_threshold'],
                ]
            );

            if ($group->packs()->count() === 0) {
                foreach ($g['packs'] ?? [] as $pack) {
                    $group->packs()->create($pack);
                }
            }

            foreach ($g['level_configs'] ?? [] as $lc) {
                $group->levelConfigs()->updateOrCreate(
                    ['order' => $lc['order']],
                    [
                        'level_label'  => $lc['level_label'],
                        'months'       => $lc['months'],
                        'delay_days'   => $lc['delay_days'],
                        'started_at'   => $lc['started_at'],
                        'completed_at' => $lc['completed_at'],
                    ]
                );
            }

            $groups[$g['code']] = $group;
        }

        // ── Students & Payments ──────────────────────────────────────────────
        $paymentsByStudent = [];
        foreach ($data['payments'] as $p) {
            $paymentsByStudent[$p['student_id']][] = $p;
        }

        foreach ($data['students'] as $s) {
            $group   = $groups[$s['group_code']] ?? null;
            $student = Student::firstOrCreate(
                ['full_name' => $s['full_name'], 'group_id' => $group?->id],
                [
                    'phone'       => $s['phone'],
                    'whatsapp'    => $s['whatsapp'],
                    'email'       => $s['email'],
                    'age_range'   => $s['age_range'],
                    'birth_date'  => $s['birth_date'],
                    'address'     => $s['address'],
                    'status'      => $s['status'],
                    'enrolled_at' => $s['enrolled_at'],
                    'notes'       => $s['notes'],
                ]
            );

            foreach ($paymentsByStudent[$s['id']] ?? [] as $p) {
                if ($student->payments()->where('period_start', $p['period_start'])->doesntExist()) {
                    Payment::create([
                        'student_id'   => $student->id,
                        'group_id'     => $group?->id,
                        'period_start' => $p['period_start'],
                        'period_end'   => $p['period_end'],
                        'amount_due'   => $p['amount_due'],
                        'amount_paid'  => $p['amount_paid'],
                        'status'       => $p['status'],
                        'due_date'     => $p['due_date'],
                        'method'       => $p['method'],
                        'paid_at'      => $p['paid_at'],
                        'recorded_by'  => $admin?->id,
                    ]);
                }
            }
        }

        $s = $data['meta']['stats'];
        $this->command->info('✓ Seeded from seed_data.json:');
        $this->command->info("  {$s['classrooms']} classrooms");
        $this->command->info("  {$s['teachers']} teachers, {$s['groups']} groups");
        $this->command->info("  {$s['students']} students ({$s['active_students']} active)");
        $this->command->info("  {$s['payments']} payment records");
    }
}
