<?php

use App\Http\Middleware\CheckMaintenanceMode;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\SecurityHeadersMiddleware;
use App\Http\Middleware\ShareWorkspaceContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->redirectUsersTo(fn () => Auth::user()?->isAdmin() ? route('admin.dashboard') : route('schedules.index'));
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [
            SecurityHeadersMiddleware::class,
            CheckMaintenanceMode::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'logout',
            'sso/exchange',
            'sso/verify-credentials',
            'sso/handoff',
            'sso/teacher-roster',
        ]);
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'workspace' => ShareWorkspaceContext::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, $request) {
            if ($request->is('logout') || $request->routeIs('logout')) {
                return redirect()->route('login')->with('status', 'Anda telah keluar dari sistem.');
            }

            return redirect()->guest(route('login'))
                ->with('warning', 'Sesi Anda telah kedaluwarsa karena tidak ada aktivitas. Silakan login kembali.');
        });
    })->create();
