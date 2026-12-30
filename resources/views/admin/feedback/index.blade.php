@extends('layouts.app')

@section('title', 'Pengaduan Guru & Bot Telegram')
@section('page_title', 'Pengaduan Guru & Pengaturan Bot Telegram')
@section('page_subtitle', 'Kelola tiket laporan bug/saran dari Guru serta konfigurasi notifikasi Bot Telegram JurnalGuru.')

@section('content')
<div class="space-y-5">
    {{-- Tab Switcher --}}
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.feedback.index', ['tab' => 'reports']) }}"
           class="px-4 py-2 rounded-xl text-sm font-bold border transition {{ $activeTab === 'reports' ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:border-emerald-400' }}">
            📥 Daftar Pengaduan Guru ({{ $summary['new'] }} Baru)
        </a>
        <a href="{{ route('admin.feedback.index', ['tab' => 'telegram']) }}"
           class="px-4 py-2 rounded-xl text-sm font-bold border transition {{ $activeTab === 'telegram' ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:border-emerald-400' }}">
            ✈️ Pengaturan Bot Telegram ({{ $telegram['ready'] ? 'Aktif' : 'Nonaktif' }})
        </a>
    </div>

    @if($activeTab === 'reports')
        {{-- Kartu Ringkasan --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="bg-white rounded-2xl border border-slate-200 p-4"><div class="text-[11px] font-bold uppercase text-slate-500">Total Laporan</div><div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $summary['total'] }}</div></div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4"><div class="text-[11px] font-bold uppercase text-slate-500">Baru (Belum Ditangani)</div><div class="text-2xl font-extrabold text-rose-600 mt-1">{{ $summary['new'] }}</div></div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4"><div class="text-[11px] font-bold uppercase text-slate-500">Sedang Diproses</div><div class="text-2xl font-extrabold text-amber-600 mt-1">{{ $summary['in_progress'] }}</div></div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4"><div class="text-[11px] font-bold uppercase text-slate-500">Selesai</div><div class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $summary['resolved'] }}</div></div>
        </div>

        {{-- Filter & Daftar Laporan --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Tiket Pengaduan &amp; Saran Guru</h2>
                    <p class="text-xs text-slate-500">Ubah status dan kirim tanggapan resmi yang langsung tampil pada akun guru pelapor.</p>
                </div>
                <form method="GET" action="{{ route('admin.feedback.index') }}" class="flex flex-wrap gap-2">
                    <select name="status" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700">
                        <option value="all">Semua Status</option>
                        @foreach($statusOptions as $k => $v)
                            <option value="{{ $k }}" @selected($statusFilter === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                    <select name="category" onchange="this.form.submit()" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700">
                        <option value="all">Semua Kategori</option>
                        @foreach($categoryOptions as $k => $v)
                            <option value="{{ $k }}" @selected($categoryFilter === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <div class="space-y-4">
                @forelse($reports as $item)
                    @php
                        $stClass = match ($item->status) {
                            'new' => 'bg-rose-100 text-rose-800',
                            'in_progress' => 'bg-amber-100 text-amber-800',
                            'resolved' => 'bg-emerald-100 text-emerald-800',
                            default => 'bg-slate-200 text-slate-700',
                        };
                    @endphp
                    <div class="rounded-xl border border-slate-200 p-4 bg-slate-50/50 space-y-3">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <code class="text-xs font-extrabold text-emerald-700">{{ $item->ticket_code }}</code>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $stClass }}">{{ $item->status_label }}</span>
                                    <span class="text-xs font-semibold text-slate-500">{{ $item->category_label }} &bull; Prioritas {{ $item->priority_label }}{{ $item->module_area ? ' • ' . $item->module_area : '' }}</span>
                                </div>
                                <h3 class="text-sm font-extrabold text-slate-900 mt-1">{{ $item->title }}</h3>
                                <p class="text-xs text-slate-500">Pelapor: <strong class="text-slate-700">{{ $item->user?->name ?? '-' }}</strong> ({{ $item->user?->email ?? $item->user?->nip ?? '-' }}) &bull; {{ $item->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</p>
                            </div>
                            <div class="flex items-center gap-2">
                                @if($item->telegram_sent_at)
                                    <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-full">✓ Telegram Terkirim</span>
                                @else
                                    <form method="POST" action="{{ route('admin.feedback.resend-telegram', $item) }}">
                                        @csrf
                                        <button type="submit" class="px-3 py-1 rounded-lg bg-sky-50 border border-sky-200 text-sky-800 text-xs font-bold hover:bg-sky-100 transition cursor-pointer">
                                            ✈️ Kirim ke Telegram
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        <div class="rounded-lg bg-white border border-slate-200 p-3 text-xs sm:text-sm text-slate-700 whitespace-pre-line">{{ $item->description }}</div>

                        @if($item->screenshot_path)
                            <div>
                                <a href="{{ route('feedback.screenshot', $item) }}" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700 hover:underline">
                                    🖼️ Buka Lampiran Screenshot
                                </a>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('admin.feedback.update', $item) }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 pt-2 border-t border-slate-200/80 items-end">
                            @csrf
                            @method('PATCH')
                            <div class="md:col-span-3">
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Status Penanganan</label>
                                <select name="status" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-800 bg-white">
                                    @foreach($statusOptions as $k => $v)
                                        <option value="{{ $k }}" @selected($item->status === $k)>{{ $v }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="md:col-span-7">
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Tanggapan / Balasan Admin</label>
                                <input type="text" name="admin_reply" value="{{ $item->admin_reply }}"
                                       placeholder="Tulis tanggapan resmi untuk guru pelapor..."
                                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-900 bg-white">
                            </div>
                            <div class="md:col-span-2">
                                <button type="submit" class="w-full px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer">
                                    💾 Simpan
                                </button>
                            </div>
                        </form>
                    </div>
                @empty
                    <div class="text-center py-8 text-sm text-slate-500">Belum ada laporan pengaduan untuk filter ini.</div>
                @endforelse
            </div>
        </div>
    @else
        {{-- Tab Pengaturan Bot Telegram --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-2xs">
                <div class="border-b border-slate-100 pb-4 mb-5">
                    <h2 class="text-base font-extrabold text-slate-900">Konfigurasi Bot Telegram (JurnalGuru)</h2>
                    <p class="text-xs text-slate-500 mt-1">Bot Token disimpan terenkripsi di database. Bisa menggunakan 1 Bot &amp; Chat ID yang sama dengan Website Utama (setiap pesan berlabel <strong>[WEB ADMINISTRASI GURU]</strong>).</p>
                </div>

                <form method="POST" action="{{ route('admin.feedback.telegram.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <label class="flex items-center justify-between gap-4 p-4 rounded-xl border {{ $telegram['enabled'] ? 'border-emerald-400 bg-emerald-50/70' : 'border-slate-200 bg-slate-50' }} cursor-pointer">
                        <div>
                            <div class="text-sm font-extrabold text-slate-900">Aktifkan Notifikasi Bot Telegram</div>
                            <div class="text-xs text-slate-600">Kirim pesan &amp; lampiran foto otomatis saat guru mengirim laporan.</div>
                        </div>
                        <input type="checkbox" name="is_enabled" value="1" @checked($telegram['enabled']) class="w-5 h-5 rounded text-emerald-600 focus:ring-emerald-500">
                    </label>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="jg-tg-token" class="block text-xs font-bold text-slate-700">Bot Token dari @BotFather</label>
                            @if($hasSavedDbToken)
                                <button type="submit" form="clear-tg-token-form" class="text-xs font-bold text-rose-600 hover:underline cursor-pointer">Hapus Token Tersimpan</button>
                            @endif
                        </div>
                        <input id="jg-tg-token" type="password" name="bot_token" autocomplete="new-password"
                               placeholder="{{ $telegram['masked_token'] !== '' ? 'Biarkan kosong untuk mempertahankan token (' . $telegram['masked_token'] . ')' : 'Contoh: 7123456789:AAH...' }}"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900">
                        <p class="text-[11px] text-slate-500 mt-1">
                            @if($telegram['token_source'] === 'database')
                                Tersimpan terenkripsi di database: <code>{{ $telegram['masked_token'] }}</code>.
                            @elseif($telegram['token_source'] === 'env')
                                Menggunakan fallback <code>.env</code>: <code>{{ $telegram['masked_token'] }}</code>.
                            @else
                                Belum ada Bot Token tersimpan.
                            @endif
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="jg-tg-chat" class="block text-xs font-bold text-slate-700 mb-1.5">Chat ID Tujuan (Pribadi / Grup)</label>
                            <input id="jg-tg-chat" type="text" name="chat_id" value="{{ old('chat_id', $telegram['chat_id']) }}"
                                   placeholder="Contoh: 123456789 atau -100..."
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900">
                        </div>
                        <div>
                            <label for="jg-tg-thread" class="block text-xs font-bold text-slate-700 mb-1.5">Topic / Thread ID (Opsional)</label>
                            <input id="jg-tg-thread" type="text" name="thread_id" value="{{ old('thread_id', $telegram['thread_id']) }}"
                                   placeholder="Kosongkan jika bukan grup bertopik"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900">
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-4 text-xs font-bold text-slate-700 pt-1">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="notify_on_bug" value="1" @checked($telegram['notify_on_bug']) class="rounded text-emerald-600"> Notifikasi Bug
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="notify_on_suggestion" value="1" @checked($telegram['notify_on_suggestion']) class="rounded text-emerald-600"> Notifikasi Saran Fitur
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="notify_on_maintenance" value="1" @checked($telegram['notify_on_maintenance']) class="rounded text-emerald-600"> Notifikasi Status Maintenance
                        </label>
                    </div>

                    <div class="flex flex-wrap gap-2.5 pt-3 border-t border-slate-100">
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-xs transition cursor-pointer">
                            💾 Simpan Pengaturan Telegram
                        </button>
                        <button type="submit" formaction="{{ route('admin.feedback.telegram.test') }}" formmethod="POST"
                                class="px-4 py-2.5 rounded-xl bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 text-sm font-bold transition cursor-pointer">
                            ✈️ Uji Kirim Pesan Telegram
                        </button>
                    </div>
                </form>

                @if($hasSavedDbToken)
                    <form id="clear-tg-token-form" method="POST" action="{{ route('admin.feedback.telegram.clear-token') }}" class="hidden"
                          onsubmit="return confirm('Hapus Bot Token yang tersimpan di database?');">
                        @csrf
                        @method('DELETE')
                    </form>
                @endif
            </div>

            <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-2xs">
                <h3 class="text-base font-extrabold text-slate-900 mb-2">Panduan Setup Bot Telegram</h3>
                <ol class="list-decimal pl-5 space-y-2.5 text-xs sm:text-sm text-slate-600 leading-relaxed">
                    <li>Buka Telegram → cari <strong>@BotFather</strong> → kirim <code>/newbot</code> → salin <strong>Bot Token</strong>.</li>
                    <li>Klik <strong>Start</strong> pada bot Anda lalu cek Chat ID melalui <strong>@userinfobot</strong> (atau tambahkan bot ke Grup Pengelola dan pakai Chat ID grup <code>-100...</code>).</li>
                    <li>Tempel Token &amp; Chat ID pada form di samping, centang aktif, lalu klik <strong>Uji Kirim Pesan Telegram</strong> (jika uji berhasil, pengaturan otomatis tersimpan &amp; aktif) atau klik <strong>Simpan Pengaturan Telegram</strong>.</li>
                </ol>
            </div>
        </div>
    @endif
</div>
@endsection
