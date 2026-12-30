<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $maintenance['title'] ?? 'Sedang dalam Pemeliharaan' }} — JurnalGuru</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon-32x32.png') }}?v=3">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: linear-gradient(135deg, #020617 0%, #0f172a 55%, #064e3b 100%);
            color: #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .mt-card {
            width: 100%;
            max-width: 36rem;
            background: #ffffff;
            border-radius: 1.5rem;
            padding: 2.25rem 2rem;
            box-shadow: 0 25px 50px -15px rgba(0, 0, 0, 0.45);
            text-align: center;
        }
        .mt-brand {
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1.25rem;
        }
        .mt-logo { width: 48px; height: 48px; object-fit: contain; }
        .mt-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.38rem 0.9rem;
            border-radius: 9999px;
            background: #fef3c7;
            border: 1px solid #fde68a;
            color: #92400e;
            font-size: 0.76rem;
            font-weight: 800;
            margin-bottom: 1rem;
        }
        .mt-title { font-size: clamp(1.35rem, 3vw, 1.7rem); font-weight: 800; color: #0f172a; margin: 0 0 0.8rem; line-height: 1.28; }
        .mt-msg { font-size: 0.94rem; line-height: 1.65; color: #475569; margin: 0 0 1.35rem; white-space: pre-line; }
        .mt-eta {
            display: inline-flex; flex-direction: column; gap: 0.15rem;
            padding: 0.75rem 1.2rem; border-radius: 0.9rem;
            background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46;
            font-size: 0.82rem; margin-bottom: 1.4rem;
        }
        .mt-eta strong { font-size: 0.94rem; color: #047857; }
        .mt-actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 0.65rem; margin-bottom: 1.4rem; }
        .mt-btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem;
            padding: 0.68rem 1.3rem; border-radius: 9999px; font-size: 0.86rem; font-weight: 700;
            text-decoration: none; cursor: pointer; border: none;
        }
        .mt-btn-primary { background: linear-gradient(135deg, #059669, #047857); color: #ffffff; }
        .mt-btn-outline { background: #f8fafc; color: #334155; border: 1px solid #cbd5e1; }
        .mt-footer {
            border-top: 1px solid #f1f5f9; padding-top: 0.95rem;
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
            gap: 0.5rem; font-size: 0.76rem; color: #94a3b8;
        }
        .mt-admin-link { color: #059669; text-decoration: none; font-weight: 700; }
        .mt-admin-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    @php
        $appLogo = $school?->resolvedAppLogo();
        $logoSrc = $appLogo['url'] ?? $appLogo['data_uri'] ?? asset('logo-smpn2-lemahabang.png');
    @endphp
    <main class="mt-card">
        <div class="mt-brand">
            <img src="{{ $logoSrc }}" alt="Logo Sekolah" class="mt-logo">
            <div style="text-align: left;">
                <div style="font-size: 0.98rem; font-weight: 800; color: #0f172a; line-height: 1.2;">JurnalGuru</div>
                <div style="font-size: 0.76rem; color: #64748b;">{{ $school?->school_name ?? 'SMP Negeri 2 Lemahabang' }}</div>
            </div>
        </div>

        <div><span class="mt-pill">🔧 MODE PEMELIHARAAN AKTIF (503)</span></div>

        <h1 class="mt-title">{{ $maintenance['title'] ?? 'JurnalGuru Sedang dalam Pemeliharaan (Maintenance)' }}</h1>

        <p class="mt-msg">{{ $maintenance['message'] ?? 'Mohon maaf atas ketidaknyamanannya. Sistem sedang dalam pemeliharaan berkala.' }}</p>

        @if(!empty($maintenance['estimated_end_at']))
            <div class="mt-eta">
                <span>Perkiraan Layanan Kembali Normal:</span>
                <strong>{{ $maintenance['estimated_end_at']->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y • H:i') }} WIB</strong>
            </div>
        @endif

        <div class="mt-actions">
            <button type="button" onclick="window.location.reload()" class="mt-btn mt-btn-primary">↻ Muat Ulang Halaman</button>
            @auth
                <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="mt-btn mt-btn-outline">Keluar Sesi</button>
                </form>
            @endauth
        </div>

        <footer class="mt-footer">
            <span>JurnalGuru v{{ config('app.version', '1.6.0') }}</span>
            <a href="{{ route('login') }}" class="mt-admin-link">Masuk Khusus Administrator &rarr;</a>
        </footer>
    </main>
</body>
</html>
