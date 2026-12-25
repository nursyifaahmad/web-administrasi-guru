<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\SchoolSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuidebookPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUpFixture(): array
    {
        $school = SchoolSetting::current();
        $school->update([
            'school_name' => 'SMP Negeri 2 Lemahabang',
            'phone' => '0231-635123',
            'email' => 'info@smpn2lemahabang.sch.id',
        ]);

        AcademicYear::query()->create([
            'year_name' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);

        $admin = User::query()->create([
            'name' => 'Admin Wakasek',
            'email' => 'admin.guide@test.sch.id',
            'role' => 'admin',
            'password' => 'password123',
            'is_active' => true,
        ]);

        $guru = User::query()->create([
            'name' => 'Ibu Dewi Lestari, S.Pd.',
            'email' => 'guru.guide@test.sch.id',
            'role' => 'guru',
            'password' => 'password123',
            'is_active' => true,
        ]);

        return compact('school', 'admin', 'guru');
    }

    public function test_guest_cannot_access_guidebook_routes(): void
    {
        $this->get(route('guide.guru'))->assertRedirect(route('login'));
        $this->get(route('guide.guru.print'))->assertRedirect(route('login'));
        $this->get(route('admin.guide.admin'))->assertRedirect(route('login'));
        $this->get(route('admin.guide.admin.print'))->assertRedirect(route('login'));
    }

    public function test_guru_sees_panduan_guru_in_sidebar_and_cannot_access_admin_guide(): void
    {
        $f = $this->setUpFixture();
        $version = 'v'.config('app.version');

        // Sidebar Guru menampilkan Panduan Guru, tetapi tidak menampilkan Panduan Admin
        $res = $this->actingAs($f['guru'])->get(route('guide.guru'));
        $res->assertOk()
            ->assertSee('Panduan Guru', false)
            ->assertDontSee('Panduan Admin', false)
            ->assertDontSee('Panduan Portal Admin &amp; Wakasek', false)
            ->assertSee('Guide Book JurnalGuru — Pengguna Portal Guru', false)
            ->assertSee('JurnalGuru', false)
            ->assertSee($version, false)
            ->assertSee('0231-635123', false)
            ->assertDontSee('[URL Aplikasi]', false)
            ->assertDontSee('[Kontak Admin]', false)
            ->assertDontSee('[Tempat Screenshot Opsional', false);

        // Versi cetak buku guru dapat dibuka
        $printRes = $this->actingAs($f['guru'])->get(route('guide.guru.print'));
        $printRes->assertOk()
            ->assertSee('Guide Book Portal Guru', false)
            ->assertSee('JurnalGuru', false)
            ->assertSee($version, false)
            ->assertDontSee('[URL Aplikasi]', false)
            ->assertDontSee('[Kontak Admin]', false)
            ->assertDontSee('[Tempat Screenshot Opsional', false);

        // Guru dilarang mengakses Panduan Admin (403)
        $this->actingAs($f['guru'])->get(route('admin.guide.admin'))->assertForbidden();
        $this->actingAs($f['guru'])->get(route('admin.guide.admin.print'))->assertForbidden();
    }

    public function test_admin_sees_both_panduan_admin_and_panduan_guru_in_sidebar_and_tabs(): void
    {
        $f = $this->setUpFixture();
        $version = 'v'.config('app.version');

        // Halaman Panduan Admin menampilkan kedua menu sidebar & tab switcher Guru/Admin
        $adminGuide = $this->actingAs($f['admin'])->get(route('admin.guide.admin'));
        $adminGuide->assertOk()
            ->assertSee('Panduan Admin', false)
            ->assertSee('Panduan Guru', false)
            ->assertSee('Panduan Portal Guru', false)
            ->assertSee('Panduan Portal Admin &amp; Wakasek', false)
            ->assertSee('Guide Book JurnalGuru — Administrator &amp; Wakasek Kurikulum', false)
            ->assertSee('Checklist Persiapan Awal Semester', false)
            ->assertSee($version, false)
            ->assertSee('0231-635123', false)
            ->assertDontSee('[URL Aplikasi]', false)
            ->assertDontSee('[Kontak Admin]', false)
            ->assertDontSee('[Tempat Screenshot Opsional', false);

        // Admin juga dapat membuka Panduan Guru dan melihat tab switcher
        $guruGuide = $this->actingAs($f['admin'])->get(route('guide.guru'));
        $guruGuide->assertOk()
            ->assertSee('Guide Book JurnalGuru — Pengguna Portal Guru', false)
            ->assertSee('Panduan Portal Admin &amp; Wakasek', false)
            ->assertSee($version, false);

        // Versi cetak buku admin dapat dibuka
        $printAdmin = $this->actingAs($f['admin'])->get(route('admin.guide.admin.print'));
        $printAdmin->assertOk()
            ->assertSee('Guide Book Portal Admin', false)
            ->assertSee('JurnalGuru', false)
            ->assertSee($version, false)
            ->assertDontSee('[URL Aplikasi]', false)
            ->assertDontSee('[Kontak Admin]', false)
            ->assertDontSee('[Tempat Screenshot Opsional', false);
    }
}
