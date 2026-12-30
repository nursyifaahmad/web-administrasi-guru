<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\ClassStudent;
use App\Models\DailyJournal;
use App\Models\SchoolClass;
use App\Models\SchoolEvent;
use App\Models\StudentGrade;
use App\Models\Subject;
use App\Models\TeachingClass;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_dashboard_detects_overdue_journals_and_attendances_excluding_holidays_sunday_and_today(): void
    {
        // Bekukan hari ini ke Kamis, 19 Nov 2026
        Carbon::setTestNow('2026-11-19 08:00:00');

        $year = AcademicYear::query()->create([
            'year_name' => '2026/2027',
            'semester' => 'Ganjil',
            'start_date' => '2026-11-14', // Sabtu
            'end_date' => '2026-12-20',
            'is_active' => true,
        ]);

        // Senin 16 Nov libur sekolah
        SchoolEvent::query()->create([
            'academic_year_id' => $year->id,
            'event_date' => '2026-11-16',
            'title' => 'Libur Sekolah Uji',
            'type' => SchoolEvent::TYPE_LIBUR_NASIONAL,
            'is_holiday' => true,
        ]);

        $guru = User::query()->create([
            'name' => 'Guru Dashboard Uji',
            'email' => 'guru.dash@test.sch.id',
            'role' => 'guru',
            'password' => 'password',
            'is_active' => true,
        ]);

        $subject = Subject::query()->create([
            'code' => 'INF',
            'name' => 'Informatika',
            'default_kktp' => 75,
        ]);

        $sc = SchoolClass::query()->create([
            'academic_year_id' => $year->id,
            'grade_level' => 'VII',
            'name' => 'VII-A',
            'homeroom_teacher_name' => 'Wali VII-A',
        ]);

        $student = ClassStudent::query()->create([
            'school_class_id' => $sc->id,
            'order_number' => 1,
            'nisn' => '0137909837',
            'full_name' => 'Siswa Uji Dashboard',
            'gender' => 'L',
            'is_active' => true,
        ]);

        // Kelas mengajar: Senin(1), Selasa(2), Rabu(3), Kamis(4)
        $cls = TeachingClass::query()->create([
            'teacher_id' => $guru->id,
            'academic_year_id' => $year->id,
            'school_class_id' => $sc->id,
            'subject_id' => $subject->id,
            'grade_level' => 'VII',
            'class_name' => 'VII-A',
            'teaching_days' => [1, 2, 3, 4],
            'homeroom_teacher_name' => 'Wali VII-A',
        ]);
        $cls->ensureDefaultsInitialized();

        // Pada Selasa 17 Nov: sudah ada Jurnal, tapi BELUM ada Absensi
        DailyJournal::query()->create([
            'teaching_class_id' => $cls->id,
            'journal_date' => '2026-11-17',
            'lesson_hours' => '1-2',
            'activity_material' => 'Materi uji',
            'present_count' => 1,
            'absent_count' => 0,
        ]);

        // Pada Rabu 18 Nov: sudah ada Absensi, tapi BELUM ada Jurnal
        Attendance::query()->create([
            'teaching_class_id' => $cls->id,
            'class_student_id' => $student->id,
            'attendance_date' => '2026-11-18',
            'status' => '.',
        ]);

        $res = $this->actingAs($guru)->get(route('schedules.index'));
        $res->assertOk()
            ->assertSee('Dashboard')
            ->assertDontSee('Jadwal Hari Ini')
            ->assertSee('Jurnal &amp; Absensi Belum Diisi', false)
            ->assertSee('Rata-Rata Nilai Setiap Kelas');

        $missingSummary = $res->viewData('missingSummary');
        $overdueList = $res->viewData('classOverdueList');

        // 14 Nov (Sabtu) bukan teaching_day -> skip
        // 15 Nov (Minggu) -> skip
        // 16 Nov (Senin) libur -> skip
        // 17 Nov (Selasa) Jurnal ADA, Absensi HILANG
        // 18 Nov (Rabu) Jurnal HILANG, Absensi ADA
        // 19 Nov (Kamis) HARI INI -> belum terlewat -> skip
        $this->assertSame(1, $missingSummary['total_missing_journals']);
        $this->assertSame(1, $missingSummary['total_missing_attendances']);
        $this->assertSame(2, $missingSummary['total_missing_items']);

        $item = $overdueList->first();
        $this->assertNotNull($item);
        $this->assertSame(['2026-11-18'], array_column($item['missing_journals'], 'date'));
        $this->assertSame(['2026-11-17'], array_column($item['missing_attendances'], 'date'));
    }

    public function test_dashboard_caps_overdue_window_to_30_days_and_skips_attendance_when_no_students(): void
    {
        Carbon::setTestNow('2026-12-30 08:00:00'); // Rabu

        $year = AcademicYear::query()->create([
            'year_name' => '2026/2027',
            'semester' => 'Ganjil',
            'start_date' => null,
            'end_date' => null,
            'is_active' => true,
        ]);

        $guru = User::query()->create([
            'name' => 'Guru Kosong Uji',
            'email' => 'guru.kosong@test.sch.id',
            'role' => 'guru',
            'password' => 'password',
            'is_active' => true,
        ]);

        $subject = Subject::query()->create([
            'code' => 'MAT',
            'name' => 'Matematika',
            'default_kktp' => 75,
        ]);

        $scEmpty = SchoolClass::query()->create([
            'academic_year_id' => $year->id,
            'grade_level' => 'VIII',
            'name' => 'VIII-A',
            'homeroom_teacher_name' => 'Wali VIII-A',
        ]);

        // Kelas tanpa murid aktif, jadwal Senin(1) saja, ada 1 entri jurnal 60 hari lalu
        $cls = TeachingClass::query()->create([
            'teacher_id' => $guru->id,
            'academic_year_id' => $year->id,
            'school_class_id' => $scEmpty->id,
            'subject_id' => $subject->id,
            'grade_level' => 'VIII',
            'class_name' => 'VIII-A',
            'teaching_days' => [1],
            'homeroom_teacher_name' => 'Wali VIII-A',
        ]);
        $cls->ensureDefaultsInitialized();

        DailyJournal::query()->create([
            'teaching_class_id' => $cls->id,
            'journal_date' => '2026-10-31',
            'lesson_hours' => '1-2',
            'activity_material' => 'Lama',
            'present_count' => 0,
            'absent_count' => 0,
        ]);

        $res = $this->actingAs($guru)->get(route('schedules.index'));
        $res->assertOk();

        $missingSummary = $res->viewData('missingSummary');
        $overdueList = $res->viewData('classOverdueList');

        // Karena murid aktif = 0, tidak boleh ada tunggakan absensi palsu
        $this->assertSame(0, $missingSummary['total_missing_attendances']);
        // Windowfloor = 2026-11-30 (Senin), jadi Senin terlewat: 30 Nov, 7 Des, 14 Des, 21 Des, 28 Des = 5 tanggal
        $this->assertSame(5, $missingSummary['total_missing_journals']);
        $this->assertSame(5, $overdueList->first()['missing_journal_count']);
    }

    public function test_dashboard_shows_accurate_class_averages_real_zero_and_belum_dinilai(): void
    {
        $year = AcademicYear::query()->create([
            'year_name' => '2026/2027',
            'semester' => 'Genap',
            'is_active' => true,
        ]);

        $guru = User::query()->create([
            'name' => 'Guru Nilai Uji',
            'email' => 'guru.nilai@test.sch.id',
            'role' => 'guru',
            'password' => 'password',
            'is_active' => true,
        ]);

        $subject = Subject::query()->create([
            'code' => 'IPA',
            'name' => 'IPA',
            'default_kktp' => 70,
        ]);

        // Kelas 1: sudah dinilai (memiliki skor termasuk 1 murid dengan nilai 0 nyata)
        $scGraded = SchoolClass::query()->create([
            'academic_year_id' => $year->id,
            'grade_level' => 'VII',
            'name' => 'VII-B',
            'homeroom_teacher_name' => 'Wali VII-B',
        ]);
        $st1 = ClassStudent::query()->create([
            'school_class_id' => $scGraded->id,
            'order_number' => 1,
            'nisn' => '0131111111',
            'full_name' => 'Murid Bagus',
            'gender' => 'L',
            'is_active' => true,
        ]);
        $clsGraded = TeachingClass::query()->create([
            'teacher_id' => $guru->id,
            'academic_year_id' => $year->id,
            'school_class_id' => $scGraded->id,
            'subject_id' => $subject->id,
            'grade_level' => 'VII',
            'class_name' => 'VII-B',
            'teaching_days' => [1],
            'homeroom_teacher_name' => 'Wali VII-B',
        ]);
        $clsGraded->ensureDefaultsInitialized();
        $clsGraded->gradeWeight()->update([
            'attendance_mode' => 'manual',
            'weight_ph' => 0,
            'weight_attendance' => 0,
            'weight_nt' => 0,
            'weight_sts' => 50,
            'weight_sas' => 50,
        ]);
        StudentGrade::query()->create([
            'teaching_class_id' => $clsGraded->id,
            'class_student_id' => $st1->id,
            'sts_score' => 80,
            'sas_score' => 90,
            'dynamic_scores' => [],
        ]);

        // Kelas 2: nilai 0 nyata (tidak boleh dianggap "Belum Dinilai")
        $scZero = SchoolClass::query()->create([
            'academic_year_id' => $year->id,
            'grade_level' => 'VII',
            'name' => 'VII-C',
            'homeroom_teacher_name' => 'Wali VII-C',
        ]);
        $st2 = ClassStudent::query()->create([
            'school_class_id' => $scZero->id,
            'order_number' => 1,
            'nisn' => '0132222222',
            'full_name' => 'Murid Nol',
            'gender' => 'P',
            'is_active' => true,
        ]);
        $clsZero = TeachingClass::query()->create([
            'teacher_id' => $guru->id,
            'academic_year_id' => $year->id,
            'school_class_id' => $scZero->id,
            'subject_id' => $subject->id,
            'grade_level' => 'VII',
            'class_name' => 'VII-C',
            'teaching_days' => [2],
            'homeroom_teacher_name' => 'Wali VII-C',
        ]);
        $clsZero->ensureDefaultsInitialized();
        $clsZero->gradeWeight()->update([
            'attendance_mode' => 'manual',
            'weight_ph' => 0,
            'weight_attendance' => 0,
            'weight_nt' => 0,
            'weight_sts' => 50,
            'weight_sas' => 50,
        ]);
        StudentGrade::query()->create([
            'teaching_class_id' => $clsZero->id,
            'class_student_id' => $st2->id,
            'sts_score' => 0,
            'sas_score' => 0,
            'dynamic_scores' => [],
        ]);

        // Kelas 3: benar-benar belum ada nilai (semua null)
        $scUngraded = SchoolClass::query()->create([
            'academic_year_id' => $year->id,
            'grade_level' => 'VII',
            'name' => 'VII-D',
            'homeroom_teacher_name' => 'Wali VII-D',
        ]);
        ClassStudent::query()->create([
            'school_class_id' => $scUngraded->id,
            'order_number' => 1,
            'nisn' => '0133333333',
            'full_name' => 'Murid Kosong',
            'gender' => 'L',
            'is_active' => true,
        ]);
        $clsUngraded = TeachingClass::query()->create([
            'teacher_id' => $guru->id,
            'academic_year_id' => $year->id,
            'school_class_id' => $scUngraded->id,
            'subject_id' => $subject->id,
            'grade_level' => 'VII',
            'class_name' => 'VII-D',
            'teaching_days' => [3],
            'homeroom_teacher_name' => 'Wali VII-D',
        ]);
        $clsUngraded->ensureDefaultsInitialized();
        $clsUngraded->gradeWeight()->update(['attendance_mode' => 'manual']);

        $res = $this->actingAs($guru)->get(route('schedules.index'));
        $res->assertOk()
            ->assertSee('85.00', false)
            ->assertSee('0.00', false)
            ->assertSee('Belum Dinilai', false)
            ->assertSee('print-kop-table', false)
            ->assertSee('print-schedule-sheet', false);

        $summaries = $res->viewData('classGradeSummaries')->keyBy(fn (array $s) => $s['class']->id);
        $this->assertTrue($summaries[$clsGraded->id]['has_scores']);
        $this->assertSame(85.0, $summaries[$clsGraded->id]['class_average']);
        $this->assertSame(1, $summaries[$clsGraded->id]['tuntas_count']);
        $this->assertSame(0, $summaries[$clsGraded->id]['remedial_count']);

        $this->assertTrue($summaries[$clsZero->id]['has_scores']);
        $this->assertSame(0.0, $summaries[$clsZero->id]['class_average']);
        $this->assertSame(0, $summaries[$clsZero->id]['tuntas_count']);
        $this->assertSame(1, $summaries[$clsZero->id]['remedial_count']);

        $this->assertFalse($summaries[$clsUngraded->id]['has_scores']);
        $this->assertNull($summaries[$clsUngraded->id]['class_average']);

        // overallAverage = (85 + 0) / 2 = 42.5 (kelas Belum Dinilai tidak ikut membagi)
        $this->assertSame(42.5, $res->viewData('overallAverage'));
    }
}
