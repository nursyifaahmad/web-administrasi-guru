<?php

namespace App\Http\Middleware;

use App\Models\MaintenanceSetting;
use App\Models\SchoolSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenanceMode
{
    public function handle(Request $request, Closure $next): Response
    {
        $state = MaintenanceSetting::resolvedState();

        if (! $state['is_enabled']) {
            return $next($request);
        }

        // 1. Healthcheck, /logout, dan halaman /login (khusus Admin; login Guru ditolak di AuthController) selalu lolos
        if ($request->is('up') || $request->is('logout') || $request->is('login')) {
            return $next($request);
        }

        // 2. Pengguna yang login sebagai Admin SELALU lolos (anti-lockout)
        $user = $request->user();
        if ($user && method_exists($user, 'isAdmin') && $user->isAdmin()) {
            return $next($request);
        }

        // 3. Endpoint back-channel SSO (POST) atau request AJAX/JSON -> balas JSON 503 ramah
        $isSsoApi = $request->is('sso/verify-credentials')
            || $request->is('sso/exchange')
            || $request->is('sso/handoff')
            || $request->is('sso/teacher-roster');

        if ($isSsoApi || $request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => false,
                'maintenance' => true,
                'title' => $state['title'],
                'message' => $state['message'],
                'estimated_end_at' => $state['estimated_end_at']?->timezone('Asia/Jakarta')->toIso8601String(),
            ], 503)->header('Retry-After', '300');
        }

        $school = null;
        try {
            $school = SchoolSetting::current();
        } catch (\Throwable) {
            $school = null;
        }

        return response()
            ->view('maintenance', [
                'maintenance' => $state,
                'school' => $school,
            ], 503)
            ->header('Retry-After', '300');
    }
}
