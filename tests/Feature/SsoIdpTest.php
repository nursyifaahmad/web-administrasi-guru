<?php

namespace Tests\Feature;

use App\Models\SsoAuthCode;
use App\Models\User;
use App\Services\SsoSignatureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SsoIdpTest extends TestCase
{
    use RefreshDatabase;

    private string $secret = 'super-secret-sso-shared-key-for-testing-smpn2-lemahabang-64chars';

    private function configureSso(bool $singleLogout = true): void
    {
        config([
            'sso.enabled' => true,
            'sso.code_ttl_seconds' => 60,
            'sso.signature_ttl_seconds' => 60,
            'sso.single_logout' => $singleLogout,
            'sso.main_site_url' => 'http://127.0.0.1:8000',
            'sso.clients' => [
                'web_utama' => [
                    'secret' => $this->secret,
                    'allowed_redirect_uris' => [
                        'http://127.0.0.1:8000/sso/callback',
                        'http://localhost:8000/sso/callback',
                    ],
                    'logout_uri' => 'http://127.0.0.1:8000/sso/logout',
                    'allowed_post_logout_uris' => [
                        'http://127.0.0.1:8000/guru/login',
                    ],
                ],
            ],
        ]);
    }

    public function test_authorize_rejects_unlisted_redirect_uri_and_invalid_state(): void
    {
        $this->configureSso();

        $this->get('/sso/authorize?'.http_build_query([
            'client_id' => 'web_utama',
            'redirect_uri' => 'https://evil.example/callback',
            'state' => str_repeat('a', 40),
        ]))->assertStatus(403);

        $this->get('/sso/authorize?'.http_build_query([
            'client_id' => 'web_utama',
            'redirect_uri' => 'http://127.0.0.1:8000/sso/callback',
            'state' => 'short',
        ]))->assertStatus(400);
    }

    public function test_guest_is_redirected_to_login_with_sso_notice_and_receives_code_after_login(): void
    {
        $this->configureSso();

        $guru = User::factory()->create([
            'name' => 'Budi Santoso, S.Pd.',
            'email' => 'budi@smpn2lemahabang.sch.id',
            'password' => Hash::make('secret1234'),
            'role' => 'guru',
            'nip' => '198801012015011001',
            'default_subject' => 'Informatika',
            'phone' => '08123456789',
            'is_active' => true,
        ]);

        $state = str_repeat('s', 40);
        $authorizeUrl = '/sso/authorize?'.http_build_query([
            'client_id' => 'web_utama',
            'redirect_uri' => 'http://127.0.0.1:8000/sso/callback',
            'state' => $state,
        ]);

        // 1. Guest diarahkan ke /login
        $guestRes = $this->get($authorizeUrl);
        $guestRes->assertRedirect(route('login'));

        // 2. Halaman /login menampilkan info banner SSO khusus Guru
        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('lanjutkan ke Portal Guru Website Utama SMPN 2 Lemahabang');

        // 3. Login sebagai guru mengembalikan ke /sso/authorize (intended URL)
        $loginRes = $this->post('/login', [
            'login' => $guru->email,
            'password' => 'secret1234',
        ]);
        $loginRes->assertRedirect(url($authorizeUrl));

        // 4. Mengakses /sso/authorize setelah login menghasilkan code 1x pakai
        $authRes = $this->get($authorizeUrl);
        $authRes->assertStatus(302);

        $location = (string) $authRes->headers->get('Location');
        $this->assertStringStartsWith('http://127.0.0.1:8000/sso/callback?', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame($state, $query['state'] ?? null);
        $this->assertNotEmpty($query['code'] ?? null);

        // Code disimpan dalam bentuk hash SHA-256, bukan plain text
        $this->assertDatabaseHas('sso_auth_codes', [
            'code_hash' => hash('sha256', (string) $query['code']),
            'user_id' => $guru->id,
            'client_id' => 'web_utama',
        ]);
    }

    public function test_admin_account_is_blocked_from_sso_authorize_exchange_and_nav_shortcut(): void
    {
        $this->configureSso();
        $signatures = app(SsoSignatureService::class);

        $admin = User::factory()->create([
            'name' => 'Admin Sekolah',
            'email' => 'admin.jurnal@smpn2lemahabang.sch.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $guru = User::factory()->create([
            'name' => 'Guru Aktif',
            'email' => 'guru.jurnal@smpn2lemahabang.sch.id',
            'role' => 'guru',
            'is_active' => true,
        ]);

        $redirectUri = 'http://127.0.0.1:8000/sso/callback';
        $state = str_repeat('r', 40);

        // 1. Admin mencoba /sso/authorize -> ditolak dengan error=role_not_allowed, tanpa membuat code & sesi Admin tetap aktif
        $authRes = $this->actingAs($admin)->get('/sso/authorize?'.http_build_query([
            'client_id' => 'web_utama',
            'redirect_uri' => $redirectUri,
            'state' => $state,
        ]));
        $authRes->assertStatus(302);
        $location = (string) $authRes->headers->get('Location');
        $this->assertStringStartsWith($redirectUri.'?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame('role_not_allowed', $query['error'] ?? null);
        $this->assertSame($state, $query['state'] ?? null);
        $this->assertArrayNotHasKey('code', $query);
        $this->assertSame(0, SsoAuthCode::query()->count());
        $this->assertEmpty(session('sso_active_clients', []));
        $this->assertAuthenticatedAs($admin);

        // 2. Lapis 2: Even jika code pernah dibuat untuk akun yang berubah menjadi Admin, /sso/exchange menolak 403
        $adminRawCode = str_repeat('a', 64);
        SsoAuthCode::query()->create([
            'code_hash' => hash('sha256', $adminRawCode),
            'user_id' => $admin->id,
            'client_id' => 'web_utama',
            'redirect_uri' => $redirectUri,
            'state' => $state,
            'expires_at' => now()->addSeconds(60),
            'created_at' => now(),
        ]);

        $rawBody = json_encode([
            'client_id' => 'web_utama',
            'code' => $adminRawCode,
            'redirect_uri' => $redirectUri,
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $ts = time();

        $this->call('POST', '/sso/exchange', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SSO_TIMESTAMP' => (string) $ts,
            'HTTP_X_SSO_SIGNATURE' => $signatures->sign($rawBody, $ts, $this->secret),
        ], $rawBody)
            ->assertStatus(403)
            ->assertJson(['error' => 'role_not_allowed']);

        // 3. UI Dropdown profil: Admin tidak melihat tautan SSO, sedangkan Guru melihatnya
        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertStatus(200)
            ->assertDontSee('Portal Guru Web Sekolah (SSO)')
            ->assertDontSee('/sso/login');

        $this->actingAs($guru)
            ->get('/jadwal-mengajar')
            ->assertStatus(200)
            ->assertSee('Portal Guru Web Sekolah (SSO)')
            ->assertSee('http://127.0.0.1:8000/sso/login', false);
    }

    public function test_exchange_returns_profile_and_blocks_bad_signature_replay_expired_and_inactive_user(): void
    {
        $this->configureSso();
        $signatures = app(SsoSignatureService::class);

        $guru = User::factory()->create([
            'name' => 'Siti Aminah, S.Pd.',
            'email' => 'siti@smpn2lemahabang.sch.id',
            'role' => 'guru',
            'nip' => '199002022019022002',
            'default_subject' => 'Matematika',
            'phone' => '081987654321',
            'is_active' => true,
        ]);

        $redirectUri = 'http://127.0.0.1:8000/sso/callback';
        $authRes = $this->actingAs($guru)->get('/sso/authorize?'.http_build_query([
            'client_id' => 'web_utama',
            'redirect_uri' => $redirectUri,
            'state' => str_repeat('x', 40),
        ]));
        $location = (string) $authRes->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $code = (string) $query['code'];

        $rawBody = json_encode([
            'client_id' => 'web_utama',
            'code' => $code,
            'redirect_uri' => $redirectUri,
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        // 1. Signature palsu ditolak 401
        $this->call('POST', '/sso/exchange', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SSO_TIMESTAMP' => (string) time(),
            'HTTP_X_SSO_SIGNATURE' => 'forged-signature',
        ], $rawBody)->assertStatus(401)->assertJson(['error' => 'invalid_signature']);

        // 2. Timestamp kedaluwarsa ditolak 401
        $staleTs = time() - 180;
        $this->call('POST', '/sso/exchange', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SSO_TIMESTAMP' => (string) $staleTs,
            'HTTP_X_SSO_SIGNATURE' => $signatures->sign($rawBody, $staleTs, $this->secret),
        ], $rawBody)->assertStatus(401)->assertJson(['error' => 'invalid_signature']);

        // 3. Exchange valid mengembalikan profil lengkap guru
        $nowTs = time();
        $validSig = $signatures->sign($rawBody, $nowTs, $this->secret);
        $this->call('POST', '/sso/exchange', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SSO_TIMESTAMP' => (string) $nowTs,
            'HTTP_X_SSO_SIGNATURE' => $validSig,
        ], $rawBody)
            ->assertStatus(200)
            ->assertJson([
                'user' => [
                    'id' => $guru->id,
                    'name' => 'Siti Aminah, S.Pd.',
                    'email' => 'siti@smpn2lemahabang.sch.id',
                    'role' => 'guru',
                    'nip' => '199002022019022002',
                    'subject' => 'Matematika',
                    'phone' => '081987654321',
                    'is_active' => true,
                ],
            ]);

        // 4. Replay attack dengan code yang sama ditolak 400
        $this->call('POST', '/sso/exchange', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SSO_TIMESTAMP' => (string) $nowTs,
            'HTTP_X_SSO_SIGNATURE' => $validSig,
        ], $rawBody)->assertStatus(400)->assertJson(['error' => 'code_already_used']);

        // 5. Code kedaluwarsa ditolak 400
        $expiredRaw = str_repeat('e', 64);
        SsoAuthCode::query()->create([
            'code_hash' => hash('sha256', $expiredRaw),
            'user_id' => $guru->id,
            'client_id' => 'web_utama',
            'redirect_uri' => $redirectUri,
            'state' => str_repeat('y', 40),
            'expires_at' => now()->subSeconds(10),
            'created_at' => now()->subSeconds(70),
        ]);
        $expiredBody = json_encode([
            'client_id' => 'web_utama',
            'code' => $expiredRaw,
            'redirect_uri' => $redirectUri,
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $this->call('POST', '/sso/exchange', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SSO_TIMESTAMP' => (string) $nowTs,
            'HTTP_X_SSO_SIGNATURE' => $signatures->sign($expiredBody, $nowTs, $this->secret),
        ], $expiredBody)->assertStatus(400)->assertJson(['error' => 'code_expired']);

        // 6. User nonaktif ditolak 403
        $guru->update(['is_active' => false]);
        $inactiveRaw = str_repeat('i', 64);
        SsoAuthCode::query()->create([
            'code_hash' => hash('sha256', $inactiveRaw),
            'user_id' => $guru->id,
            'client_id' => 'web_utama',
            'redirect_uri' => $redirectUri,
            'state' => str_repeat('z', 40),
            'expires_at' => now()->addSeconds(60),
            'created_at' => now(),
        ]);
        $inactiveBody = json_encode([
            'client_id' => 'web_utama',
            'code' => $inactiveRaw,
            'redirect_uri' => $redirectUri,
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $this->call('POST', '/sso/exchange', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SSO_TIMESTAMP' => (string) $nowTs,
            'HTTP_X_SSO_SIGNATURE' => $signatures->sign($inactiveBody, $nowTs, $this->secret),
        ], $inactiveBody)->assertStatus(403)->assertJson(['error' => 'user_inactive']);
    }

    public function test_single_logout_is_selective_and_signed_logout_endpoint_validates_hmac(): void
    {
        $this->configureSso(singleLogout: true);
        $signatures = app(SsoSignatureService::class);

        $guru = User::factory()->create([
            'role' => 'guru',
            'is_active' => true,
        ]);

        // 1. Logout biasa tanpa sesi SSO tetap kembali langsung ke /login lokal
        $this->actingAs($guru)
            ->post('/logout')
            ->assertRedirect(route('login'));
        $this->assertGuest();

        // 2. Jika sesi Guru pernah melakukan /sso/authorize ke localhost:8000, logout men-chain SLO bertanda tangan ke localhost:8000/sso/logout
        $this->actingAs($guru)->get('/sso/authorize?'.http_build_query([
            'client_id' => 'web_utama',
            'redirect_uri' => 'http://localhost:8000/sso/callback',
            'state' => str_repeat('m', 40),
        ]))->assertStatus(302);

        $sloRes = $this->post('/logout');
        $sloRes->assertStatus(302);
        $sloLocation = (string) $sloRes->headers->get('Location');
        $this->assertStringStartsWith('http://localhost:8000/sso/logout?', $sloLocation);
        parse_str((string) parse_url($sloLocation, PHP_URL_QUERY), $sloQuery);
        $this->assertTrue($signatures->verifySignedLogout(
            (string) ($sloQuery['client_id'] ?? ''),
            (string) ($sloQuery['post_logout_redirect_uri'] ?? ''),
            $sloQuery['ts'] ?? null,
            $sloQuery['sig'] ?? null,
            $this->secret,
            60
        ));
        $this->assertGuest();

        // 3. Endpoint GET /sso/logout menolak signature palsu (403)
        $this->actingAs($guru)
            ->get('/sso/logout?'.http_build_query([
                'client_id' => 'web_utama',
                'post_logout_redirect_uri' => 'http://127.0.0.1:8000/guru/login',
                'ts' => time(),
                'sig' => 'bad-sig',
            ]))
            ->assertStatus(403);

        // 4. Endpoint GET /sso/logout dengan signature valid membersihkan sesi & redirect ke post_logout_redirect_uri
        $signedUrl = $signatures->buildSignedLogoutUrl(
            '/sso/logout',
            'web_utama',
            'http://127.0.0.1:8000/guru/login',
            $this->secret
        );
        $this->actingAs($guru)
            ->get($signedUrl)
            ->assertRedirect('http://127.0.0.1:8000/guru/login');
        $this->assertGuest();

        // 5. Endpoint GET /sso/logout TIDAK melogout sesi Admin Web Administrasi Guru
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->actingAs($admin)
            ->get($signedUrl)
            ->assertRedirect('http://127.0.0.1:8000/guru/login');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_verify_credentials_supports_email_and_nip_and_blocks_admin_and_rate_limit(): void
    {
        $this->configureSso();
        $signatures = app(SsoSignatureService::class);

        $guru = User::factory()->create([
            'name' => 'Ahmad Nursyifa, S.Pd.',
            'email' => 'guru.direct@smpn2lemahabang.sch.id',
            'password' => Hash::make('guruPass123'),
            'role' => 'guru',
            'nip' => '19880101 201501 1 001',
            'default_subject' => 'Informatika',
            'phone' => '08123450000',
            'is_active' => true,
        ]);

        $admin = User::factory()->create([
            'name' => 'Admin Jurnal',
            'email' => 'admin.direct@smpn2lemahabang.sch.id',
            'password' => Hash::make('adminPass123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $postSigned = function (array $payload, ?string $forcedSig = null) use ($signatures) {
            $rawBody = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $ts = time();

            return $this->call('POST', '/sso/verify-credentials', [], [], [], [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_SSO_TIMESTAMP' => (string) $ts,
                'HTTP_X_SSO_SIGNATURE' => $forcedSig ?? $signatures->sign($rawBody, $ts, $this->secret),
            ], $rawBody);
        };

        // 1. Signature palsu ditolak 401
        $postSigned([
            'client_id' => 'web_utama',
            'login' => $guru->email,
            'password' => 'guruPass123',
            'client_ip' => '10.0.0.1',
        ], 'invalid-sig')->assertStatus(401)->assertJson(['error' => 'invalid_signature']);

        // 2. Login valid dengan Email (case-insensitive)
        $postSigned([
            'client_id' => 'web_utama',
            'login' => strtoupper($guru->email),
            'password' => 'guruPass123',
            'client_ip' => '10.0.0.1',
        ])->assertStatus(200)->assertJson([
            'user' => [
                'id' => $guru->id,
                'email' => $guru->email,
                'role' => 'guru',
                'nip' => '19880101 201501 1 001',
                'subject' => 'Informatika',
            ],
        ]);

        // 3. Login valid dengan NIP tanpa spasi
        $postSigned([
            'client_id' => 'web_utama',
            'login' => '198801012015011001',
            'password' => 'guruPass123',
            'client_ip' => '10.0.0.1',
        ])->assertStatus(200)->assertJsonPath('user.id', $guru->id);

        // 4. Akun Admin dengan password benar tetap ditolak 403 role_not_allowed
        $postSigned([
            'client_id' => 'web_utama',
            'login' => $admin->email,
            'password' => 'adminPass123',
            'client_ip' => '10.0.0.2',
        ])->assertStatus(403)->assertJson(['error' => 'role_not_allowed']);

        // 5. Guru nonaktif ditolak 403 user_inactive
        $guru->update(['is_active' => false]);
        $postSigned([
            'client_id' => 'web_utama',
            'login' => $guru->email,
            'password' => 'guruPass123',
            'client_ip' => '10.0.0.3',
        ])->assertStatus(403)->assertJson(['error' => 'user_inactive']);
        $guru->update(['is_active' => true]);

        // 6. Rate limiting setelah 5 kali password salah
        for ($i = 0; $i < 5; $i++) {
            $postSigned([
                'client_id' => 'web_utama',
                'login' => $guru->email,
                'password' => 'wrong-password',
                'client_ip' => '10.0.0.99',
            ])->assertStatus(401)->assertJson(['error' => 'invalid_credentials']);
        }

        $postSigned([
            'client_id' => 'web_utama',
            'login' => $guru->email,
            'password' => 'guruPass123',
            'client_ip' => '10.0.0.99',
        ])->assertStatus(429)->assertJson(['error' => 'rate_limited']);
    }

    public function test_handoff_allows_one_time_guru_login_and_protects_admin_and_exchange(): void
    {
        $this->configureSso();
        $signatures = app(SsoSignatureService::class);

        $guru = User::factory()->create([
            'name' => 'Guru Handoff, S.Pd.',
            'email' => 'guru.handoff@smpn2lemahabang.sch.id',
            'role' => 'guru',
            'is_active' => true,
        ]);

        $admin = User::factory()->create([
            'name' => 'Admin Handoff',
            'email' => 'admin.handoff@smpn2lemahabang.sch.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $postHandoff = function (array $payload) use ($signatures) {
            $rawBody = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $ts = time();

            return $this->call('POST', '/sso/handoff', [], [], [], [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_SSO_TIMESTAMP' => (string) $ts,
                'HTTP_X_SSO_SIGNATURE' => $signatures->sign($rawBody, $ts, $this->secret),
            ], $rawBody);
        };

        // 1. Admin ditolak menerbitkan handoff
        $postHandoff([
            'client_id' => 'web_utama',
            'sso_user_id' => $admin->id,
        ])->assertStatus(403)->assertJson(['error' => 'role_not_allowed']);

        // 2. Guru berhasil menerbitkan handoff code
        $handoffRes = $postHandoff([
            'client_id' => 'web_utama',
            'sso_user_id' => $guru->id,
        ])->assertStatus(200);
        $code = (string) $handoffRes->json('code');
        $this->assertNotEmpty($code);

        // 3. Handoff code tidak dapat dipakai di /sso/exchange
        $exchangeBody = json_encode([
            'client_id' => 'web_utama',
            'code' => $code,
            'redirect_uri' => 'http://127.0.0.1:8000/sso/callback',
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $ts = time();
        $this->call('POST', '/sso/exchange', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SSO_TIMESTAMP' => (string) $ts,
            'HTTP_X_SSO_SIGNATURE' => $signatures->sign($exchangeBody, $ts, $this->secret),
        ], $exchangeBody)->assertStatus(400)->assertJson(['error' => 'code_mismatch']);

        // 4. Consume handoff berhasil login guru ke /jadwal-mengajar
        $this->get('/sso/handoff-login?'.http_build_query([
            'client_id' => 'web_utama',
            'code' => $code,
        ]))->assertRedirect(route('schedules.index'));
        $this->assertAuthenticatedAs($guru);
        $this->assertArrayHasKey('web_utama', session('sso_active_clients', []));

        // 5. Replay code yang sama ditolak
        auth()->logout();
        $this->get('/sso/handoff-login?'.http_build_query([
            'client_id' => 'web_utama',
            'code' => $code,
        ]))->assertRedirect(route('login'))->assertSessionHasErrors('login');
        $this->assertGuest();

        // 6. Jika Admin sedang login di IdP, consume handoff TIDAK menimpa sesi Admin
        $secondCode = (string) $postHandoff([
            'client_id' => 'web_utama',
            'sso_user_id' => $guru->id,
        ])->assertStatus(200)->json('code');

        $this->actingAs($admin)
            ->get('/sso/handoff-login?'.http_build_query([
                'client_id' => 'web_utama',
                'code' => $secondCode,
            ]))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('warning');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_teacher_roster_returns_active_classes_subjects_and_students_for_guru_only(): void
    {
        $this->configureSso();
        $signatures = app(SsoSignatureService::class);

        $admin = User::factory()->create([
            'name' => 'Admin Jurnal',
            'email' => 'admin.roster@smpn2lemahabang.sch.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $guruA = User::factory()->create([
            'name' => 'Guru Informatika',
            'email' => 'guru.a.roster@smpn2lemahabang.sch.id',
            'role' => 'guru',
            'is_active' => true,
        ]);

        $guruB = User::factory()->create([
            'name' => 'Guru IPS',
            'email' => 'guru.b.roster@smpn2lemahabang.sch.id',
            'role' => 'guru',
            'is_active' => true,
        ]);

        $activeYear = \App\Models\AcademicYear::create([
            'year_name' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);

        $oldYear = \App\Models\AcademicYear::create([
            'year_name' => '2025/2026',
            'semester' => 'Genap',
            'is_active' => false,
        ]);

        $inf = \App\Models\Subject::create([
            'code' => 'INF',
            'name' => 'Informatika',
            'default_kktp' => 75,
            'is_active' => true,
        ]);

        $ips = \App\Models\Subject::create([
            'code' => 'IPS',
            'name' => 'Ilmu Pengetahuan Sosial',
            'default_kktp' => 75,
            'is_active' => true,
        ]);

        $class7A = \App\Models\SchoolClass::create([
            'academic_year_id' => $activeYear->id,
            'grade_level' => 'VII',
            'name' => 'VII-A',
            'homeroom_teacher_name' => 'Wali 7A',
        ]);

        $class8B = \App\Models\SchoolClass::create([
            'academic_year_id' => $activeYear->id,
            'grade_level' => 'VIII',
            'name' => 'VIII-B',
            'homeroom_teacher_name' => 'Wali 8B',
        ]);

        $classOld = \App\Models\SchoolClass::create([
            'academic_year_id' => $oldYear->id,
            'grade_level' => 'IX',
            'name' => 'IX-A',
            'homeroom_teacher_name' => 'Wali 9A',
        ]);

        // Kelas aktif milik Guru A
        $tc7A = \App\Models\TeachingClass::create([
            'teacher_id' => $guruA->id,
            'academic_year_id' => $activeYear->id,
            'school_class_id' => $class7A->id,
            'subject_id' => $inf->id,
            'grade_level' => 'VII',
            'class_name' => 'VII-A',
            'homeroom_teacher_name' => 'Wali 7A',
            'is_archived' => false,
        ]);

        // Kelas arsip milik Guru A (tidak boleh ikut)
        \App\Models\TeachingClass::create([
            'teacher_id' => $guruA->id,
            'academic_year_id' => $oldYear->id,
            'school_class_id' => $classOld->id,
            'subject_id' => $inf->id,
            'grade_level' => 'IX',
            'class_name' => 'IX-A',
            'homeroom_teacher_name' => 'Wali 9A',
            'is_archived' => false,
        ]);

        // Kelas aktif milik Guru B (tidak boleh ikut pada roster Guru A)
        $tc8B = \App\Models\TeachingClass::create([
            'teacher_id' => $guruB->id,
            'academic_year_id' => $activeYear->id,
            'school_class_id' => $class8B->id,
            'subject_id' => $ips->id,
            'grade_level' => 'VIII',
            'class_name' => 'VIII-B',
            'homeroom_teacher_name' => 'Wali 8B',
            'is_archived' => false,
        ]);

        $studentActive = \App\Models\ClassStudent::create([
            'school_class_id' => $class7A->id,
            'teaching_class_id' => $tc7A->id,
            'order_number' => 1,
            'nis_nisn' => '262707001 / 0091112223',
            'full_name' => 'Rizky Pratama',
            'gender' => 'L',
            'is_active' => true,
        ]);

        \App\Models\ClassStudent::create([
            'school_class_id' => $class7A->id,
            'teaching_class_id' => $tc7A->id,
            'order_number' => 2,
            'nis_nisn' => '0091112224',
            'full_name' => 'Siswa Keluar',
            'gender' => 'P',
            'is_active' => false,
        ]);

        \App\Models\ClassStudent::create([
            'school_class_id' => $class8B->id,
            'teaching_class_id' => $tc8B->id,
            'order_number' => 1,
            'nis_nisn' => '0089998887',
            'full_name' => 'Murid Guru Lain',
            'gender' => 'P',
            'is_active' => true,
        ]);

        $postRoster = function (array $payload, ?string $customSig = null) use ($signatures) {
            $rawBody = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $ts = time();

            return $this->call('POST', '/sso/teacher-roster', [], [], [], [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_SSO_TIMESTAMP' => (string) $ts,
                'HTTP_X_SSO_SIGNATURE' => $customSig ?? $signatures->sign($rawBody, $ts, $this->secret),
            ], $rawBody);
        };

        // 1. Signature tidak valid ditolak 401
        $postRoster(['client_id' => 'web_utama', 'sso_user_id' => $guruA->id], 'invalid-sig')
            ->assertStatus(401)
            ->assertJson(['error' => 'invalid_signature']);

        // 2. Akun Admin ditolak 403
        $postRoster(['client_id' => 'web_utama', 'sso_user_id' => $admin->id])
            ->assertStatus(403)
            ->assertJson(['error' => 'role_not_allowed']);

        // 3. Guru A hanya menerima kelas ajar aktifnya (VII-A), mapel INF, & siswa aktif VII-A saja
        $res = $postRoster(['client_id' => 'web_utama', 'sso_user_id' => $guruA->id])
            ->assertStatus(200)
            ->assertJsonPath('academic_year.id', $activeYear->id)
            ->assertJsonCount(1, 'subjects')
            ->assertJsonPath('subjects.0.code', 'INF')
            ->assertJsonCount(1, 'classrooms')
            ->assertJsonPath('classrooms.0.classroom', 'VII-A')
            ->assertJsonCount(1, 'students')
            ->assertJsonPath('students.0.idp_student_id', $studentActive->id)
            ->assertJsonPath('students.0.full_name', 'Rizky Pratama')
            ->assertJsonPath('students.0.nis_nisn', '262707001 / 0091112223');
    }
}
