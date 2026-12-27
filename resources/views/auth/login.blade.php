<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-900">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="jurnalguru-pwa" content="1">
    <meta name="theme-color" content="#064e3b">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="JurnalGuru">
    <title>Masuk — JurnalGuru</title>
    <!-- Manifest PWA & Favicon / Logo Tab Browser -->
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=3">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}?v=3">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}?v=3">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=3">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=3">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans antialiased flex items-center justify-center p-4 bg-gradient-to-br from-slate-950 via-slate-900 to-emerald-950">
    <div class="w-full max-w-4xl grid grid-cols-1 lg:grid-cols-12 bg-white rounded-3xl shadow-2xl overflow-hidden border border-slate-800/20">
        {{-- Panel Branding Kiri --}}
        <div class="lg:col-span-5 bg-slate-900 text-white p-8 sm:p-10 flex flex-col justify-center relative overflow-hidden">
            @php
                $appLogo = $school?->resolvedAppLogo();
                $hasLogo = !empty($appLogo['url'] ?? $appLogo['data_uri']);
                $logoSrc = $appLogo['url'] ?? $appLogo['data_uri'];
            @endphp
            <div>
                @if($hasLogo)
                    <div class="mb-5 inline-block p-2 rounded-2xl bg-white/5 border border-white/10 backdrop-blur-xs">
                        <img src="{{ $logoSrc }}" alt="Logo {{ $school->school_name }}" class="h-16 w-auto object-contain">
                    </div>
                @endif
                <div class="inline-flex items-center gap-2.5 px-3 py-1 rounded-full bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 text-[11px] font-bold mb-4">
                    <span>Platform Administrasi Akademik Guru</span>
                </div>
                <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight leading-tight">
                    JurnalGuru
                </h1>
                <p class="mt-1 text-sm text-emerald-300 font-semibold">
                    Sistem Administrasi Guru Terpadu
                </p>
                <p class="mt-2 text-sm text-slate-300 font-medium">
                    {{ $school->school_name }}
                </p>
                <div class="mt-4 text-xs text-slate-400 leading-relaxed">
                    Portal terpadu untuk pencatatan Jurnal Harian KBM, Absensi, dan Pengelolaan Nilai Peserta Didik.
                </div>
                <div class="mt-6 pt-4 border-t border-white/10 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-400">
                    <span>&copy; {{ date('Y') }} JurnalGuru &mdash; {{ $school->school_name }}</span>
                    <span class="px-2 py-0.5 rounded-md bg-white/10 border border-white/15 text-emerald-300 font-bold font-mono text-[10px]">v{{ config('app.version', '1.2.0') }}</span>
                </div>
            </div>
        </div>

        {{-- Form Login Kanan --}}
        <div class="lg:col-span-7 p-8 sm:p-10 flex flex-col justify-center">
            <h2 class="text-xl font-extrabold text-slate-900">Masuk ke Akun Anda</h2>
            <p class="text-xs text-slate-500 mt-1">Gunakan Email atau NIP yang terdaftar oleh Administrator.</p>

            @php
                $ssoLoginNotice = session('sso_login_notice')
                    ?: (str_contains((string) session('url.intended'), '/sso/authorize')
                        ? 'Silakan masuk menggunakan akun Guru (bukan Admin) untuk melanjutkan ke Portal Guru Website Utama SMPN 2 Lemahabang.'
                        : null);
            @endphp
            @if($ssoLoginNotice)
                <div class="mt-4 rounded-xl bg-sky-50 border border-sky-200 px-3.5 py-2.5 text-xs text-sky-900 font-semibold flex items-start gap-2">
                    <svg class="w-4 h-4 text-sky-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>{{ $ssoLoginNotice }}</span>
                </div>
            @endif

            @if(session('status'))
                <div class="mt-4 rounded-xl bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-xs text-emerald-800 font-medium">
                    {{ session('status') }}
                </div>
            @endif

            @if(session('warning'))
                <div class="mt-4 rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-2.5 text-xs text-amber-800 font-medium">
                    {{ session('warning') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mt-4 rounded-xl bg-rose-50 border border-rose-200 px-3.5 py-2.5 text-xs text-rose-800 font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Email atau NIP</label>
                    <input type="text" name="login" value="{{ old('login') }}" required autofocus
                           placeholder="contoh: guru@sekolah.sch.id atau NIP"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:ring-emerald-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Kata Sandi</label>
                    <input type="password" name="password" required
                           placeholder="Masukkan kata sandi"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:ring-emerald-500">
                </div>

                <label class="flex items-center gap-2 cursor-pointer text-xs text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span>Ingat sesi saya di perangkat ini</span>
                </label>

                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-sm transition">
                    Masuk Sekarang
                </button>
            </form>

            <div x-data="window.createPwaInstallWidget()" x-show="!isStandalone" x-cloak class="mt-4 pt-4 border-t border-slate-100">
                <button type="button"
                        @click="install()"
                        class="w-full py-2.5 px-4 rounded-xl border border-emerald-200 bg-emerald-50/80 hover:bg-emerald-100 text-emerald-800 font-bold text-xs flex items-center justify-center gap-2 transition cursor-pointer">
                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/>
                    </svg>
                    <span>Install Aplikasi JurnalGuru</span>
                </button>
                <p class="mt-1.5 text-center text-[11px] text-slate-400">
                    Pasang ke Layar Utama HP atau Laptop agar lebih cepat &amp; praktis dibuka.
                </p>
            </div>
        </div>
    </div>

    @include('partials.pwa-install-modal')
</body>
</html>
