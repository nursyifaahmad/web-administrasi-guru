<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\SchoolClass;
use Illuminate\Support\Facades\DB;

class SemesterRombelCarryoverService
{
    /**
     * Cari Semester Ganjil pada Tahun Ajaran (year_name) yang sama.
     * Mengembalikan null jika target bukan Semester Genap (sehingga Semester Ganjil baru selalu mulai kosong).
     */
    public function findSourceOddSemester(AcademicYear $target): ?AcademicYear
    {
        if (strcasecmp(trim((string) $target->semester), 'Genap') !== 0) {
            return null;
        }

        $yearName = trim((string) $target->year_name);
        if ($yearName === '') {
            return null;
        }

        return AcademicYear::query()
            ->where('id', '!=', $target->id)
            ->whereRaw('TRIM(year_name) = ?', [$yearName])
            ->whereRaw('LOWER(semester) = ?', ['ganjil'])
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Periksa status kesiapan penyalinan rombel & murid dari Semester Ganjil ke Genap TA yang sama.
     *
     * @return array{
     *     available: bool,
     *     source_year: AcademicYear|null,
     *     source_class_count: int,
     *     source_student_count: int,
     *     missing_class_count: int,
     *     empty_class_count: int,
     *     copyable_student_count: int
     * }
     */
    public function inspectStatus(AcademicYear $target): array
    {
        $source = $this->findSourceOddSemester($target);
        if (! $source) {
            return [
                'available' => false,
                'source_year' => null,
                'source_class_count' => 0,
                'source_student_count' => 0,
                'missing_class_count' => 0,
                'empty_class_count' => 0,
                'copyable_student_count' => 0,
            ];
        }

        $sourceClasses = SchoolClass::query()
            ->withCount('students')
            ->where('academic_year_id', $source->id)
            ->orderBy('name')
            ->get();

        $targetClassesByCode = SchoolClass::query()
            ->withCount('students')
            ->where('academic_year_id', $target->id)
            ->get()
            ->keyBy(static fn (SchoolClass $c): string => SchoolScheduleService::normalizeClassName($c->name));

        $sourceStudentCount = 0;
        $missingClassCount = 0;
        $emptyClassCount = 0;
        $copyableStudentCount = 0;

        foreach ($sourceClasses as $src) {
            $srcCount = (int) $src->students_count;
            $sourceStudentCount += $srcCount;

            $code = SchoolScheduleService::normalizeClassName($src->name);
            $tgt = $targetClassesByCode->get($code);

            if (! $tgt) {
                $missingClassCount++;
                $copyableStudentCount += $srcCount;
            } elseif ((int) $tgt->students_count === 0 && $srcCount > 0) {
                $emptyClassCount++;
                $copyableStudentCount += $srcCount;
            }
        }

        return [
            'available' => ($missingClassCount > 0 || $emptyClassCount > 0),
            'source_year' => $source,
            'source_class_count' => $sourceClasses->count(),
            'source_student_count' => $sourceStudentCount,
            'missing_class_count' => $missingClassCount,
            'empty_class_count' => $emptyClassCount,
            'copyable_student_count' => $copyableStudentCount,
        ];
    }

    /**
     * Salin rombel & seluruh peserta didik dari Semester Ganjil ke Genap pada TA yang sama secara idempoten.
     * Arsip Semester Ganjil tidak pernah diubah atau dihapus.
     *
     * @return array<string, mixed>
     */
    public function carryOver(AcademicYear $target, bool $dryRun = false, bool $onlyEmptyClasses = true): array
    {
        $source = $this->findSourceOddSemester($target);
        if (! $source) {
            return [
                'source_year' => null,
                'target_year' => $target->full_label,
                'dry_run' => $dryRun,
                'created_classes' => 0,
                'copied_students' => 0,
                'skipped_classes' => 0,
                'reports' => [],
            ];
        }

        $sourceClasses = SchoolClass::query()
            ->with(['students', 'homeroomTeacher'])
            ->where('academic_year_id', $source->id)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $createdClasses = 0;
        $copiedStudents = 0;
        $skippedClasses = 0;
        $reports = [];

        $run = function () use (
            $target,
            $sourceClasses,
            $dryRun,
            $onlyEmptyClasses,
            &$createdClasses,
            &$copiedStudents,
            &$skippedClasses,
            &$reports
        ): void {
            $gradeService = app(GradeCalculationService::class);
            $targetClassesByCode = SchoolClass::query()
                ->with(['teachingClasses'])
                ->withCount('students')
                ->where('academic_year_id', $target->id)
                ->get()
                ->keyBy(static fn (SchoolClass $c): string => SchoolScheduleService::normalizeClassName($c->name));

            foreach ($sourceClasses as $src) {
                $code = SchoolScheduleService::normalizeClassName($src->name);
                $tgt = $targetClassesByCode->get($code);
                $srcStudentCount = $src->students->count();
                $tgtBeforeCount = $tgt ? (int) $tgt->students_count : 0;

                if (! $tgt) {
                    $createdClasses++;
                    if (! $dryRun) {
                        $tgt = SchoolClass::query()->create([
                            'academic_year_id' => $target->id,
                            'grade_level' => $src->grade_level,
                            'name' => $src->name,
                            'homeroom_teacher_id' => $src->homeroom_teacher_id,
                            'homeroom_teacher_name' => $src->homeroom_teacher_name,
                            'homeroom_teacher_nip' => $src->homeroom_teacher_nip,
                            'homeroom_teacher_signature' => $src->homeroom_teacher_signature,
                        ]);
                        $targetClassesByCode->put($code, $tgt);
                    }
                } elseif (empty($tgt->homeroom_teacher_id) && ! empty($src->homeroom_teacher_id) && ! $dryRun) {
                    $tgt->forceFill([
                        'homeroom_teacher_id' => $src->homeroom_teacher_id,
                        'homeroom_teacher_name' => $src->homeroom_teacher_name,
                        'homeroom_teacher_nip' => $src->homeroom_teacher_nip,
                        'homeroom_teacher_signature' => $src->homeroom_teacher_signature,
                    ])->save();
                    $tgt->syncToTeachingClasses();
                }

                if ($onlyEmptyClasses && $tgtBeforeCount > 0) {
                    $skippedClasses++;
                    $reports[] = [
                        'class' => $src->name,
                        'source_count' => $srcStudentCount,
                        'target_before' => $tgtBeforeCount,
                        'copied' => 0,
                        'status' => 'Dilewati (sudah terisi)',
                    ];

                    continue;
                }

                if ($srcStudentCount === 0) {
                    $reports[] = [
                        'class' => $src->name,
                        'source_count' => 0,
                        'target_before' => $tgtBeforeCount,
                        'copied' => 0,
                        'status' => $tgtBeforeCount === 0 ? 'Sumber kosong' : 'Tetap',
                    ];

                    continue;
                }

                if (! $dryRun && $tgt) {
                    $now = now();
                    $rows = [];
                    foreach ($src->students as $st) {
                        $rows[] = [
                            'school_class_id' => $tgt->id,
                            'teaching_class_id' => null,
                            'order_number' => $st->order_number,
                            'nisn' => $st->nisn,
                            'nis' => $st->nis,
                            'nis_nisn' => $st->nis_nisn,
                            'full_name' => $st->full_name,
                            'gender' => $st->gender,
                            'is_active' => $st->is_active,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    foreach (array_chunk($rows, 100) as $chunk) {
                        ClassStudent::query()->insert($chunk);
                    }

                    $tgt->loadMissing('teachingClasses');
                    foreach ($tgt->teachingClasses as $tc) {
                        $gradeService->recalculateClass($tc);
                    }
                }

                $copiedStudents += $srcStudentCount;
                $reports[] = [
                    'class' => $src->name,
                    'source_count' => $srcStudentCount,
                    'target_before' => $tgtBeforeCount,
                    'copied' => $srcStudentCount,
                    'status' => $dryRun ? 'Akan disalin' : 'Disalin',
                ];
            }
        };

        if ($dryRun) {
            $run();
        } else {
            DB::transaction($run);
        }

        return [
            'source_year' => $source->full_label,
            'target_year' => $target->full_label,
            'dry_run' => $dryRun,
            'created_classes' => $createdClasses,
            'copied_students' => $copiedStudents,
            'skipped_classes' => $skippedClasses,
            'reports' => $reports,
        ];
    }

    /**
     * Salin murid (dan wali kelas bila kosong) untuk 1 rombel baru pada Semester Genap
     * dari rombel bernama sama di Semester Ganjil pada Tahun Ajaran yang sama.
     */
    public function copyStudentsIfEmptyForClass(SchoolClass $targetClass): int
    {
        $targetYear = $targetClass->relationLoaded('academicYear')
            ? $targetClass->academicYear
            : AcademicYear::query()->find($targetClass->academic_year_id);

        if (! $targetYear) {
            return 0;
        }

        $sourceYear = $this->findSourceOddSemester($targetYear);
        if (! $sourceYear) {
            return 0;
        }

        if ($targetClass->students()->exists()) {
            return 0;
        }

        $targetCode = SchoolScheduleService::normalizeClassName($targetClass->name);
        $sourceClass = SchoolClass::query()
            ->with('students')
            ->where('academic_year_id', $sourceYear->id)
            ->get()
            ->first(static fn (SchoolClass $c): bool => SchoolScheduleService::normalizeClassName($c->name) === $targetCode);

        if (! $sourceClass || $sourceClass->students->isEmpty()) {
            return 0;
        }

        $copied = 0;
        DB::transaction(function () use ($sourceClass, $targetClass, &$copied): void {
            if (empty($targetClass->homeroom_teacher_id) && ! empty($sourceClass->homeroom_teacher_id)) {
                $targetClass->forceFill([
                    'homeroom_teacher_id' => $sourceClass->homeroom_teacher_id,
                    'homeroom_teacher_name' => $sourceClass->homeroom_teacher_name,
                    'homeroom_teacher_nip' => $sourceClass->homeroom_teacher_nip,
                    'homeroom_teacher_signature' => $sourceClass->homeroom_teacher_signature,
                ])->save();
            }

            $now = now();
            $rows = [];
            foreach ($sourceClass->students as $st) {
                $rows[] = [
                    'school_class_id' => $targetClass->id,
                    'teaching_class_id' => null,
                    'order_number' => $st->order_number,
                    'nisn' => $st->nisn,
                    'nis' => $st->nis,
                    'nis_nisn' => $st->nis_nisn,
                    'full_name' => $st->full_name,
                    'gender' => $st->gender,
                    'is_active' => $st->is_active,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($rows, 100) as $chunk) {
                ClassStudent::query()->insert($chunk);
            }
            $copied = count($rows);
        });

        return $copied;
    }
}
