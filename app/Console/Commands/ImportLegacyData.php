<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\Teacher;
use App\Models\Group;
use App\Models\GroupLevelConfig;
use App\Models\Student;
use App\Models\Payment;
use App\Models\LeadCampaign;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ImportLegacyData extends Command
{
    protected $signature   = 'import:legacy {file : Path to the .xlsx file} {--dry-run : Preview without writing to DB}';
    protected $description = 'Import teachers, groups, students and payments from the legacy Excel file';

    // Month name → [year, month number]
    // Academic year: Sep 2025 → Aug 2026
    const MONTH_MAP = [
        'Sep' => [2025, 9],
        'Oct' => [2025, 10],
        'Nov' => [2025, 11],
        'Dec' => [2025, 12],
        'Jan' => [2026, 1],
        'Feb' => [2026, 2],
        'Mar' => [2026, 3],
        'Apr' => [2026, 4],
        'May' => [2026, 5],
        'Jun' => [2026, 6],
        'Jul' => [2026, 7],
        'Aug' => [2026, 8],
    ];

    // Map course labels to language codes
    const LANG_MAP = [
        'deutsch'  => 'de',
        'deutsche' => 'de',
        'de'       => 'de',
        'french'   => 'fr',
        'français' => 'fr',
        'fr'       => 'fr',
        'anglais'  => 'en',
        'english'  => 'en',
        'en'       => 'en',
    ];

    public function handle(): int
    {
        $file   = $this->argument('file');
        $dryRun = $this->option('dry-run');

        if (!file_exists($file)) {
            $this->error("File not found: $file");
            return 1;
        }

        $this->info("Loading spreadsheet…");
        $reader = IOFactory::createReaderForFile($file);
        $reader->setReadDataOnly(true); // use cached values, skip formula recalculation
        $spreadsheet = $reader->load($file);
        $ws          = $spreadsheet->getSheetByName('🎓 Suivi des Étudiants & cours');

        if (!$ws) {
            $this->error("Sheet '🎓 Suivi des Étudiants & cours' not found.");
            return 1;
        }

        // ── Parse rows ──────────────────────────────────────────────────────
        // false = don't recalculate formulas, use stored values
        $rows = $ws->toArray(null, false, false, false); // 0-indexed

        // Find header row (contains 'Nom et Prénom')
        $headerIdx = null;
        foreach ($rows as $i => $row) {
            if (in_array('Nom et Prénom', $row)) {
                $headerIdx = $i;
                break;
            }
        }

        if ($headerIdx === null) {
            $this->error("Could not find header row.");
            return 1;
        }

        $header = $rows[$headerIdx];

        // Build first-occurrence column map (handles duplicate names like Groupe/Frais/Prof)
        $firstOccurrence = [];
        foreach ($header as $ci => $cell) {
            $key = strval($cell ?? '');
            if ($key !== '' && !isset($firstOccurrence[$key])) {
                $firstOccurrence[$key] = $ci;
            }
        }

        // Column indices — all point to first occurrence of each label
        $COL = [
            'quit'      => $firstOccurrence['Quité']              ?? -1,
            'phone'     => $firstOccurrence['Téléphone']          ?? -1,
            'name'      => $firstOccurrence['Nom et Prénom']      ?? -1,
            'level'     => $firstOccurrence['Niveau']             ?? -1,
            'course1'   => $firstOccurrence['Cours 1']            ?? -1,
            'group1'    => $firstOccurrence['Groupe']             ?? -1,
            'frais1'    => $firstOccurrence['Frais']              ?? -1,
            'prof1'     => $firstOccurrence['Prof']               ?? -1,
            'start1'    => $firstOccurrence['Date de début ']     ?? -1,
        ];

        // Month columns — Sep appears in the header, followed by Oct…Aug consecutively
        $monthCols  = [];
        $monthNames = array_keys(self::MONTH_MAP);
        $sepIdx     = $firstOccurrence['Sep'] ?? null;
        if ($sepIdx !== null) {
            foreach ($monthNames as $i => $m) {
                $monthCols[$m] = $sepIdx + $i;
            }
        }

        // Skip header + 1 formula row, then filter to rows with a student name
        $dataRows = array_slice($rows, $headerIdx + 2);
        $dataRows = array_filter($dataRows, fn($r) => !empty(trim((string)($r[$COL['name']] ?? ''))));

        $this->info(sprintf("Found %d student rows.", count($dataRows)));

        // ── Collect unique groups and teachers from data ─────────────────
        $groupMeta = []; // code => [teacher, course, frais, start_dates[]]

        foreach ($dataRows as $row) {
            $groupCode = trim((string)($row[$COL['group1']] ?? ''));
            $teacher   = trim((string)($row[$COL['prof1']]  ?? ''));
            $course    = trim((string)($row[$COL['course1']] ?? ''));
            $frais     = $this->num($row[$COL['frais1']] ?? null);
            $startRaw  = $row[$COL['start1']] ?? null;

            if (!$groupCode || !$teacher) continue;

            if (!isset($groupMeta[$groupCode])) {
                $groupMeta[$groupCode] = [
                    'teacher'    => $teacher,
                    'course'     => $course,
                    'frais'      => $frais,
                    'starts'     => [],
                ];
            }

            if ($startRaw) {
                $groupMeta[$groupCode]['starts'][] = $startRaw;
            }

            // Track price changes (take the max as the current price)
            if ($frais && $frais > $groupMeta[$groupCode]['frais']) {
                $groupMeta[$groupCode]['frais'] = $frais;
            }
        }

        $this->info(sprintf("Unique groups: %s", implode(', ', array_keys($groupMeta))));

        if ($dryRun) {
            $this->warn("[DRY RUN] No data will be written.");
        }

        // ── Import ──────────────────────────────────────────────────────────
        DB::beginTransaction();
        try {
            // 1. Teachers
            $this->info("\n[1/4] Importing teachers…");
            $teacherMap = []; // full_name => Teacher

            $uniqueTeachers = array_unique(array_column($groupMeta, 'teacher'));
            foreach ($uniqueTeachers as $name) {
                if (empty($name)) continue;

                $teacher = Teacher::firstOrCreate(
                    ['full_name' => $name],
                    ['is_active' => true, 'specialty' => 'Langues']
                );
                $teacherMap[$name] = $teacher;
                $this->line("  Teacher: $name (id={$teacher->id})");
            }

            // 2. Groups
            $this->info("\n[2/4] Importing groups…");
            $groupMap = []; // code => Group

            foreach ($groupMeta as $code => $meta) {
                $langRaw  = strtolower(trim($meta['course']));
                $language = self::LANG_MAP[$langRaw] ?? 'de';
                $teacher  = $teacherMap[$meta['teacher']] ?? null;
                $frais    = $meta['frais'] ?: 500;

                // Determine launch date: earliest start date from students
                $launchDate = null;
                if (!empty($meta['starts'])) {
                    $parsed = array_filter(array_map(fn($d) => $this->parseDate($d), $meta['starts']));
                    if ($parsed) {
                        sort($parsed);
                        $launchDate = $parsed[0];
                    }
                }

                // Infer level from group code pattern (DE125 → A1 from student data, or generic)
                // We'll use the most common student level in this group
                $group = Group::firstOrCreate(
                    ['code' => $code],
                    [
                        'type'          => 'language',
                        'language'      => $language,
                        'teacher_id'    => $teacher?->id,
                        'status'        => 'active',
                        'monthly_price' => $frais,
                        'launch_date'   => $launchDate,
                        'level'         => 'A1',
                        'level_months'  => 6,
                    ]
                );

                // Create level config if none exists
                if ($group->levelConfigs()->count() === 0) {
                    $group->levelConfigs()->create([
                        'level'         => $group->level ?? 'A1',
                        'order'         => 0,
                        'months'        => 6,
                        'monthly_price' => $frais,
                        'started_at'    => $launchDate ?? now(),
                    ]);
                }

                // Create campaign if none exists
                if (!$group->campaign) {
                    LeadCampaign::create([
                        'group_id' => $group->id,
                        'name'     => 'Campagne '.$code,
                        'status'   => 'open',
                    ]);
                }

                $groupMap[$code] = $group;
                $this->line("  Group: $code — $language — {$meta['teacher']} — {$frais} MAD/mois");
            }

            // 3. Students
            $this->info("\n[3/4] Importing students…");
            $studentCount  = 0;
            $skippedCount  = 0;

            $studentMap = []; // row key => Student (for payment step)

            foreach ($dataRows as $idx => $row) {
                $name      = trim((string)($row[$COL['name']] ?? ''));
                $phone     = $this->cleanPhone($row[$COL['phone']] ?? null);
                $level     = trim((string)($row[$COL['level']] ?? ''));
                $groupCode = trim((string)($row[$COL['group1']] ?? ''));
                $quit      = (bool)($row[$COL['quit']] ?? false);
                $startRaw  = $row[$COL['start1']] ?? null;
                $enrolledAt = $this->parseDate($startRaw);

                if (empty($name) || empty($groupCode)) {
                    $skippedCount++;
                    continue;
                }

                $group = $groupMap[$groupCode] ?? null;
                if (!$group) {
                    $skippedCount++;
                    continue;
                }

                $status = $quit ? 'dropped' : 'active';

                // Check for existing student by phone (avoid duplicates)
                $student = null;
                if ($phone) {
                    $student = Student::where('phone', $phone)->first();
                }
                if (!$student) {
                    $student = Student::where('full_name', $name)
                        ->where('group_id', $group->id)
                        ->first();
                }

                if (!$student) {
                    $student = Student::create([
                        'full_name'   => $name,
                        'phone'       => $phone,
                        'group_id'    => $group->id,
                        'status'      => $status,
                        'enrolled_at' => $enrolledAt,
                        'notes'       => $level ? "Niveau: $level" : null,
                    ]);
                    $studentCount++;
                    $this->line("  ✓ $name ($groupCode) [$status]");
                } else {
                    $skippedCount++;
                    $this->line("  ~ $name — already exists, skipped");
                }

                $studentMap[$idx] = ['student' => $student, 'row' => $row, 'group' => $group];
            }

            $this->info("  Imported: $studentCount | Skipped: $skippedCount");

            // 4. Payments
            $this->info("\n[4/4] Importing payments…");
            $payCount = 0;

            if (empty($monthCols)) {
                $this->warn("  Month columns not found — skipping payments.");
            } else {
                foreach ($studentMap as ['student' => $student, 'row' => $row, 'group' => $group]) {
                    foreach ($monthCols as $monthName => $colIdx) {
                        $raw = $row[$colIdx] ?? null;
                        $amount = $this->num($raw);

                        if (!$amount || $amount <= 0) continue;

                        [$year, $month] = self::MONTH_MAP[$monthName];
                        $periodStart = Carbon::create($year, $month, 1)->toDateString();
                        $periodEnd   = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();

                        // Skip if payment already exists for this student/period
                        $exists = Payment::where('student_id', $student->id)
                            ->where('period_start', $periodStart)
                            ->exists();
                        if ($exists) continue;

                        $amountDue = $group->monthly_price ?: 500;
                        $status    = $amount >= $amountDue ? 'paid' : 'partial';

                        Payment::create([
                            'student_id'   => $student->id,
                            'group_id'     => $group->id,
                            'period_start' => $periodStart,
                            'period_end'   => $periodEnd,
                            'amount_due'   => $amountDue,
                            'amount_paid'  => $amount,
                            'status'       => $status,
                            'due_date'     => $periodStart,
                            'paid_at'      => $periodEnd, // best approximation
                            'method'       => 'cash',
                            'notes'        => 'Importé depuis fichier Excel legacy',
                        ]);
                        $payCount++;
                    }
                }
            }

            $this->info("  Payments imported: $payCount");

            if ($dryRun) {
                DB::rollBack();
                $this->warn("\n[DRY RUN] Transaction rolled back — nothing saved.");
            } else {
                DB::commit();
                $this->info("\n✅ Import complete.");
                $this->table(
                    ['Entity', 'Count'],
                    [
                        ['Teachers', count($teacherMap)],
                        ['Groups',   count($groupMap)],
                        ['Students', $studentCount],
                        ['Payments', $payCount],
                    ]
                );
            }

        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error("Import failed: " . $e->getMessage());
            $this->error($e->getTraceAsString());
            return 1;
        }

        return 0;
    }

    private function col(array $colIndex, string $name): int
    {
        // Return first match (some column names repeat like 'Groupe', 'Frais', 'Prof')
        foreach ($colIndex as $k => $v) {
            if (strval($k) === $name) return $v;
        }
        return -1;
    }

    private function num(mixed $val): float
    {
        if ($val === null || $val === '' || (is_string($val) && trim($val) === '')) return 0.0;
        if (is_numeric($val)) return (float)$val;
        return 0.0;
    }

    private function cleanPhone(mixed $val): ?string
    {
        if ($val === null || $val === '') return null;
        $str = trim((string)(int)$val); // Excel stores as float like 655529769.0
        if (strlen($str) < 8) return null;
        // Moroccan: ensure leading 0
        if (strlen($str) === 9 && ($str[0] === '6' || $str[0] === '7')) {
            $str = '0' . $str;
        }
        return $str;
    }

    private function parseDate(mixed $val): ?string
    {
        if ($val === null || $val === '') return null;
        try {
            if ($val instanceof \DateTimeInterface) {
                return Carbon::instance($val)->toDateString();
            }
            if (is_numeric($val)) {
                // Excel serial date
                return Carbon::createFromTimestamp(($val - 25569) * 86400)->toDateString();
            }
            return Carbon::parse($val)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
