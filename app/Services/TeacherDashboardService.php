<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\DailyJournal;
use App\Models\SchoolEvent;
use App\Models\TeachingClass;
use App\Support\IndonesianDate;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class TeacherDashboardService
{
    public function __construct(
        protected GradeCalculationService $gradeService,
        protected AttendanceJournalSyncService $attendanceService,
    ) {}

    /**
     * Susun ringkasan Dashboard Guru:
     * 1. Jurnal & Absensi yang belum diisi pada tanggal mengajar yang sudah terlewat (maks. 30 hari terakhir).
     * 2. Rata-rata Nilai Akhir (NA) & status Tuntas/Remedial setiap kelas terhadap KKTP.
     *
     * @param  Collection<int, TeachingClass>  $classes
     * @return array<string, mixed>
     */
    public function buildInsights(Collection $classes, ?AcademicYear $academicYear, Carbon $today): array
    {
        if ($classes->isEmpty()) {
            return [
                'missing_summary' => [
                    'total_missing_journals' => 0,
                    'total_missing_attendances' => 0,
                    'total_missing_items' => 0,
                    'affected_classes' => 0,
                ],
                'class_overdue_list' => collect(),
                'class_grade_summaries' => collect(),
                'overall_average' => null,
            ];
        }

        $overdueData = $this->buildOverdueAlerts($classes, $academicYear, $today);
        $gradeData = $this->buildClassGradeSummaries($classes);

        return [
            'missing_summary' => $overdueData['summary'],
            'class_overdue_list' => $overdueData['items'],
            'class_grade_summaries' => $gradeData['summaries'],
            'overall_average' => $gradeData['overall_average'],
        ];
    }

    /**
     * Deteksi tanggal KBM yang sudah lewat (< hari ini) tanpa entri Jurnal / Absensi.
     * Mengecualikan Minggu, hari non-KBM, dan hari libur sekolah (SchoolEvent is_holiday = true).
     *
     * @param  Collection<int, TeachingClass>  $classes
     * @return array{summary: array<string, int>, items: Collection<int, array<string, mixed>>}
     */
    protected function buildOverdueAlerts(Collection $classes, ?AcademicYear $academicYear, Carbon $today): array
    {
        $classIds = $classes->pluck('id')->all();
        $yesterday = $today->copy()->subDay()->startOfDay();
        $windowFloor = $today->copy()->subDays(30)->startOfDay();

        $endBound = ($academicYear?->end_date && $academicYear->end_date->lt($yesterday))
            ? $academicYear->end_date->copy()->startOfDay()
            : $yesterday;

        if ($endBound->lt($windowFloor)) {
            $windowFloor = $endBound->copy()->subDays(30)->startOfDay();
        }

        // Query batch 1: Kalender libur sekolah pada tahun ajaran aktif
        $holidayMap = [];
        if ($academicYear) {
            $events = SchoolEvent::query()
                ->where('academic_year_id', $academicYear->id)
                ->where('is_holiday', true)
                ->get(['event_date', 'event_end_date']);

            foreach ($events as $event) {
                $evStart = $event->event_date->copy()->startOfDay();
                $evEnd = $event->event_end_date
                    ? $event->event_end_date->copy()->startOfDay()
                    : $evStart->copy();

                $cursor = $evStart->copy();
                while ($cursor->lte($evEnd)) {
                    $holidayMap[$cursor->toDateString()] = true;
                    $cursor->addDay();
                }
            }
        }

        // Query batch 2: Seluruh tanggal jurnal per kelas
        $journalDatesByClass = [];
        $earliestByClass = [];
        $journalRows = DailyJournal::query()
            ->whereIn('teaching_class_id', $classIds)
            ->get(['teaching_class_id', 'journal_date']);

        foreach ($journalRows as $jr) {
            $cid = (int) $jr->teaching_class_id;
            $d = Carbon::parse($jr->journal_date)->toDateString();
            $journalDatesByClass[$cid][$d] = true;
            if (! isset($earliestByClass[$cid]) || $d < $earliestByClass[$cid]) {
                $earliestByClass[$cid] = $d;
            }
        }

        // Query batch 3: Seluruh tanggal absensi unik per kelas (murid aktif)
        $activeStudentIdsByClass = [];
        $allActiveStudentIds = [];
        foreach ($classes as $cls) {
            $ids = $cls->activeStudents->pluck('id')->map(static fn ($id): int => (int) $id)->all();
            $activeStudentIdsByClass[(int) $cls->id] = array_flip($ids);
            foreach ($ids as $id) {
                $allActiveStudentIds[$id] = true;
            }
        }

        $attendanceDatesByClass = [];
        if (! empty($allActiveStudentIds)) {
            $attRows = Attendance::query()
                ->whereIn('teaching_class_id', $classIds)
                ->whereIn('class_student_id', array_keys($allActiveStudentIds))
                ->select(['teaching_class_id', 'class_student_id', 'attendance_date'])
                ->distinct()
                ->get();

            foreach ($attRows as $ar) {
                $cid = (int) $ar->teaching_class_id;
                $sid = (int) $ar->class_student_id;
                if (! isset($activeStudentIdsByClass[$cid][$sid])) {
                    continue;
                }
                $d = Carbon::parse($ar->attendance_date)->toDateString();
                $attendanceDatesByClass[$cid][$d] = true;
                if (! isset($earliestByClass[$cid]) || $d < $earliestByClass[$cid]) {
                    $earliestByClass[$cid] = $d;
                }
            }
        }

        $items = collect();
        $totalMissingJournals = 0;
        $totalMissingAttendances = 0;

        foreach ($classes as $cls) {
            $teachingDays = is_array($cls->teaching_days)
                ? array_values(array_unique(array_filter(
                    array_map('intval', $cls->teaching_days),
                    static fn (int $d): bool => $d >= 1 && $d <= 6
                )))
                : [];

            if (empty($teachingDays)) {
                continue;
            }

            $cid = (int) $cls->id;
            $hasActiveStudents = ! empty($activeStudentIdsByClass[$cid]);

            if ($academicYear?->start_date) {
                $rawStart = $academicYear->start_date->copy()->startOfDay();
            } elseif (isset($earliestByClass[$cid])) {
                $rawStart = Carbon::parse($earliestByClass[$cid])->startOfDay();
            } else {
                $rawStart = $today->copy()->startOfMonth()->startOfDay();
            }

            $startBound = $rawStart->lt($windowFloor) ? $windowFloor->copy() : $rawStart->copy();
            if ($startBound->gt($endBound)) {
                continue;
            }

            $missingJournals = [];
            $missingAttendances = [];

            $cursor = $endBound->copy();
            while ($cursor->gte($startBound)) {
                $dateStr = $cursor->toDateString();
                $dayOfWeek = (int) $cursor->dayOfWeek;

                if ($dayOfWeek !== 0 && in_array($dayOfWeek, $teachingDays, true) && ! isset($holidayMap[$dateStr])) {
                    $shortDay = mb_substr(IndonesianDate::DAYS[$dayOfWeek] ?? '', 0, 3);
                    $shortMonth = mb_substr(IndonesianDate::MONTHS[(int) $cursor->month] ?? '', 0, 3);
                    $meta = [
                        'date' => $dateStr,
                        'label' => "{$shortDay}, {$cursor->day} {$shortMonth}",
                        'month' => (int) $cursor->month,
                        'year' => (int) $cursor->year,
                    ];

                    if (! isset($journalDatesByClass[$cid][$dateStr])) {
                        $missingJournals[] = $meta;
                    }

                    if ($hasActiveStudents && ! isset($attendanceDatesByClass[$cid][$dateStr])) {
                        $missingAttendances[] = $meta;
                    }
                }

                $cursor->subDay();
            }

            $jCount = count($missingJournals);
            $aCount = count($missingAttendances);
            if ($jCount === 0 && $aCount === 0) {
                continue;
            }

            $totalMissingJournals += $jCount;
            $totalMissingAttendances += $aCount;

            $items->push([
                'class' => $cls,
                'missing_journals' => $missingJournals,
                'missing_attendances' => $missingAttendances,
                'missing_journal_count' => $jCount,
                'missing_attendance_count' => $aCount,
                'total_missing' => $jCount + $aCount,
            ]);
        }

        $items = $items->sortByDesc('total_missing')->values();

        return [
            'summary' => [
                'total_missing_journals' => $totalMissingJournals,
                'total_missing_attendances' => $totalMissingAttendances,
                'total_missing_items' => $totalMissingJournals + $totalMissingAttendances,
                'affected_classes' => $items->count(),
            ],
            'items' => $items,
        ];
    }

    /**
     * Hitung rata-rata Nilai Akhir (NA) & status Tuntas/Remedial setiap kelas menggunakan GradeCalculationService.
     *
     * @param  Collection<int, TeachingClass>  $classes
     * @return array{summaries: Collection<int, array<string, mixed>>, overall_average: ?float}
     */
    protected function buildClassGradeSummaries(Collection $classes): array
    {
        $summaries = collect();
        $gradedAverages = [];

        foreach ($classes as $cls) {
            $gradebook = $this->gradeService->buildGradebookData($cls, $this->attendanceService);
            $rows = $gradebook['rows'] ?? [];
            $studentCount = count($rows);

            $hasScores = false;
            foreach ($rows as $row) {
                if ($row['attendance_score'] !== null || $row['sts_score'] !== null || $row['sas_score'] !== null) {
                    $hasScores = true;
                    break;
                }
                foreach (($row['dynamic_scores'] ?? []) as $val) {
                    if ($val !== null && $val !== '') {
                        $hasScores = true;
                        break 2;
                    }
                }
            }

            $classAverage = $hasScores ? (float) ($gradebook['stats']['class_average'] ?? 0.0) : null;
            if ($classAverage !== null) {
                $gradedAverages[] = $classAverage;
            }

            $tuntasCount = (int) ($gradebook['stats']['tuntas_count'] ?? 0);
            $remedialCount = (int) ($gradebook['stats']['remedial_count'] ?? 0);
            $tuntasPct = ($hasScores && $studentCount > 0)
                ? round(($tuntasCount / $studentCount) * 100, 1)
                : 0.0;

            $summaries->push([
                'class' => $cls,
                'student_count' => $studentCount,
                'kktp' => (float) ($gradebook['kktp'] ?? $cls->effective_kktp),
                'class_average' => $classAverage,
                'tuntas_count' => $tuntasCount,
                'remedial_count' => $remedialCount,
                'tuntas_pct' => $tuntasPct,
                'has_scores' => $hasScores,
                'precision' => (int) ($gradebook['precision'] ?? 2),
            ]);
        }

        $overallAverage = ! empty($gradedAverages)
            ? round(array_sum($gradedAverages) / count($gradedAverages), 2)
            : null;

        return [
            'summaries' => $summaries,
            'overall_average' => $overallAverage,
        ];
    }
}
