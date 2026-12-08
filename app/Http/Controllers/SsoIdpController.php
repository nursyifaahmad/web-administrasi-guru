<?php

namespace App\Http\Controllers;

use App\Models\SsoAuthCode;
use App\Services\SsoSignatureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SsoIdpController extends Controller
{
    public function __construct(
        private readonly SsoSignatureService $signatures
    ) {}

    public function authorize(Request $request): RedirectResponse
    {
        if (! config('sso.enabled')) {
            abort(404);
        }

        $clientId = trim((string) $request->query('client_id', ''));
        $redirectUri = trim((string) $request->query('redirect_uri', ''));
        $state = trim((string) $request->query('state', ''));

        $client = $this->resolveClient($clientId);
        if ($client === null) {
            abort(403, 'Client SSO tidak terdaftar atau belum dikonfigurasi.');
        }

        if (! $this->isAllowedUri($redirectUri, $client['allowed_redirect_uris'] ?? [])) {
            abort(403, 'Redirect URI SSO tidak termasuk dalam daftar yang diizinkan.');
        }

        if ($state === '' || strlen($state) < 16 || strlen($state) > 128) {
            abort(400, 'Parameter state SSO tidak valid.');
        }

        if (! Auth::check()) {
            $request->session()->put('url.intended', $request->fullUrl());
            $request->session()->put(
                'sso_login_notice',
                'Silakan masuk menggunakan akun Administrasi Guru untuk melanjutkan ke Website Utama SMPN 2 Lemahabang.'
            );

            return redirect()
                ->route('login')
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        }

        $user = Auth::user();
        $request->session()->forget('sso_login_notice');

        if (! $user || ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors(['login' => 'Akun Anda sedang dinonaktifkan. Hubungi Administrator.'])
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        }

        // Bersihkan kode SSO kedaluwarsa secara berkala
        SsoAuthCode::query()
            ->where('expires_at', '<', now()->subMinutes(10))
            ->delete();

        $rawCode = Str::random(64);
        $ttl = (int) config('sso.code_ttl_seconds', 60);

        SsoAuthCode::query()->create([
            'code_hash' => hash('sha256', $rawCode),
            'user_id' => $user->id,
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'state' => $state,
            'expires_at' => now()->addSeconds($ttl),
            'created_at' => now(),
        ]);

        // Simpan daftar klien aktif di session browser ini agar Single Logout hanya berjalan untuk sesi SSO
        $logoutUri = $this->resolveClientLogoutUri($client, $redirectUri);
        if ($logoutUri !== '') {
            $activeClients = (array) $request->session()->get('sso_active_clients', []);
            $activeClients[$clientId] = $logoutUri;
            $request->session()->put('sso_active_clients', $activeClients);
        }

        $separator = str_contains($redirectUri, '?') ? '&' : '?';
        $callbackUrl = $redirectUri.$separator.http_build_query([
            'code' => $rawCode,
            'state' => $state,
        ]);

        return redirect()
            ->away($callbackUrl)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
    }

    public function exchange(Request $request): JsonResponse
    {
        if (! config('sso.enabled')) {
            return response()->json(['error' => 'sso_disabled'], 404);
        }

        $rawBody = $request->getContent();
        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return response()->json(['error' => 'invalid_payload'], 400);
        }

        $clientId = trim((string) ($payload['client_id'] ?? ''));
        $code = trim((string) ($payload['code'] ?? ''));
        $redirectUri = trim((string) ($payload['redirect_uri'] ?? ''));

        $client = $this->resolveClient($clientId);
        if ($client === null) {
            return response()->json(['error' => 'invalid_client'], 401);
        }

        $timestamp = $request->header('X-SSO-Timestamp');
        $signature = $request->header('X-SSO-Signature');
        $ttl = (int) config('sso.signature_ttl_seconds', 60);

        if (! $this->signatures->verify($rawBody, $timestamp, $signature, (string) $client['secret'], $ttl)) {
            return response()->json(['error' => 'invalid_signature'], 401);
        }

        if ($code === '' || ! $this->isAllowedUri($redirectUri, $client['allowed_redirect_uris'] ?? [])) {
            return response()->json(['error' => 'invalid_request'], 400);
        }

        $result = DB::transaction(function () use ($code, $clientId, $redirectUri): array {
            /** @var SsoAuthCode|null $authCode */
            $authCode = SsoAuthCode::query()
                ->where('code_hash', hash('sha256', $code))
                ->lockForUpdate()
                ->first();

            if (! $authCode) {
                return ['status' => 400, 'body' => ['error' => 'invalid_code']];
            }

            if ($authCode->isUsed()) {
                return ['status' => 400, 'body' => ['error' => 'code_already_used']];
            }

            if ($authCode->isExpired()) {
                return ['status' => 400, 'body' => ['error' => 'code_expired']];
            }

            if ($authCode->client_id !== $clientId || $authCode->redirect_uri !== $redirectUri) {
                return ['status' => 400, 'body' => ['error' => 'code_mismatch']];
            }

            $authCode->used_at = now();
            $authCode->save();

            $user = $authCode->user;
            if (! $user || ! $user->is_active) {
                return ['status' => 403, 'body' => ['error' => 'user_inactive']];
            }

            return [
                'status' => 200,
                'body' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'role' => $user->role,
                        'nip' => $user->nip,
                        'subject' => $user->default_subject,
                        'phone' => $user->phone,
                        'is_active' => (bool) $user->is_active,
                    ],
                ],
            ];
        });

        return response()
            ->json($result['body'], $result['status'])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
    }

    public function logout(Request $request): RedirectResponse
    {
        if (! config('sso.enabled')) {
            abort(404);
        }

        $clientId = trim((string) $request->query('client_id', ''));
        $postLogoutRedirectUri = trim((string) $request->query('post_logout_redirect_uri', ''));
        $timestamp = $request->query('ts');
        $signature = is_string($request->query('sig')) ? $request->query('sig') : null;

        $client = $this->resolveClient($clientId);
        if ($client === null) {
            abort(403, 'Client SSO tidak valid.');
        }

        if (! $this->isAllowedUri($postLogoutRedirectUri, $client['allowed_post_logout_uris'] ?? [])) {
            abort(403, 'URL tujuan setelah logout SSO tidak diizinkan.');
        }

        $ttl = (int) config('sso.signature_ttl_seconds', 60);
        if (! $this->signatures->verifySignedLogout($clientId, $postLogoutRedirectUri, $timestamp, $signature, (string) $client['secret'], $ttl)) {
            abort(403, 'Tanda tangan logout SSO tidak valid atau sudah kedaluwarsa.');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->away($postLogoutRedirectUri)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveClient(string $clientId): ?array
    {
        if ($clientId === '') {
            return null;
        }

        $clients = config('sso.clients', []);
        if (! is_array($clients) || ! isset($clients[$clientId]) || ! is_array($clients[$clientId])) {
            return null;
        }

        $client = $clients[$clientId];
        if (trim((string) ($client['secret'] ?? '')) === '') {
            return null;
        }

        return $client;
    }

    /**
     * @param  array<int, string>  $allowedUris
     */
    private function isAllowedUri(string $uri, array $allowedUris): bool
    {
        if ($uri === '') {
            return false;
        }

        return in_array($uri, $allowedUris, true);
    }

    /**
     * @param  array<string, mixed>  $client
     */
    private function resolveClientLogoutUri(array $client, string $verifiedRedirectUri): string
    {
        $configured = trim((string) ($client['logout_uri'] ?? ''));
        if ($configured === '') {
            return '';
        }

        // Cocokkan origin dengan redirect_uri terverifikasi agar localhost vs 127.0.0.1 tetap membersihkan cookie browser yang sama
        if (str_ends_with($verifiedRedirectUri, '/sso/callback')) {
            return substr($verifiedRedirectUri, 0, -strlen('/sso/callback')).'/sso/logout';
        }

        return $configured;
    }
}
