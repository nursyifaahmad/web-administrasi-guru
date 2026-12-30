<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\FeedbackReport;
use App\Models\MaintenanceSetting;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\TeachingClass;
use App\Models\TelegramSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FeedbackUpdateLogAndMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    private function seedBasicWorkspace(): array
    {
        $year = AcademicYear::create([
            'year_name' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);

        $admin = User::create([
            'name' => 'Admin JurnalGuru',
            'email' => 'admin.jg@test.local',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $guru = User::create([
            'name' => 'Budi Guru',
            'email' => 'budi.guru@test.local',
            'nip' => '198501012010011001',
            'password' => Hash::make('password123'),
            'role' => 'guru',
            'is_active' => true,
        ]);

        $otherGuru = User::create([
            'name' => 'Siti Guru',
            'email' => 'siti.guru@test.local',
            'nip' => '198602022011012002',
            'password' => Hash::make('password123'),
            'role' => 'guru',
            'is_active' => true,
        ]);

        return [$year, $admin, $guru, $otherGuru];
    }

    public function test_update_logs_parses_changelog_for_guru_and_admin(): void
    {
        [, $admin, $guru] = $this->seedBasicWorkspace();

        $this->actingAs($guru)
            ->get(route('update-logs.index'))
            ->assertStatus(200)
            ->assertSee('Riwayat Pembaruan JurnalGuru')
            ->assertSee('v1.6.0')
            ->assertSee('TERBARU');

        $this->actingAs($guru)
            ->get(route('update-logs.index', ['type' => 'patch', 'q' => 'v1.4.2']))
            ->assertStatus(200)
            ->assertSee('v1.4.2');

        $this->actingAs($admin)
            ->get(route('update-logs.index'))
            ->assertStatus(200)
            ->assertSee('v1.6.1');
    }

    public function test_clicking_test_telegram_first_persists_valid_token_and_chat_id_automatically(): void
    {
        [, $admin, $guru] = $this->seedBasicWorkspace();

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 505]], 200),
        ]);

        // Skenario pengguna: langsung klik "Uji Kirim Pesan Telegram" dengan Bot Token & Chat ID baru tanpa klik Simpan dulu
        $this->actingAs($admin)
            ->post(route('admin.feedback.telegram.test'), [
                'is_enabled' => '1',
                'bot_token' => '8897516065:AAHAutoSaveAfterTest1234',
                'chat_id' => '998877665',
                'notify_on_bug' => '1',
                'notify_on_suggestion' => '1',
                'notify_on_maintenance' => '1',
            ])
            ->assertRedirect(route('admin.feedback.index', ['tab' => 'telegram']))
            ->assertSessionHas('success');

        $resolved = TelegramSetting::resolvedConfig();
        $this->assertTrue($resolved['ready']);
        $this->assertSame('8897516065:AAHAutoSaveAfterTest1234', $resolved['bot_token']);
        $this->assertSame('998877665', $resolved['chat_id']);

        // Tiket yang sudah ada sebelumnya kini langsung bisa dikirim ulang ke Telegram tanpa error "bot belum aktif"
        $report = FeedbackReport::create([
            'ticket_code' => 'JG-20261230-001',
            'user_id' => $guru->id,
            'category' => FeedbackReport::CATEGORY_BUG,
            'priority' => FeedbackReport::PRIORITY_NORMAL,
            'title' => 'Rekap nilai perbaiki tampilannya',
            'description' => 'Rekap nilai terlalu lebar di layar HP.',
            'status' => FeedbackReport::STATUS_NEW,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.feedback.resend-telegram', $report))
            ->assertRedirect(route('admin.feedback.index'))
            ->assertSessionHas('success');

        $report->refresh();
        $this->assertNotNull($report->telegram_sent_at);
        $this->assertNull($report->telegram_error);
    }

    public function test_feedback_report_telegram_notification_screenshot_isolation_and_admin_reply(): void
    {
        Storage::fake('local');
        [, $admin, $guru, $otherGuru] = $this->seedBasicWorkspace();

        // Guru ditolak membuka halaman Admin Pengaduan & Bot Telegram
        $this->actingAs($guru)
            ->get(route('admin.feedback.index'))
            ->assertStatus(403);

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 301]], 200),
        ]);

        // Admin menyimpan Bot Token terenkripsi & uji koneksi Telegram
        $this->actingAs($admin)
            ->put(route('admin.feedback.telegram.update'), [
                'is_enabled' => '1',
                'bot_token' => '7555555555:AAHJurnalGuruSecretToken88',
                'chat_id' => '-10055667788',
                'thread_id' => '9',
                'notify_on_bug' => '1',
                'notify_on_suggestion' => '1',
                'notify_on_maintenance' => '1',
            ])
            ->assertRedirect(route('admin.feedback.index', ['tab' => 'telegram']));

        $rawDbToken = DB::table('telegram_settings')->value('bot_token');
        $this->assertNotEmpty($rawDbToken);
        $this->assertNotEquals('7555555555:AAHJurnalGuruSecretToken88', $rawDbToken);
        $this->assertStringNotContainsString('AAHJurnalGuruSecretToken88', (string) $rawDbToken);

        $this->actingAs($admin)
            ->post(route('admin.feedback.telegram.test'), [
                'chat_id' => '-10055667788',
                'thread_id' => '9',
            ])
            ->assertRedirect(route('admin.feedback.index', ['tab' => 'telegram']))
            ->assertSessionHas('success');

        // Guru mengirim laporan bug lengkap dengan screenshot
        $fakeImg = UploadedFile::fake()->image('jurnal-error.png', 200, 120);

        $this->actingAs($guru)
            ->post(route('feedback.store'), [
                'category' => FeedbackReport::CATEGORY_BUG,
                'priority' => FeedbackReport::PRIORITY_URGENT,
                'module_area' => 'Jurnal Harian KBM',
                'title' => 'Simpan jurnal harian lambat di jaringan seluler',
                'description' => 'Saat menyimpan jurnal harian kelas VII-A, tombol simpan perlu diklik dua kali.',
                'screenshot' => $fakeImg,
            ])
            ->assertRedirect(route('feedback.index'))
            ->assertSessionHas('success');

        $report = FeedbackReport::query()->latest('id')->firstOrFail();
        $this->assertStringStartsWith('JG-', $report->ticket_code);
        $this->assertNotNull($report->telegram_sent_at);
        $this->assertNotNull($report->screenshot_path);
        Storage::disk('local')->assertExists($report->screenshot_path);

        // Proteksi lampiran: pemilik & Admin bisa melihat, guru lain ditolak 403
        $this->actingAs($guru)->get(route('feedback.screenshot', $report))->assertStatus(200);
        $this->actingAs($admin)->get(route('feedback.screenshot', $report))->assertStatus(200);
        $this->actingAs($otherGuru)->get(route('feedback.screenshot', $report))->assertStatus(403);

        // Verifikasi Telegram menerima sendMessage berlabel [WEB ADMINISTRASI GURU] & sendPhoto
        Http::assertSent(fn (Request $req): bool => str_contains($req->url(), '/sendMessage')
            && str_contains((string) ($req['text'] ?? ''), 'WEB ADMINISTRASI GURU')
            && str_contains((string) ($req['text'] ?? ''), $report->ticket_code));
        Http::assertSent(fn (Request $req): bool => str_contains($req->url(), '/sendPhoto'));

        // Admin membalas laporan & mengubah status ke Selesai
        $this->actingAs($admin)
            ->patch(route('admin.feedback.update', $report), [
                'status' => FeedbackReport::STATUS_RESOLVED,
                'admin_reply' => 'Sudah kami optimasi dan perbaiki, silakan coba kembali.',
            ])
            ->assertRedirect(route('admin.feedback.index'));

        $report->refresh();
        $this->assertSame(FeedbackReport::STATUS_RESOLVED, $report->status);

        $this->actingAs($guru)
            ->get(route('feedback.index'))
            ->assertStatus(200)
            ->assertSee($report->ticket_code)
            ->assertSee('Sudah kami optimasi dan perbaiki');
    }

    public function test_maintenance_mode_locks_students_teachers_and_sso_while_admin_can_login_and_disable(): void
    {
        MaintenanceSetting::clearCache();
        [$year, $admin, $guru] = $this->seedBasicWorkspace();

        $subject = Subject::create(['code' => 'IPA', 'name' => 'IPA', 'kktp' => 75]);
        $schoolClass = SchoolClass::create([
            'academic_year_id' => $year->id,
            'grade_level' => 'VII',
            'name' => 'VII-A',
            'homeroom_teacher_name' => 'Wali Kelas VII-A',
        ]);
        $teachingClass = TeachingClass::create([
            'teacher_id' => $guru->id,
            'academic_year_id' => $year->id,
            'school_class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
            'grade_level' => 'VII',
            'class_name' => 'VII-A',
            'homeroom_teacher_name' => 'Wali Kelas VII-A',
            'is_grade_shared_with_students' => true,
            'student_share_slug' => 'kelas-vii-a-ipa-test',
        ]);

        // Guru ditolak membuka halaman pengaturan Maintenance
        $this->actingAs($guru)->get(route('admin.maintenance.index'))->assertStatus(403);

        TelegramSetting::create([
            'is_enabled' => true,
            'bot_token' => '7888888888:AAHMaintJGToken',
            'chat_id' => '-10077889900',
            'notify_on_maintenance' => true,
        ]);

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 404]], 200),
        ]);

        // Admin mengaktifkan Mode Maintenance
        $this->actingAs($admin)
            ->put(route('admin.maintenance.update'), [
                'is_enabled' => '1',
                'title' => 'Pemeliharaan Server JurnalGuru',
                'message' => 'Aplikasi JurnalGuru sedang dalam pemeliharaan rutin semester.',
                'notify_telegram' => '1',
            ])
            ->assertRedirect(route('admin.maintenance.index'));

        Http::assertSent(fn (Request $req): bool => str_contains($req->url(), '/sendMessage')
            && str_contains((string) ($req['text'] ?? ''), 'MODE MAINTENANCE DIAKTIFKAN'));

        // Admin tetap bisa mengakses dashboard & pengaturan maintenance (dengan banner pengingat)
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertSee('MODE MAINTENANCE SEDANG AKTIF');

        // Guru yang sudah login terkunci 503 di workspace
        $this->actingAs($guru)
            ->get(route('schedules.index'))
            ->assertStatus(503)
            ->assertSee('Pemeliharaan Server JurnalGuru');

        // Tamu & Murid (/nilai-murid/{slug}) terkunci 503, SSO back-channel mengembalikan JSON 503
        auth()->logout();
        $this->get('/nilai-murid/' . $teachingClass->student_share_slug)
            ->assertStatus(503)
            ->assertSee('Pemeliharaan Server JurnalGuru');

        $this->postJson('/sso/verify-credentials', ['login' => 'budi.guru@test.local', 'password' => 'password123'])
            ->assertStatus(503)
            ->assertJson(['maintenance' => true]);

        // Halaman /login tetap terbuka (dengan info Maintenance), tapi percobaan login Guru DITOLAK
        $this->get('/login')->assertStatus(200)->assertSee('Mode Maintenance Aktif');

        $this->post('/login', [
            'login' => 'budi.guru@test.local',
            'password' => 'password123',
        ])->assertSessionHasErrors('login');
        $this->assertGuest();

        // Admin TETAP BISA LOGIN dari /login dan mematikan Mode Maintenance
        $this->post('/login', [
            'login' => 'admin.jg@test.local',
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);

        $this->put(route('admin.maintenance.update'), [
            'is_enabled' => '0',
            'title' => 'Pemeliharaan Server JurnalGuru',
            'message' => 'Aplikasi JurnalGuru sedang dalam pemeliharaan rutin semester.',
            'notify_telegram' => '1',
        ])->assertRedirect(route('admin.maintenance.index'));

        // Setelah dimatikan, Guru & Murid kembali dapat mengakses normal (200)
        auth()->logout();
        $this->get('/nilai-murid/' . $teachingClass->student_share_slug)->assertStatus(200);
        $this->actingAs($guru)->get(route('schedules.index'))->assertStatus(200);
    }
}
