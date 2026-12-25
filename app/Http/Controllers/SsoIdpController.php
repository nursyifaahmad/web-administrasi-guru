<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\SsoAuthCode;
use App\Models\Subject;
use App\Models\TeachingClass;
use App\Models\User;
use App\Services\SsoSignatureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class SsoIdpController extends Controller
{
    private const HANDOFF_REDIRECT_URI = 'idp://handoff';

    private const HANDOFF_STATE = 'handoff';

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
                'Silakan masuk menggunakan akun Guru (bukan Admin) untuk melanjutkan ke Portal Guru Website Utama SMPN 2 Lemahabang.'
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

        // Lapis 1: SSO hanya berlaku untuk akun Guru; akun Admin dipisahkan tanpa mengganggu sesi Admin IdP
        if (! $user->isGuru()) {
            $separator = str_contains($redirectUri, '?') ? '&' : '?';
            $errorCallback = $redirectUri.$separator.http_build_query([
                'error' => 'role_not_allowed',
                'state' => $state,
            ]);

            return redirect()
                ->away($errorCallback)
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

            // Lapis 2: Tolak keras pertukaran kode apabila pemilik akun bukan berstatus Guru
            if (! $user->isGuru()) {
                return ['status' => 403, 'body' => ['error' => 'role_not_allowed']];
            }

            return [
                'status' => 200,
                'body' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'role' => 'guru',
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

    public function verifyCredentials(Request $request): JsonResponse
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
        $identifier = trim((string) ($payload['login'] ?? ''));
        $password = (string) ($payload['password'] ?? '');
        $clientIp = trim((string) ($payload['client_ip'] ?? '')) ?: (string) $request->ip();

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

        if ($identifier === '' || $password === '') {
            return response()->json(['error' => 'invalid_request'], 400);
        }

        $throttleKey = 'sso-login:'.mb_strtolower($identifier).'|'.$clientIp;
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return response()
                ->json([
                    'error' => 'rate_limited',
                    'retry_after' => RateLimiter::availableIn($throttleKey),
                ], 429)
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        }

        $lowerIdentifier = mb_strtolower($identifier);
        $normalizedNip = (string) preg_replace('/\s+/', '', $identifier);

        $user = User::query()
            ->where(function ($query) use ($identifier, $lowerIdentifier, $normalizedNip): void {
                $query->whereRaw('LOWER(email) = ?', [$lowerIdentifier])
                    ->orWhere('nip', $identifier);

                if ($normalizedNip !== '') {
                    $query->orWhere(function ($q) use ($normalizedNip): void {
                        $q->whereNotNull('nip')
                            ->where('nip', '!=', '')
                            ->whereRaw("REPLACE(nip, ' ', '') = ?", [$normalizedNip]);
                    });
                }
            })
            ->first();

        $passwordMatches = $user && Hash::check($password, $user->password);

        if (! $user || ! $passwordMatches) {
            RateLimiter::hit($throttleKey, 60);

            return response()
                ->json(['error' => 'invalid_credentials'], 401)
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        }

        if (! $user->is_active) {
            return response()
                ->json(['error' => 'user_inactive'], 403)
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        }

        // Lapis IdP: SSO / Portal Guru hanya mengizinkan akun Guru (bukan Admin)
        if (! $user->isGuru()) {
            return response()
                ->json(['error' => 'role_not_allowed'], 403)
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        }

        RateLimiter::clear($throttleKey);

        return response()
            ->json([
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => 'guru',
                    'nip' => $user->nip,
                    'subject' => $user->default_subject,
                    'phone' => $user->phone,
                    'is_active' => (bool) $user->is_active,
                ],
            ], 200)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
    }

    public function issueHandoff(Request $request): JsonResponse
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
        $ssoUserId = isset($payload['sso_user_id']) && is_numeric($payload['sso_user_id'])
            ? (int) $payload['sso_user_id']
            : 0;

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

        if ($ssoUserId <= 0) {
            return response()->json(['error' => 'invalid_request'], 400);
        }

        $user = User::query()->find($ssoUserId);
        if (! $user || ! $user->is_active) {
            return response()->json(['error' => 'user_inactive'], 403);
        }

        if (! $user->isGuru()) {
            return response()->json(['error' => 'role_not_allowed'], 403);
        }

        SsoAuthCode::query()
            ->where('expires_at', '<', now()->subMinutes(10))
            ->delete();

        $rawCode = Str::random(64);
        $handoffTtl = 30;

        SsoAuthCode::query()->create([
            'code_hash' => hash('sha256', $rawCode),
            'user_id' => $user->id,
            'client_id' => $clientId,
            'redirect_uri' => self::HANDOFF_REDIRECT_URI,
            'state' => self::HANDOFF_STATE,
            'expires_at' => now()->addSeconds($handoffTtl),
            'created_at' => now(),
        ]);

        return response()
            ->json([
                'code' => $rawCode,
                'expires_in' => $handoffTtl,
            ], 200)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
    }

    public function teacherRoster(Request $request): JsonResponse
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
        $ssoUserId = isset($payload['sso_user_id']) && is_numeric($payload['sso_user_id'])
            ? (int) $payload['sso_user_id']
            : 0;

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

        if ($ssoUserId <= 0) {
            return response()->json(['error' => 'invalid_request'], 400);
        }

        $user = User::query()->find($ssoUserId);
        if (! $user || ! $user->is_active) {
            return response()->json(['error' => 'user_inactive'], 403);
        }

        if (! $user->isGuru()) {
            return response()->json(['error' => 'role_not_allowed'], 403);
        }

        $academicYear = AcademicYear::active();

        $teachingClasses = TeachingClass::query()
            ->with(['schoolClass', 'subject'])
            ->where('teacher_id', $user->id)
            ->where('academic_year_id', $academicYear->id)
            ->where('is_archived', false)
            ->orderBy('grade_level')
            ->orderBy('class_name')
            ->get();

        $classrooms = [];
        $subjectsMap = [];
        $schoolClassIds = [];

        foreach ($teachingClasses as $tc) {
            $schoolClassId = (int) ($tc->school_class_id ?? 0);
            $grade = trim((string) ($tc->schoolClass?->grade_level ?: $tc->grade_level ?: 'VII'));
            $className = trim((string) ($tc->schoolClass?->name ?: $tc->class_name ?: ''));
            $subject = $tc->subject;

            if ($schoolClassId > 0 && $className !== '') {
                $schoolClassIds[$schoolClassId] = $schoolClassId;
                $classrooms[] = [
                    'idp_school_class_id' => $schoolClassId,
                    'grade' => $grade,
                    'classroom' => $className,
                    'idp_subject_id' => $subject ? (int) $subject->id : null,
                    'subject_name' => $subject?->name,
                ];
            }

            if ($subject) {
                $subjectsMap[(int) $subject->id] = [
                    'idp_subject_id' => (int) $subject->id,
                    'code' => trim((string) $subject->code),
                    'name' => trim((string) $subject->name),
                ];
            }
        }

        // Lengkapi juga dari pemetaan teacher_subjects guru apabila belum tercakup di teaching_classes
        if (method_exists($user, 'subjects')) {
            foreach ($user->subjects()->where('subjects.is_active', true)->orderBy('subjects.name')->get() as $subject) {
                $subjectsMap[(int) $subject->id] = [
                    'idp_subject_id' => (int) $subject->id,
                    'code' => trim((string) $subject->code),
                    'name' => trim((string) $subject->name),
                ];
            }
        }

        if ($subjectsMap === []) {
            foreach (Subject::query()->where('is_active', true)->orderBy('name')->get() as $subject) {
                $subjectsMap[(int) $subject->id] = [
                    'idp_subject_id' => (int) $subject->id,
                    'code' => trim((string) $subject->code),
                    'name' => trim((string) $subject->name),
                ];
            }
        }

        $students = [];
        if ($schoolClassIds !== []) {
            $studentRows = ClassStudent::query()
                ->with('schoolClass')
                ->whereIn('school_class_id', array_values($schoolClassIds))
                ->where('is_active', true)
                ->orderBy('school_class_id')
                ->orderBy('order_number')
                ->orderBy('full_name')
                ->get();

            foreach ($studentRows as $student) {
                $students[] = [
                    'idp_student_id' => (int) $student->id,
                    'idp_school_class_id' => (int) $student->school_class_id,
                    'nis_nisn' => $student->nis_nisn !== null ? trim((string) $student->nis_nisn) : null,
                    'full_name' => trim((string) $student->full_name),
                    'grade' => trim((string) ($student->schoolClass?->grade_level ?: 'VII')),
                    'classroom' => trim((string) ($student->schoolClass?->name ?: '')),
                    'order_number' => (int) ($student->order_number ?? 1),
                    'gender' => trim((string) ($student->gender ?: 'L')),
                ];
            }
        }

        return response()
            ->json([
                'academic_year' => [
                    'id' => (int) $academicYear->id,
                    'label' => $academicYear->full_label,
                ],
                'subjects' => array_values($subjectsMap),
                'classrooms' => $classrooms,
                'students' => $students,
            ], 200)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
    }

    public function consumeHandoff(Request $request): RedirectResponse
    {
        if (! config('sso.enabled')) {
            abort(404);
        }

        $clientId = trim((string) $request->query('client_id', ''));
        $code = trim((string) $request->query('code', ''));

        $client = $this->resolveClient($clientId);
        if ($client === null || $code === '') {
            return redirect()
                ->route('login')
                ->withErrors(['login' => 'Tautan masuk otomatis SSO tidak valid. Silakan masuk secara manual.'])
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        }

        $result = DB::transaction(function () use ($code, $clientId): array {
            /** @var SsoAuthCode|null $authCode */
            $authCode = SsoAuthCode::query()
                ->where('code_hash', hash('sha256', $code))
                ->lockForUpdate()
                ->first();

            if (
                ! $authCode
                || $authCode->isUsed()
                || $authCode->isExpired()
                || $authCode->client_id !== $clientId
                || $authCode->redirect_uri !== self::HANDOFF_REDIRECT_URI
                || $authCode->state !== self::HANDOFF_STATE
            ) {
                return ['user' => null, 'error' => 'Tautan masuk otomatis SSO sudah kedaluwarsa atau telah digunakan. Silakan coba lagi.'];
            }

            $authCode->used_at = now();
            $authCode->save();

            $user = $authCode->user;
            if (! $user || ! $user->is_active) {
                return ['user' => null, 'error' => 'Akun Anda sedang dinonaktifkan. Hubungi Administrator.'];
            }

            if (! $user->isGuru()) {
                return ['user' => null, 'error' => 'SSO hanya diperuntukkan bagi akun Guru. Akun Administrator login secara terpisah.'];
            }

            return ['user' => $user, 'error' => null];
        });

        /** @var User|null $user */
        $user = $result['user'];
        if (! $user) {
            return redirect()
                ->route('login')
                ->withErrors(['login' => (string) $result['error']])
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        }

        // Lindungi sesi Admin Web Administrasi Guru yang sedang aktif di browser yang sama
        if (Auth::check() && Auth::user()?->isAdmin()) {
            return redirect()
                ->route('admin.dashboard')
                ->with('warning', 'Anda sedang masuk sebagai Administrator di Web Administrasi Guru. Keluar dari akun Admin terlebih dahulu jika ingin masuk menggunakan akun Guru.')
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        $logoutUri = trim((string) ($client['logout_uri'] ?? ''));
        if ($logoutUri !== '') {
            $activeClients = (array) $request->session()->get('sso_active_clients', []);
            $activeClients[$clientId] = $logoutUri;
            $request->session()->put('sso_active_clients', $activeClients);
        }

        return redirect()
            ->route('schedules.index')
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

        // Lindungi sesi Admin Web Administrasi Guru agar tidak ikut ter-logout oleh Single Logout Guru
        $isAdminSession = Auth::check() && Auth::user()?->isAdmin();
        if (! $isAdminSession) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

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
