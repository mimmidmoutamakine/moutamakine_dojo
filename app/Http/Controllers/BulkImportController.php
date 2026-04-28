<?php

namespace App\Http\Controllers;

use App\Models\Teacher;
use App\Models\Group;
use App\Models\Student;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BulkImportController extends Controller
{
    public function index()
    {
        return view('imports.index');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:20480',
        ]);

        $content = file_get_contents($request->file('file')->getRealPath());
        $data    = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
            return back()->withErrors(['file' => 'Le fichier n\'est pas un JSON valide.']);
        }

        $required = ['teachers', 'groups', 'students', 'payments'];
        foreach ($required as $key) {
            if (!isset($data[$key]) || !is_array($data[$key])) {
                return back()->withErrors(['file' => "Clé manquante ou invalide dans le JSON : « {$key} »."]);
            }
        }

        $dryRun  = $request->boolean('dry_run');
        $results = $this->processImport($data, $dryRun);

        return view('imports.index', compact('results', 'dryRun', 'data'));
    }

    private function processImport(array $data, bool $dryRun): array
    {
        $admin = User::where('email', 'admin@moutamakine.ma')->first();

        $results = [
            'teachers' => ['created' => 0, 'updated' => 0, 'errors' => []],
            'groups'   => ['created' => 0, 'updated' => 0, 'errors' => []],
            'students' => ['created' => 0, 'updated' => 0, 'errors' => []],
            'payments' => ['created' => 0, 'skipped' => 0, 'errors' => []],
        ];

        if ($dryRun) {
            $results['_dry_run'] = true;
            return $this->dryRunCount($data, $results);
        }

        DB::transaction(function () use ($data, $admin, &$results) {

            // ── Teachers ────────────────────────────────────────────
            $teachers = [];
            foreach ($data['teachers'] as $t) {
                if (empty($t['full_name'])) continue;
                try {
                    [$model, $created] = $this->updateOrCreateTeacher($t);
                    $teachers[$t['full_name']] = $model;
                    $created ? $results['teachers']['created']++ : $results['teachers']['updated']++;
                } catch (\Throwable $e) {
                    $results['teachers']['errors'][] = $t['full_name'].': '.$e->getMessage();
                }
            }

            // ── Groups ──────────────────────────────────────────────
            $groups = [];
            foreach ($data['groups'] as $g) {
                if (empty($g['code'])) continue;
                try {
                    $teacher  = $teachers[$g['teacher']] ?? null;
                    [$model, $created] = $this->updateOrCreateGroup($g, $teacher);

                    if ($model->packs()->count() === 0 && !empty($g['packs'])) {
                        foreach ($g['packs'] as $pack) {
                            $model->packs()->create($pack);
                        }
                    }

                    $groups[$g['code']] = $model;
                    $created ? $results['groups']['created']++ : $results['groups']['updated']++;
                } catch (\Throwable $e) {
                    $results['groups']['errors'][] = $g['code'].': '.$e->getMessage();
                }
            }

            // ── Students & Payments ─────────────────────────────────
            $paymentsByStudent = [];
            foreach ($data['payments'] as $p) {
                $paymentsByStudent[$p['student_id']][] = $p;
            }

            foreach ($data['students'] as $s) {
                $group = $groups[$s['group_code']] ?? null;
                if (!$group) {
                    $results['students']['errors'][] = ($s['full_name'] ?? '?').': groupe introuvable ('.$s['group_code'].')';
                    continue;
                }

                try {
                    [$student, $created] = $this->updateOrCreateStudent($s, $group);
                    $created ? $results['students']['created']++ : $results['students']['updated']++;

                    foreach ($paymentsByStudent[$s['id']] ?? [] as $p) {
                        if ($student->payments()->where('period_start', $p['period_start'])->exists()) {
                            $results['payments']['skipped']++;
                            continue;
                        }
                        Payment::create([
                            'student_id'   => $student->id,
                            'group_id'     => $group->id,
                            'period_start' => $p['period_start'],
                            'period_end'   => $p['period_end'],
                            'amount_due'   => $p['amount_due'],
                            'amount_paid'  => $p['amount_paid'],
                            'status'       => $p['status'],
                            'due_date'     => $p['due_date'],
                            'method'       => $p['method'] ?? 'cash',
                            'paid_at'      => $p['paid_at'],
                            'recorded_by'  => $admin?->id,
                        ]);
                        $results['payments']['created']++;
                    }
                } catch (\Throwable $e) {
                    $results['students']['errors'][] = ($s['full_name'] ?? '?').': '.$e->getMessage();
                }
            }
        });

        return $results;
    }

    private function updateOrCreateTeacher(array $t): array
    {
        $existing = Teacher::where('full_name', $t['full_name'])->first();
        $fields   = array_filter([
            'specialty'      => $t['specialty']      ?? null,
            'salary_model'   => $t['salary_model']   ?? null,
            'payment_method' => $t['payment_method'] ?? null,
            'is_active'      => $t['is_active']      ?? true,
        ], fn($v) => $v !== null);

        if ($existing) {
            $existing->update($fields);
            return [$existing, false];
        }

        return [Teacher::create(['full_name' => $t['full_name']] + $fields), true];
    }

    private function updateOrCreateGroup(array $g, ?Teacher $teacher): array
    {
        $fields = [
            'language'             => $g['language']             ?? 'DE',
            'level'                => $g['level']                ?? 'A1',
            'type'                 => $g['type']                 ?? 'language',
            'course_name'          => $g['course_name']          ?? '',
            'teacher_id'           => $teacher?->id,
            'status'               => $g['status']               ?? 'active',
            'launch_date'          => $g['launch_date']          ?? null,
            'monthly_price'        => $g['monthly_price']        ?? 0,
            'session_duration_min' => $g['session_duration_min'] ?? 90,
            'planned_threshold'    => $g['planned_threshold']    ?? 6,
        ];

        $existing = Group::where('code', $g['code'])->first();
        if ($existing) {
            $existing->update($fields);
            return [$existing, false];
        }

        return [Group::create(['code' => $g['code']] + $fields), true];
    }

    private function updateOrCreateStudent(array $s, Group $group): array
    {
        $existing = Student::where('full_name', $s['full_name'])
                           ->where('group_id', $group->id)
                           ->first();

        $fields = [
            'phone'       => $s['phone']       ?? null,
            'status'      => $s['status']      ?? 'active',
            'enrolled_at' => $s['enrolled_at'] ?? now()->toDateString(),
        ];

        if ($existing) {
            $existing->update($fields);
            // Purge phantom pending/overdue records auto-generated before the corrected enrolled_at
            $existing->payments()
                ->whereIn('status', ['pending', 'overdue'])
                ->where('amount_paid', 0)
                ->where('period_start', '<', $fields['enrolled_at'])
                ->delete();
            return [$existing, false];
        }

        return [Student::create(['full_name' => $s['full_name'], 'group_id' => $group->id] + $fields), true];
    }

    private function dryRunCount(array $data, array $results): array
    {
        foreach ($data['teachers'] as $t) {
            if (empty($t['full_name'])) continue;
            Teacher::where('full_name', $t['full_name'])->exists()
                ? $results['teachers']['updated']++
                : $results['teachers']['created']++;
        }

        foreach ($data['groups'] as $g) {
            if (empty($g['code'])) continue;
            Group::where('code', $g['code'])->exists()
                ? $results['groups']['updated']++
                : $results['groups']['created']++;
        }

        $paymentsByStudent = [];
        foreach ($data['payments'] as $p) {
            $paymentsByStudent[$p['student_id']][] = $p;
        }

        $groupMap = Group::whereIn('code', array_column($data['groups'], 'code'))
                         ->pluck('id', 'code');

        foreach ($data['students'] as $s) {
            $groupId = $groupMap[$s['group_code']] ?? null;
            if (!$groupId) { $results['students']['skipped']++; continue; }

            $exists = Student::where('full_name', $s['full_name'])->where('group_id', $groupId)->exists();
            $exists ? $results['students']['updated']++ : $results['students']['created']++;

            foreach ($paymentsByStudent[$s['id']] ?? [] as $p) {
                if (!$exists) {
                    $results['payments']['created']++;
                } else {
                    $student = Student::where('full_name', $s['full_name'])->where('group_id', $groupId)->first();
                    $student?->payments()->where('period_start', $p['period_start'])->exists()
                        ? $results['payments']['skipped']++
                        : $results['payments']['created']++;
                }
            }
        }

        return $results;
    }
}
