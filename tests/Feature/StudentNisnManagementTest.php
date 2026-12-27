<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\TeachingClass;
use App\Models\User;
use App\Services\ExcelExportImportService;
use App\Services\StudentGradeShareService;
use App\Services\StudentNisnImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class StudentNisnManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function createFixture(): array
    {
        $year = AcademicYear::query()->create([
            'year_name' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);

        $admin = User::query()->create([
            'name' => 'Admin Rombel',
            'email' => 'admin.nisn@test.sch.id',
            'role' => 'admin',
            'password' => 'password',
            'is_active' => true,
        ]);

        $guru = User::query()->create([
            'name' => 'Guru Rombel',
            'email' => 'guru.nisn@test.sch.id',
            'role' => 'guru',
            'password' => 'password',
            'is_active' => true,
        ]);

        $subject = Subject::query()->create([
            'code' => 'INF',
            'name' => 'Informatika',
            'default_kktp' => 75,
        ]);

        $class7A = SchoolClass::query()->create([
            'academic_year_id' => $year->id,
            'grade_level' => 'VII',
            'name' => 'VII-A',
            'homeroom_teacher_name' => 'Wali Kelas VII-A',
        ]);

        $class8A = SchoolClass::query()->create([
            'academic_year_id' => $year->id,
            'grade_level' => 'VIII',
            'name' => 'VIII-A',
            'homeroom_teacher_name' => 'Wali Kelas VIII-A',
        ]);

        $class9A = SchoolClass::query()->create([
            'academic_year_id' => $year->id,
            'grade_level' => 'IX',
            'name' => 'IX-A',
            'homeroom_teacher_name' => 'Wali Kelas IX-A',
        ]);

        $tc7A = TeachingClass::query()->create([
            'teacher_id' => $guru->id,
            'academic_year_id' => $year->id,
            'school_class_id' => $class7A->id,
            'subject_id' => $subject->id,
            'grade_level' => 'VII',
            'class_name' => 'VII-A',
            'homeroom_teacher_name' => 'Wali Kelas VII-A',
        ]);
        $tc7A->ensureDefaultsInitialized();

        return compact('year', 'admin', 'guru', 'subject', 'class7A', 'class8A', 'class9A', 'tc7A');
    }

    public function test_schema_and_class_student_helpers_normalize_and_sync_nisn_nis(): void
    {
        $this->assertTrue(Schema::hasColumn('class_students', 'nisn'));
        $this->assertTrue(Schema::hasColumn('class_students', 'nis'));

        $this->assertSame('0133979628', ClassStudent::normalizeNisn('133979628'));
        $this->assertSame('0137909837', ClassStudent::normalizeNisn('0137909837'));
        $this->assertSame('133979628', ClassStudent::normalizeNisn('133979628', false));

        $parsed = ClassStudent::parseCombinedNisNisn('133979628/252607035');
        $this->assertSame('0133979628', $parsed['nisn']);
        $this->assertSame('252607035', $parsed['nis']);

        $parsedReverse = ClassStudent::parseCombinedNisNisn('2425001 / 0098120001');
        $this->assertSame('0098120001', $parsedReverse['nisn']);
        $this->assertSame('2425001', $parsedReverse['nis']);
    }

    public function test_admin_can_create_update_and_view_separate_nisn_and_nis_columns(): void
    {
        $f = $this->createFixture();

        $this->actingAs($f['admin'])
            ->post(route('admin.classes.students.store', $f['class7A']), [
                'order_number' => 1,
                'nisn' => '137909837', // 9 digit -> auto zero-pad ke 0137909837
                'nis' => '262707015',
                'full_name' => 'Akhmad Sidik Noval',
                'gender' => 'L',
            ])
            ->assertRedirect();

        $student = ClassStudent::query()->where('full_name', 'Akhmad Sidik Noval')->firstOrFail();
        $this->assertSame('0137909837', $student->nisn);
        $this->assertSame('262707015', $student->nis);
        $this->assertSame('262707015 / 0137909837', $student->nis_nisn);

        $this->actingAs($f['admin'])
            ->get(route('admin.classes.show', $f['class7A']))
            ->assertOk()
            ->assertSee('NISN', false)
            ->assertSee('0137909837', false)
            ->assertSee('262707015', false);

        $this->actingAs($f['admin'])
            ->put(route('admin.classes.students.update', [$f['class7A'], $student]), [
                'order_number' => 1,
                'nisn' => '0137909999',
                'nis' => '262707099',
                'full_name' => 'Akhmad Sidik Noval',
                'gender' => 'L',
            ])
            ->assertRedirect();

        $student->refresh();
        $this->assertSame('0137909999', $student->nisn);
        $this->assertSame('262707099', $student->nis);
        $this->assertSame('262707099 / 0137909999', $student->nis_nisn);
    }

    public function test_excel_template_is_five_columns_and_import_supports_new_and_legacy_formats(): void
    {
        $f = $this->createFixture();

        // 1. Verifikasi Template 5 Kolom
        $templateResp = $this->actingAs($f['admin'])
            ->get(route('admin.classes.students.template', $f['class7A']));
        $templateResp->assertOk();

        ob_start();
        $templateResp->sendContent();
        $xlsxBytes = (string) ob_get_clean();

        $tmpTemplate = tempnam(sys_get_temp_dir(), 'tpl_').'.xlsx';
        file_put_contents($tmpTemplate, $xlsxBytes);

        try {
            $wb = IOFactory::load($tmpTemplate);
            $sheet = $wb->getActiveSheet();
            $this->assertSame('No', $sheet->getCell('A1')->getValue());
            $this->assertSame('NISN', $sheet->getCell('B1')->getValue());
            $this->assertSame('NIS', $sheet->getCell('C1')->getValue());
            $this->assertSame('Nama Lengkap', $sheet->getCell('D1')->getValue());
            $this->assertSame('Jenis Kelamin (L/P)', $sheet->getCell('E1')->getValue());
            $this->assertSame('@', $sheet->getStyle('B2')->getNumberFormat()->getFormatCode());
            $this->assertSame('0137909837', (string) $sheet->getCell('B2')->getValue());
        } finally {
            @unlink($tmpTemplate);
        }

        // 2. Import Format Baru 5 Kolom
        $newWb = new Spreadsheet;
        $s1 = $newWb->getActiveSheet();
        $s1->fromArray([
            ['No', 'NISN', 'NIS', 'Nama Lengkap', 'Jenis Kelamin (L/P)'],
            [1, '133979628', '262707001', 'Murid Lima Kolom', 'L'],
        ]);
        $tmpNew = tempnam(sys_get_temp_dir(), 'imp5_').'.xlsx';
        (new Xlsx($newWb))->save($tmpNew);

        // 3. Import Format Lama 4 Kolom
        $oldWb = new Spreadsheet;
        $s2 = $oldWb->getActiveSheet();
        $s2->fromArray([
            ['No', 'NIS / NISN', 'Nama Lengkap', 'Jenis Kelamin (L/P)'],
            [2, '262707002 / 0131920440', 'Murid Empat Kolom', 'P'],
        ]);
        $tmpOld = tempnam(sys_get_temp_dir(), 'imp4_').'.xlsx';
        (new Xlsx($oldWb))->save($tmpOld);

        try {
            $svc = app(ExcelExportImportService::class);
            $this->assertSame(1, $svc->importStudentsForSchoolClass($f['class7A'], $tmpNew, false));
            $this->assertSame(1, $svc->importStudentsForSchoolClass($f['class7A'], $tmpOld, false));
        } finally {
            @unlink($tmpNew);
            @unlink($tmpOld);
        }

        $m5 = ClassStudent::query()->where('full_name', 'Murid Lima Kolom')->firstOrFail();
        $this->assertSame('0133979628', $m5->nisn);
        $this->assertSame('262707001', $m5->nis);

        $m4 = ClassStudent::query()->where('full_name', 'Murid Empat Kolom')->firstOrFail();
        $this->assertSame('0131920440', $m4->nisn);
        $this->assertSame('262707002', $m4->nis);
    }

    public function test_sync_nisn_command_handles_separate_and_combined_sheets_dry_run_and_idempotency(): void
    {
        $f = $this->createFixture();

        $s7 = ClassStudent::query()->create([
            'school_class_id' => $f['class7A']->id,
            'order_number' => 1,
            'full_name' => 'AKBAR NURDAFFA PRATAMA',
            'gender' => 'L',
            'is_active' => true,
        ]);
        $s8 = ClassStudent::query()->create([
            'school_class_id' => $f['class8A']->id,
            'order_number' => 1,
            'full_name' => 'ATTAR ALFARIZI CHAN',
            'gender' => 'L',
            'is_active' => true,
        ]);
        $s9 = ClassStudent::query()->create([
            'school_class_id' => $f['class9A']->id,
            'order_number' => 1,
            'full_name' => 'ACHMAD SUMANTRY',
            'gender' => 'L',
            'is_active' => true,
        ]);

        // Buat workbook sintetis menyerupai ABSEN KELAS 2627 UPDATE.xlsx
        $wb = new Spreadsheet;
        $sh7 = $wb->getActiveSheet();
        $sh7->setTitle('KELAS 7 2627');
        $sh7->fromArray([
            ['Kelas', '', ':', '7 A'],
            ['No.', 'NISN', 'NIS', 'Nama Siswa', 'L/P'],
            [1, '3139451226', '262707014', 'AKBAR NURDAFFA PRATAMA', 'L'],
        ]);

        $sh8 = $wb->createSheet();
        $sh8->setTitle('KELAS 8 2627');
        $sh8->fromArray([
            ['Kelas', '', ':', '8 A'],
            ['No.', 'NISN / NIS', 'Nama Siswa', 'L/P'],
            [1, '133979628/252607035', 'ATTAR ALFARIZI CHAN', 'L'],
        ]);

        $sh9 = $wb->createSheet();
        $sh9->setTitle('KELAS 9 2627');
        $sh9->fromArray([
            ['Kelas', '', ':', '9 A'],
            ['No.', 'NISN / NIS', 'Nama Siswa', 'L/P'],
            [1, '0126701007/242507002', 'ACHMAD SUMANTRY', 'L'],
        ]);

        $tmpExcel = tempnam(sys_get_temp_dir(), 'absen_').'.xlsx';
        (new Xlsx($wb))->save($tmpExcel);

        try {
            // 1. Dry-run tidak boleh mengubah database
            $exitDry = Artisan::call('students:sync-nisn', [
                'file' => $tmpExcel,
                '--dry-run' => true,
            ]);
            $this->assertSame(0, $exitDry);
            $this->assertNull($s7->fresh()->nisn);
            $this->assertNull($s8->fresh()->nisn);
            $this->assertNull($s9->fresh()->nisn);

            // 2. Eksekusi penuh
            $svc = app(StudentNisnImportService::class);
            $res = $svc->syncToDatabase($tmpExcel, $f['year']->id, false, true);
            $this->assertSame(3, $res['updated_count']);
            $this->assertSame(1, $res['excel_stats']['padded_count']);

            $this->assertSame('3139451226', $s7->fresh()->nisn);
            $this->assertSame('262707014', $s7->fresh()->nis);
            $this->assertSame('0133979628', $s8->fresh()->nisn);
            $this->assertSame('252607035', $s8->fresh()->nis);
            $this->assertSame('0126701007', $s9->fresh()->nisn);
            $this->assertSame('242507002', $s9->fresh()->nis);

            // 3. Idempoten saat dijalankan ulang
            $res2 = $svc->syncToDatabase($tmpExcel, $f['year']->id, false, true);
            $this->assertSame(0, $res2['updated_count']);
            $this->assertSame(3, $res2['unchanged_count']);
        } finally {
            @unlink($tmpExcel);
        }

        // 4. Portal Nilai Mandiri Murid cocok memakai NISN saja, NIS saja, maupun gabungan
        $shareSvc = app(StudentGradeShareService::class);
        $this->assertSame('matched', $shareSvc->findActiveStudentByNisNisn($f['tc7A'], '3139451226')['status']);
        $this->assertSame('matched', $shareSvc->findActiveStudentByNisNisn($f['tc7A'], '262707014')['status']);
        $this->assertSame('matched', $shareSvc->findActiveStudentByNisNisn($f['tc7A'], '262707014 / 3139451226')['status']);
        $missing = $shareSvc->countMissingNisBySchoolClass([$f['class7A']->id]);
        $this->assertSame(0, $missing[$f['class7A']->id] ?? 0);
    }
}
