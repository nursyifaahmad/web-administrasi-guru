<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\TeachingClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaSupportTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_webmanifest_is_valid_and_icons_match_expected_dimensions(): void
    {
        $path = public_path('manifest.webmanifest');
        $this->assertFileExists($path);

        $raw = (string) file_get_contents($path);
        $manifest = json_decode($raw, true);

        $this->assertIsArray($manifest, 'manifest.webmanifest harus berupa JSON yang valid.');
        $this->assertStringContainsString('JurnalGuru', (string) ($manifest['name'] ?? ''));
        $this->assertSame('JurnalGuru', $manifest['short_name'] ?? null);
        $this->assertSame('standalone', $manifest['display'] ?? null);
        $this->assertSame('/', $manifest['start_url'] ?? null);
        $this->assertSame('/', $manifest['scope'] ?? null);
        $this->assertNotEmpty($manifest['icons'] ?? []);

        $purposes = [];
        foreach ($manifest['icons'] as $icon) {
            $src = ltrim((string) ($icon['src'] ?? ''), '/');
            $iconPath = public_path($src);
            $this->assertFileExists($iconPath, "Ikon PWA tidak ditemukan: {$src}");

            $size = getimagesize($iconPath);
            $this->assertIsArray($size);
            $this->assertSame($icon['sizes'] ?? null, $size[0].'x'.$size[1]);
            $purposes[] = $icon['purpose'] ?? 'any';
        }

        $this->assertContains('any', $purposes);
        $this->assertContains('maskable', $purposes);
        $this->assertFileExists(public_path('apple-touch-icon.png'));
        $this->assertFileExists(public_path('logo-smpn2-lemahabang.png'));

        $svg = (string) file_get_contents(public_path('favicon.svg'));
        $this->assertStringContainsString('>JG<', $svg);
        $this->assertStringNotContainsString('>AG<', $svg);
    }

    public function test_service_worker_and_offline_page_enforce_safe_caching_policy(): void
    {
        $swPath = public_path('sw.js');
        $offlinePath = public_path('offline.html');

        $this->assertFileExists($swPath);
        $this->assertFileExists($offlinePath);

        $sw = (string) file_get_contents($swPath);
        $expectedCacheName = 'jurnalguru-static-v'.ltrim((string) config('app.version'), 'vV');

        $this->assertStringContainsString($expectedCacheName, $sw);
        foreach (['/nilai-murid', '/sso', '/login', '/logout', '/admin/backup', '/livewire', '/export', '/download', '/cetak', '/template', '/pdf', '/excel'] as $excluded) {
            $this->assertStringContainsString($excluded, $sw);
        }
        $this->assertStringContainsString("request.mode === 'navigate'", $sw);
        $this->assertStringContainsString('caches.match(OFFLINE_URL)', $sw);

        $offline = (string) file_get_contents($offlinePath);
        $this->assertStringContainsString('JurnalGuru', $offline);
        $this->assertStringContainsString('Coba Muat Ulang', $offline);
    }

    public function test_nginx_config_sets_no_cache_headers_for_sw_and_manifest(): void
    {
        $nginxPath = base_path('docker/nginx.conf');
        $this->assertFileExists($nginxPath);

        $nginx = (string) file_get_contents($nginxPath);
        $this->assertStringContainsString('location = /sw.js', $nginx);
        $this->assertStringContainsString('Service-Worker-Allowed "/"', $nginx);
        $this->assertStringContainsString('no-cache, no-store, must-revalidate', $nginx);
        $this->assertStringContainsString('location = /manifest.webmanifest', $nginx);
        $this->assertStringContainsString('application/manifest+json', $nginx);
    }

    public function test_login_and_authenticated_pages_include_pwa_meta_and_install_button(): void
    {
        $loginRes = $this->get('/login');
        $loginRes->assertOk()
            ->assertSee('name="jurnalguru-pwa" content="1"', false)
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('name="theme-color" content="#064e3b"', false)
            ->assertSee('name="apple-mobile-web-app-title" content="JurnalGuru"', false)
            ->assertSee('Install Aplikasi JurnalGuru', false)
            ->assertSee('pwa-install-modal-title', false);

        $year = AcademicYear::query()->create([
            'year_name' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);
        $guru = User::query()->create([
            'name' => 'Guru PWA Test',
            'email' => 'guru.pwa@test.sch.id',
            'role' => 'guru',
            'password' => 'password',
            'is_active' => true,
        ]);

        $authRes = $this->actingAs($guru)
            ->withSession(['active_academic_year_id' => $year->id])
            ->get(route('classes.index'));

        $authRes->assertOk()
            ->assertSee('name="jurnalguru-pwa" content="1"', false)
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('name="theme-color" content="#064e3b"', false)
            ->assertSee('name="apple-mobile-web-app-title" content="JurnalGuru"', false)
            ->assertSee('pwa-install-modal-title', false);

        // Pastikan tombol install tersedia di kedua menu akun (Mobile & Desktop)
        $this->assertSame(
            2,
            substr_count($authRes->getContent(), '<span>Install Aplikasi JurnalGuru</span>')
        );
    }

    public function test_student_grade_portal_does_not_load_pwa_manifest_or_sw_opt_in(): void
    {
        $year = AcademicYear::query()->create([
            'year_name' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);
        $guru = User::query()->create([
            'name' => 'Guru Portal Test',
            'email' => 'guru.portal.pwa@test.sch.id',
            'role' => 'guru',
            'password' => 'password',
            'is_active' => true,
        ]);
        $subject = Subject::query()->create([
            'code' => 'INF',
            'name' => 'Informatika',
            'default_kktp' => 75,
        ]);
        $schoolClass = SchoolClass::query()->create([
            'academic_year_id' => $year->id,
            'grade_level' => 'VIII',
            'name' => 'VIII-A',
            'homeroom_teacher_name' => 'Wali Kelas VIII-A',
        ]);
        TeachingClass::query()->create([
            'teacher_id' => $guru->id,
            'academic_year_id' => $year->id,
            'school_class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
            'grade_level' => 'VIII',
            'class_name' => 'VIII-A',
            'homeroom_teacher_name' => 'Wali Kelas VIII-A',
            'is_grade_shared_with_students' => true,
            'student_share_slug' => 'viii-a-inf-pwa-test',
            'student_share_enabled_at' => now(),
        ]);

        $res = $this->get('/nilai-murid/viii-a-inf-pwa-test');
        $res->assertOk()
            ->assertDontSee('name="jurnalguru-pwa"', false)
            ->assertDontSee('manifest.webmanifest', false)
            ->assertDontSee('Install Aplikasi JurnalGuru', false)
            ->assertDontSee('pwa-install-modal-title', false);

        // Pastikan app.js juga menjaga guard eksplisit untuk /nilai-murid
        $appJs = (string) file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString("pathname.startsWith('/nilai-murid/')", $appJs);
        $this->assertStringContainsString('if (isStudentPortal || !pwaMeta)', $appJs);
    }
}
