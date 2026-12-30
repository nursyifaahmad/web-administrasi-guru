@extends('layouts.app')

@section('title', 'Pengaduan & Saran Fitur')
@section('page_title', 'Pengaduan Bug & Saran Fitur')
@section('page_subtitle', 'Sampaikan kendala teknis atau usulan fitur baru untuk JurnalGuru — langsung diteruskan ke Bot Telegram Pengelola.')

@section('content')
<div class="space-y-6">
    {{-- Form Kirim Laporan --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-2xs">
        <div class="border-b border-slate-100 pb-4 mb-5">
            <h2 class="text-base font-extrabold text-slate-900">Buat Laporan Bug atau Usulan Fitur Baru</h2>
            <p class="text-xs text-slate-500 mt-1">Setiap laporan otomatis mendapatkan kode tiket (<code>JG-...</code>), diteruskan ke Bot Telegram Pengelola, dan balasannya dapat Anda pantau di bawah.</p>
        </div>

        <form method="POST" action="{{ route('feedback.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label for="fb-category" class="block text-xs font-bold text-slate-700 mb-1.5">Jenis Laporan <span class="text-rose-600">*</span></label>
                    <select id="fb-category" name="category" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-emerald-500 focus:ring-emerald-500">
                        @foreach($categories as $k => $lbl)
                            <option value="{{ $k }}" @selected(old('category', 'bug') === $k)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="fb-priority" class="block text-xs font-bold text-slate-700 mb-1.5">Tingkat Urgensi <span class="text-rose-600">*</span></label>
                    <select id="fb-priority" name="priority" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-emerald-500 focus:ring-emerald-500">
                        @foreach($priorities as $k => $lbl)
                            <option value="{{ $k }}" @selected(old('priority', 'normal') === $k)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="fb-module" class="block text-xs font-bold text-slate-700 mb-1.5">Menu / Bagian Terkait</label>
                    <select id="fb-module" name="module_area" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-emerald-500 focus:ring-emerald-500">
                        @foreach($modules as $mod)
                            <option value="{{ $mod }}" @selected(old('module_area') === $mod)>{{ $mod }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="fb-title" class="block text-xs font-bold text-slate-700 mb-1.5">Judul Singkat Laporan / Saran <span class="text-rose-600">*</span></label>
                <input id="fb-title" type="text" name="title" value="{{ old('title') }}" required maxlength="180"
                       placeholder="Contoh: Rekap nilai PDF kepotong saat nama murid terlalu panjang"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-emerald-500 focus:ring-emerald-500">
                @error('title') <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="fb-description" class="block text-xs font-bold text-slate-700 mb-1.5">Penjelasan Detail / Kronologi <span class="text-rose-600">*</span></label>
                <textarea id="fb-description" name="description" rows="4" required maxlength="4000"
                          placeholder="Tuliskan detail kendala, menu yang dibuka, atau usulan fitur yang diharapkan..."
                          class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-emerald-500 focus:ring-emerald-500">{{ old('description') }}</textarea>
                @error('description') <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="fb-screenshot" class="block text-xs font-bold text-slate-700 mb-1.5">Lampiran Screenshot Bukti (Opsional — JPG/PNG/WebP, maks. 4 MB)</label>
                <input id="fb-screenshot" type="file" name="screenshot" accept="image/png,image/jpeg,image/webp"
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-700 bg-slate-50">
                @error('screenshot') <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-xs transition cursor-pointer">
                    <span>📩 Kirim Laporan Sekarang</span>
                </button>
            </div>
        </form>
    </div>

    {{-- Riwayat Laporan Saya --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-2xs">
        <div class="border-b border-slate-100 pb-4 mb-4">
            <h2 class="text-base font-extrabold text-slate-900">Riwayat Laporan &amp; Tanggapan Admin ({{ $reports->count() }})</h2>
            <p class="text-xs text-slate-500 mt-0.5">Pantau status perkembangan tiket dan tanggapan resmi Administrator di sini.</p>
        </div>

        <div class="space-y-3.5">
            @forelse($reports as $report)
                @php
                    $statusBadge = match ($report->status) {
                        'new' => 'bg-rose-100 text-rose-800',
                        'in_progress' => 'bg-amber-100 text-amber-800',
                        'resolved' => 'bg-emerald-100 text-emerald-800',
                        default => 'bg-slate-200 text-slate-700',
                    };
                    $catBadge = match ($report->category) {
                        'bug' => 'bg-orange-100 text-orange-800',
                        'suggestion' => 'bg-sky-100 text-sky-800',
                        default => 'bg-purple-100 text-purple-800',
                    };
                @endphp
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <code class="text-xs font-extrabold text-emerald-700">{{ $report->ticket_code }}</code>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $catBadge }}">{{ $report->category_label }}</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $statusBadge }}">{{ $report->status_label }}</span>
                        </div>
                        <span class="text-xs text-slate-500">{{ $report->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</span>
                    </div>

                    <div class="text-sm font-extrabold text-slate-900">{{ $report->title }}</div>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed whitespace-pre-line">{{ $report->description }}</p>

                    @if($report->screenshot_path)
                        <div>
                            <a href="{{ route('feedback.screenshot', $report) }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700 hover:underline">
                                🖼️ Lihat Screenshot Lampiran
                            </a>
                        </div>
                    @endif

                    @if($report->admin_reply)
                        <div class="mt-2 rounded-xl bg-emerald-50 border border-emerald-200 p-3 text-xs sm:text-sm text-emerald-900">
                            <div class="font-extrabold mb-1">
                                💬 Tanggapan Admin ({{ $report->replier?->name ?? 'Administrator' }} &bull; {{ $report->replied_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB):
                            </div>
                            <div class="whitespace-pre-line">{{ $report->admin_reply }}</div>
                        </div>
                    @endif
                </div>
            @empty
                <div class="text-center py-8 text-sm text-slate-500">Anda belum pernah mengirim laporan pengaduan atau saran fitur.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
