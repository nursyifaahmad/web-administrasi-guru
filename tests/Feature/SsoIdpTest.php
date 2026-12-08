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
                        'http://127.0.0.1:8000/admin/login',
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

        // 2. Halaman /login menampilkan info banner SSO
        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('lanjutkan ke Website Utama SMPN 2 Lemahabang');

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

        // 3. Exchange valid mengembalikan profil lengkap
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

        // 2. Jika sesi pernah melakukan /sso/authorize ke localhost:8000, logout men-chain SLO bertanda tangan ke localhost:8000/sso/logout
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
    }
}
