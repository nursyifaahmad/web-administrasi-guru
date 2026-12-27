<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\TeachingClass;
use App\Models\User;
use App\Services\SemesterRombelCarryoverService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class SemesterRombelCarryoverTest extends TestCase
{
    use RefreshDatabase;

    protected function seedOddSemester(): array
    {
        $admin = User::query()->create([
            'name' => 'Admin Kurikulum',
            'email' => 'admin.carry@test.sch.id',
            'role' => 'admin',
            'password' => 'password',
            'is_active' => true,
        ]);

        $guru = User::query()->create([
            'name' => 'Guru Mapel IX-A',
            'email' => 'guru.carry@test.sch.id',
            'role' => 'guru',
            'password' => 'password',
            'is_active' => true,
        ]);

        $wali = User::query()->create([
            'name' => 'Wali Kelas IX-A',
            'email' => 'wali.carry@test.sch.id',
            'role' => 'guru',
            'password' => 'password',
            'is_active' => true,
        ]);

        $subject = Subject::query()->create([
            'code' => 'INF',
            'name' => 'Informatika',
            'default_kktp' => 75,
        ]);

        $ganjil = AcademicYear::query()->create([
            'year_name' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);

        $ixA = SchoolClass::query()->create([
            'academic_year_id' => $ganjil->id,
            'grade_level' => 'IX',
            'name' => 'IX-A',
            'homeroom_teacher_id' => $wali->id,
            'homeroom_teacher_name' => $wali->name,
            'homeroom_teacher_nip' => '198202212023211001',
        ]);

        $ixB = SchoolClass::query()->create([
            'academic_year_id' => $ganjil->id,
            'grade_level' => 'IX',
            'name' => 'IX-B',
            'homeroom_teacher_name' => '-',
        ]);

        ClassStudent::query()->create([
            'school_class_id' => $ixA->id,
            'order_number' => 1,
            'nisn' => '0126701007',
            'nis' => '242507002',
            'full_name' => 'ACHMAD SUMANTRY',
            'gender' => 'L',
            'is_active' => true,
        ]);
        ClassStudent::query()->create([
            'school_class_id' => $ixA->id,
            'order_number' => 2,
            'nisn' => '0123161480',
            'nis' => '242507007',
            'full_name' => 'AFIKA NUR MAULIDIA',
            'gender' => 'P',
            'is_active' => true,
        ]);
        ClassStudent::query()->create([
            'school_class_id' => $ixB->id,
            'order_number' => 1,
            'nisn' => '0113736949',
            'nis' => '242507008',
            'full_name' => 'AGIS RAMDHANI',
            'gender' => 'L',
            'is_active' => true,
        ]);

        return compact('admin', 'guru', 'wali', 'subject', 'ganjil', 'ixA', 'ixB');
    }

    public function test_creating_genap_automatically_copies_rombels_and_students_without_mutating_ganjil(): void
    {
        $f = $this->seedOddSemester();

        $res = $this->actingAs($f['admin'])
            ->post(route('admin.settings.years.store'), [
                'year_name' => '2026/2027',
                'semester' => 'Genap',
                'set_active' => '1',
            ]);
        $res->assertRedirect();

        $genap = AcademicYear::query()
            ->where('year_name', '2026/2027')
            ->where('semester', 'Genap')
            ->firstOrFail();

        $genapIxA = SchoolClass::query()
            ->where('academic_year_id', $genap->id)
            ->where('name', 'IX-A')
            ->firstOrFail();

        $this->assertSame($f['wali']->id, $genapIxA->homeroom_teacher_id);
        $this->assertSame(2, $genapIxA->students()->count());

        $copied = $genapIxA->students()->where('full_name', 'ACHMAD SUMANTRY')->firstOrFail();
        $this->assertSame('0126701007', $copied->nisn);
        $this->assertSame('242507002', $copied->nis);
        $this->assertSame('242507002 / 0126701007', $copied->nis_nisn);

        // Hapus murid di Genap tidak memengaruhi arsip Ganjil
        $copied->delete();
        $this->assertSame(1, $genapIxA->students()->count());
        $this->assertSame(2, $f['ixA']->students()->count());
    }

    public function test_creating_new_ganjil_period_starts_empty_without_copying_previous_year(): void
    {
        $f = $this->seedOddSemester();

        $this->actingAs($f['admin'])
            ->post(route('admin.settings.years.store'), [
                'year_name' => '2027/2028',
                'semester' => 'Ganjil',
                'set_active' => '1',
            ])
            ->assertRedirect();

        $newGanjil = AcademicYear::query()
            ->where('year_name', '2027/2028')
            ->where('semester', 'Ganjil')
            ->firstOrFail();

        $this->assertSame(0, SchoolClass::query()->where('academic_year_id', $newGanjil->id)->count());
    }

    public function test_one_click_sync_and_command_fill_existing_empty_genap_classes_idempotently(): void
    {
        $f = $this->seedOddSemester();

        // Simulasikan kondisi seperti screenshot: Genap sudah ada IX-A dengan 0 Murid & 1 guru mapel,
        // sedangkan IX-B sudah punya 1 murid manual (tidak boleh ditimpa).
        $genap = AcademicYear::query()->create([
            'year_name' => '2026/2027',
            'semester' => 'Genap',
            'is_active' => true,
        ]);
        $f['ganjil']->update(['is_active' => false]);

        $genapIxA = SchoolClass::query()->create([
            'academic_year_id' => $genap->id,
            'grade_level' => 'IX',
            'name' => 'IX-A',
            'homeroom_teacher_name' => 'Wali Kelas IX-A',
        ]);
        TeachingClass::query()->create([
            'teacher_id' => $f['guru']->id,
            'academic_year_id' => $genap->id,
            'school_class_id' => $genapIxA->id,
            'subject_id' => $f['subject']->id,
            'grade_level' => 'IX',
            'class_name' => 'IX-A',
            'homeroom_teacher_name' => 'Wali Kelas IX-A',
        ]);

        $genapIxB = SchoolClass::query()->create([
            'academic_year_id' => $genap->id,
            'grade_level' => 'IX',
            'name' => 'IX-B',
            'homeroom_teacher_name' => '-',
        ]);
        ClassStudent::query()->create([
            'school_class_id' => $genapIxB->id,
            'order_number' => 1,
            'nisn' => '0199999999',
            'full_name' => 'MURID MANUAL GENAP',
            'gender' => 'P',
            'is_active' => true,
        ]);

        // Guru non-admin ditolak (403)
        $this->actingAs($f['guru'])
            ->post(route('admin.classes.sync-odd'))
            ->assertForbidden();

        // Admin melihat banner & tombol Salin Rombel & Murid dari Ganjil
        $this->actingAs($f['admin'])
            ->withSession(['selected_academic_year_id' => $genap->id])
            ->get(route('admin.classes.index'))
            ->assertOk()
            ->assertSee('Salin Rombel &amp; Murid dari Ganjil', false)
            ->assertSee('1 rombel masih 0 Murid', false);

        // Command --dry-run tidak mengubah DB
        $exitDry = Artisan::call('rombel:sync-semester', ['--year' => '2026/2027', '--dry-run' => true]);
        $this->assertSame(0, $exitDry);
        $this->assertSame(0, $genapIxA->students()->count());

        // Klik tombol 1-klik
        $this->actingAs($f['admin'])
            ->withSession(['selected_academic_year_id' => $genap->id])
            ->post(route('admin.classes.sync-odd'))
            ->assertRedirect();

        $this->assertSame(2, $genapIxA->students()->count());
        // Rombel IX-B yang sudah terisi tidak tertimpa/ganda
        $this->assertSame(1, $genapIxB->students()->count());
        $this->assertSame('MURID MANUAL GENAP', $genapIxB->students()->first()->full_name);

        // Setelah terisi semua, banner menghilang & run kedua idempoten
        $this->actingAs($f['admin'])
            ->withSession(['selected_academic_year_id' => $genap->id])
            ->get(route('admin.classes.index'))
            ->assertOk()
            ->assertDontSee('Salin Rombel &amp; Murid dari Ganjil', false);

        $secondRun = app(SemesterRombelCarryoverService::class)->carryOver($genap, false, true);
        $this->assertSame(0, $secondRun['created_classes']);
        $this->assertSame(0, $secondRun['copied_students']);
    }

    public function test_copy_students_if_empty_for_class_works_only_for_genap(): void
    {
        $f = $this->seedOddSemester();

        $genap = AcademicYear::query()->create([
            'year_name' => '2026/2027',
            'semester' => 'Genap',
            'is_active' => false,
        ]);

        $newGenapIxA = SchoolClass::query()->create([
            'academic_year_id' => $genap->id,
            'grade_level' => 'IX',
            'name' => 'IX-A',
            'homeroom_teacher_name' => '-',
        ]);

        $copied = app(SemesterRombelCarryoverService::class)->copyStudentsIfEmptyForClass($newGenapIxA);
        $this->assertSame(2, $copied);
        $this->assertSame(2, $newGenapIxA->students()->count());
        $this->assertSame($f['wali']->id, $newGenapIxA->fresh()->homeroom_teacher_id);

        // Ganjil baru tidak boleh menyalin
        $newGanjil = AcademicYear::query()->create([
            'year_name' => '2027/2028',
            'semester' => 'Ganjil',
            'is_active' => false,
        ]);
        $freshIxA = SchoolClass::query()->create([
            'academic_year_id' => $newGanjil->id,
            'grade_level' => 'IX',
            'name' => 'IX-A',
            'homeroom_teacher_name' => '-',
        ]);
        $this->assertSame(0, app(SemesterRombelCarryoverService::class)->copyStudentsIfEmptyForClass($freshIxA));
        $this->assertSame(0, $freshIxA->students()->count());
    }
}
