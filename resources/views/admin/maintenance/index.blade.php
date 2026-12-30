@extends('layouts.app')

@section('title', 'Mode Maintenance Web')
@section('page_title', 'Mode Maintenance JurnalGuru')
@section('page_subtitle', 'Kunci sementara akses Guru, Portal Nilai Murid, dan SSO selama pemeliharaan sistem berlangsung.')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-2xs">
        <div class="border-b border-slate-100 pb-4 mb-5">
            <h2 class="text-base font-extrabold text-slate-900">Kontrol Mode Maintenance</h2>
            <p class="text-xs text-slate-500 mt-1">Saat aktif, seluruh akses Guru, Portal Nilai Murid (<code>/nilai-murid/*</code>), dan integrasi SSO akan menampilkan informasi maintenance (HTTP 503). <strong>Administrator tetap dapat login dan mengakses panel ini.</strong></p>
        </div>

        <form method="POST" action="{{ route('admin.maintenance.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <label class="flex items-center justify-between gap-4 p-4 rounded-xl border-2 cursor-pointer {{ $state['is_enabled'] ? 'border-rose-400 bg-rose-50 text-rose-900' : 'border-slate-200 bg-slate-50 text-slate-900' }}">
                <div>
                    <div class="text-sm font-extrabold">
                        {{ $state['is_enabled'] ? '🔧 Mode Maintenance SEDANG AKTIF' : '🟢 Sistem Berjalan Normal (Terbuka untuk Guru & Murid)' }}
                    </div>
                    <div class="text-xs opacity-80 mt-0.5">
                        @if($state['activated_at'])
                            Diaktifkan sejak: <strong>{{ $state['activated_at']->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i') }} WIB</strong>
                        @else
                            Centang di samping lalu klik Simpan untuk mengunci atau membuka kembali akses sistem.
                        @endif
                    </div>
                </div>
                <input type="checkbox" name="is_enabled" value="1" @checked($state['is_enabled']) class="w-5 h-5 rounded text-rose-600 focus:ring-rose-500 shrink-0">
            </label>

            <div>
                <label for="mt-title" class="block text-xs font-bold text-slate-700 mb-1.5">Judul Informasi Maintenance <span class="text-rose-600">*</span></label>
                <input id="mt-title" type="text" name="title" value="{{ old('title', $state['title']) }}" required maxlength="150"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-emerald-500 focus:ring-emerald-500">
                @error('title') <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="mt-message" class="block text-xs font-bold text-slate-700 mb-1.5">Pesan Informasi untuk Guru &amp; Murid <span class="text-rose-600">*</span></label>
                <textarea id="mt-message" name="message" rows="4" required maxlength="2000"
                          class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-emerald-500 focus:ring-emerald-500">{{ old('message', $state['message']) }}</textarea>
                @error('message') <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="mt-eta" class="block text-xs font-bold text-slate-700 mb-1.5">Perkiraan Waktu Selesai — WIB (Opsional)</label>
                <input id="mt-eta" type="datetime-local" name="estimated_end_at" value="{{ old('estimated_end_at', $estimatedEndInput) }}"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-emerald-500 focus:ring-emerald-500">
                <p class="text-[11px] text-slate-500 mt-1">Bersifat informatif bagi Guru &amp; Murid; penonaktifan tetap dilakukan manual oleh Admin setelah selesai.</p>
            </div>

            <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                <input type="checkbox" name="notify_telegram" value="1" checked class="rounded text-emerald-600">
                Kirim notifikasi perubahan status ke Bot Telegram (jika Bot Telegram aktif)
            </label>

            <div class="pt-3 border-t border-slate-100">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-bold shadow-xs transition cursor-pointer">
                    💾 Simpan Pengaturan Maintenance
                </button>
            </div>
        </form>
    </div>

    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-2xs space-y-4">
        <h3 class="text-base font-extrabold text-slate-900">Jaminan Anti-Lockout Administrator</h3>
        <ul class="list-disc pl-5 space-y-2 text-xs sm:text-sm text-slate-600 leading-relaxed">
            <li>Akun <strong>Administrator</strong> yang sedang login selalu bebas membuka seluruh halaman JurnalGuru.</li>
            <li>Jika sesi Admin habis, halaman <code>/login</code> tetap terbuka khusus bagi <strong>Administrator</strong> — percobaan login dengan akun Guru otomatis ditolak selama Maintenance menyala.</li>
            <li>Akses Murid (<code>/nilai-murid/*</code>), seluruh halaman Guru, dan endpoint SSO dikunci otomatis dengan status <strong>HTTP 503</strong>.</li>
        </ul>
    </div>
</div>
@endsection
