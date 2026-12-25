@extends('layouts.app')

@section('title', $isAdminGuide ? 'Panduan Portal Admin & Wakasek' : 'Panduan Portal Guru')
@section('page_title', $isAdminGuide ? 'Buku Panduan Portal Admin & Wakasek' : 'Buku Panduan Portal Guru')
@section('page_subtitle', $isAdminGuide
    ? 'Panduan urutan setup awal semester, monitoring administrasi guru, supervisi modul ajar, dan backup database.'
    : 'Panduan langkah demi langkah yang mudah dipahami untuk mengelola Jadwal, Absensi, Jurnal Harian, Nilai, Sharing Murid, dan Modul Ajar.')

@section('content')
<div class="max-w-5xl mx-auto space-y-4"
     x-data="{
        query: '',
        matchedCount: null,
        totalSections: 0,
        init() {
            this.$nextTick(() => {
                this.totalSections = this.$refs.guideBody
                    ? this.$refs.guideBody.querySelectorAll('section.chapter, section.cheatsheet-page, section.checklist-page').length
                    : 0;
            });
        },
        filterChapters() {
            const root = this.$refs.guideBody;
            if (!root) return;
            const q = this.query.trim().toLowerCase();
            const toc = root.querySelector('section.toc-section');
            const sections = root.querySelectorAll('section.chapter, section.cheatsheet-page, section.checklist-page');

            if (q === '') {
                if (toc) toc.style.display = '';
                sections.forEach((sec) => { sec.style.display = ''; });
                this.matchedCount = null;
                return;
            }

            if (toc) toc.style.display = 'none';
            let hits = 0;
            sections.forEach((sec) => {
                const text = (sec.innerText || sec.textContent || '').toLowerCase();
                const match = text.includes(q);
                sec.style.display = match ? '' : 'none';
                if (match) hits++;
            });
            this.matchedCount = hits;
        },
        clearSearch() {
            this.query = '';
            this.filterChapters();
        }
     }">

    {{-- Tab Switcher Khusus Admin (Akses Panduan Guru & Panduan Admin dalam 1 Klik) --}}
    @if(auth()->user()->isAdmin())
        <div class="bg-white rounded-2xl border border-slate-200 p-3 shadow-2xs flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex p-1 bg-slate-100 rounded-xl border border-slate-200/80 gap-1">
                <a href="{{ route('guide.guru') }}"
                   class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ ! $isAdminGuide ? 'bg-white text-emerald-700 shadow-2xs border border-slate-200/70' : 'text-slate-600 hover:text-slate-900' }}">
                    <span>📘</span>
                    <span>Panduan Portal Guru</span>
                </a>
                <a href="{{ route('admin.guide.admin') }}"
                   class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ $isAdminGuide ? 'bg-white text-teal-800 shadow-2xs border border-slate-200/70' : 'text-slate-600 hover:text-slate-900' }}">
                    <span>🛡️</span>
                    <span>Panduan Portal Admin &amp; Wakasek</span>
                </a>
            </div>
            <div class="text-[11px] text-slate-500 pr-1">
                Sebagai <strong>Admin / Wakasek</strong>, Anda dapat membaca kedua buku panduan di sini.
            </div>
        </div>
    @endif

    {{-- Header Banner + Pencarian Topik + Tombol Versi Cetak PDF --}}
    <div class="rounded-2xl p-5 sm:p-6 text-white shadow-sm {{ $isAdminGuide ? 'bg-gradient-to-r from-slate-900 via-slate-800 to-teal-800' : 'bg-gradient-to-r from-slate-900 via-emerald-900 to-emerald-700' }}">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="space-y-1.5 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-white/15 border border-white/20 text-[11px] font-extrabold uppercase tracking-wider text-emerald-200">
                        {{ $isAdminGuide ? 'Portal Admin & Wakasek' : 'Portal Guru' }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-400 text-slate-950 text-[11px] font-black font-mono">
                        v{{ $appVersion }}
                    </span>
                </div>
                <h2 class="text-lg sm:text-xl font-extrabold tracking-tight">
                    {{ $isAdminGuide ? 'Guide Book JurnalGuru — Administrator & Wakasek Kurikulum' : 'Guide Book JurnalGuru — Pengguna Portal Guru' }}
                </h2>
                <p class="text-xs text-slate-200/90 max-w-2xl leading-relaxed">
                    {{ $isAdminGuide
                        ? 'Ikuti urutan persiapan awal semester (Langkah 1 s.d. 6), monitoring harian, verifikasi Modul Ajar, serta panduan Backup & Restore Database.'
                        : 'Panduan sederhana dan berurutan mulai dari pasang TTD Digital, Absensi (termasuk Mode HP), Jurnal Harian, Nilai, Sharing Murid, hingga cetak Bundel PDF/Excel.' }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="#daftar-isi"
                   class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-bold transition inline-flex items-center gap-1.5">
                    <span>📑</span>
                    <span>Daftar Isi</span>
                </a>
                <a href="{{ $printUrl }}"
                   target="_blank"
                   rel="noopener"
                   class="px-4 py-2 rounded-xl bg-white text-slate-900 hover:bg-emerald-50 text-xs font-extrabold shadow-xs transition inline-flex items-center gap-1.5">
                    <span>🖨️</span>
                    <span>Versi Cetak / Simpan PDF</span>
                </a>
            </div>
        </div>

        {{-- Pencarian Topik Cepat --}}
        <div class="mt-4 pt-4 border-t border-white/15 flex flex-col sm:flex-row sm:items-center gap-2.5">
            <div class="relative flex-1">
                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text"
                       x-model="query"
                       @input="filterChapters()"
                       placeholder="{{ $isAdminGuide ? 'Cari topik di panduan... (misal: bentrok, backup, KKTP, NISN, reset sandi)' : 'Cari topik di panduan... (misal: Mode HP, absensi, nilai 0, lupa sandi, cetak PDF)' }}"
                       class="w-full rounded-xl bg-white text-slate-900 placeholder:text-slate-400 pl-10 pr-20 py-2.5 text-xs font-medium border border-white/30 focus:outline-none focus:ring-2 focus:ring-emerald-300">
                <button type="button"
                        x-show="query.trim() !== ''"
                        x-cloak
                        @click="clearSearch()"
                        class="absolute right-2 top-1/2 -translate-y-1/2 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold cursor-pointer">
                    Reset
                </button>
            </div>
            <div x-show="matchedCount !== null" x-cloak class="text-xs font-bold text-emerald-200 shrink-0">
                <span x-text="matchedCount > 0 ? (`Ditemukan di ${matchedCount} bagian`) : 'Topik tidak ditemukan'"></span>
            </div>
        </div>
    </div>

    {{-- Pesan Jika Pencarian Tidak Menemukan Hasil --}}
    <div x-show="matchedCount === 0" x-cloak class="bg-white rounded-2xl border border-amber-200 p-6 text-center space-y-2 shadow-2xs">
        <div class="text-2xl">🔎</div>
        <div class="text-sm font-bold text-slate-900">Topik "<span x-text="query"></span>" tidak ditemukan pada panduan ini.</div>
        <p class="text-xs text-slate-500">Coba kata kunci lebih singkat seperti <em>absensi</em>, <em>jurnal</em>, <em>nilai</em>, <em>TTD</em>, <em>jadwal</em>, atau <em>PDF</em>.</p>
        <button type="button" @click="clearSearch()" class="mt-1 px-4 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">
            Tampilkan Semua Bab
        </button>
    </div>

    {{-- Konten Utama Buku Panduan (Tersinkron Langsung dari docs/GUIDEBOOK_*.html) --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs p-5 sm:p-8 lg:p-10 guidebook-prose {{ $isAdminGuide ? 'guidebook-admin' : 'guidebook-guru' }}"
         x-ref="guideBody">
        {!! $guideContentHtml !!}
    </div>
</div>

<style>
    .guidebook-prose {
        color: #1e293b;
        font-size: 14px;
        line-height: 1.7;
    }
    .guidebook-prose section {
        scroll-margin-top: 84px;
    }
    .guidebook-prose .toc-title {
        margin: 0 0 6px;
        font-size: 1.35rem;
        font-weight: 800;
        color: #0f172a;
    }
    .guidebook-prose .toc-desc {
        margin: 0 0 18px;
        font-size: 12.5px;
        color: #475569;
    }
    .guidebook-prose .toc-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 6px;
        margin-bottom: 22px;
    }
    .guidebook-prose .toc-link {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 9px 14px;
        border-radius: 10px;
        text-decoration: none;
        color: #0f172a;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        font-size: 13px;
        font-weight: 600;
        transition: background 0.15s, border-color 0.15s, color 0.15s;
    }
    .guidebook-prose .toc-link:hover {
        background: #ecfdf5;
        border-color: #a7f3d0;
        color: #065f46;
    }
    .guidebook-prose .toc-num {
        display: inline-block;
        min-width: 82px;
        font-size: 10.5px;
        font-weight: 800;
        text-transform: uppercase;
        color: #065f46;
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        border-radius: 6px;
        padding: 2px 8px;
        text-align: center;
        flex-shrink: 0;
    }
    .guidebook-admin .toc-num {
        color: #115e59;
        background: #f0fdfa;
        border-color: #99f6e4;
    }
    .guidebook-prose .toc-text {
        flex: 1;
    }
    .guidebook-prose .flow-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 18px;
        margin: 18px 0 24px;
    }
    .guidebook-prose .flow-title {
        font-size: 12px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #065f46;
        margin: 0 0 12px;
    }
    .guidebook-prose .flow-steps {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
        gap: 10px;
    }
    .guidebook-prose .flow-step {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-top: 3px solid #059669;
        border-radius: 10px;
        padding: 10px 12px;
        font-size: 12px;
        line-height: 1.42;
    }
    .guidebook-admin .flow-step {
        border-top-color: #0f766e;
    }
    .guidebook-prose .flow-step b {
        display: block;
        color: #065f46;
        font-size: 11px;
        margin-bottom: 3px;
    }
    .guidebook-prose .chapter {
        padding-top: 22px;
        margin-top: 26px;
        border-top: 2px solid #e2e8f0;
    }
    .guidebook-prose .chapter-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        margin-bottom: 14px;
    }
    .guidebook-prose .chapter-pill {
        background: #059669;
        color: #ffffff;
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        padding: 4px 10px;
        border-radius: 8px;
        white-space: nowrap;
    }
    .guidebook-admin .chapter-pill {
        background: #0f172a;
        color: #5eead4;
    }
    .guidebook-prose h2 {
        margin: 0;
        font-size: 1.25rem;
        line-height: 1.3;
        color: #0f172a;
        font-weight: 800;
    }
    .guidebook-prose h3 {
        margin: 18px 0 8px;
        font-size: 0.98rem;
        color: #065f46;
        font-weight: 800;
    }
    .guidebook-admin h3 {
        color: #115e59;
    }
    .guidebook-prose p {
        margin: 0 0 11px;
    }
    .guidebook-prose ul {
        list-style-type: disc;
        margin: 0 0 14px;
        padding-left: 22px;
    }
    .guidebook-prose ol {
        list-style-type: decimal;
        margin: 0 0 14px;
        padding-left: 22px;
    }
    .guidebook-prose li {
        margin-bottom: 6px;
    }
    .guidebook-prose li > ul,
    .guidebook-prose li > ol {
        margin-top: 6px;
        margin-bottom: 6px;
    }
    .guidebook-prose .ui-btn {
        display: inline-block;
        padding: 1px 8px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 700;
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        color: #0f172a;
        white-space: nowrap;
    }
    .guidebook-prose .ui-btn-emerald { background: #ecfdf5; border-color: #6ee7b7; color: #065f46; }
    .guidebook-prose .ui-btn-indigo { background: #eef2ff; border-color: #c7d2fe; color: #4338ca; }
    .guidebook-prose .ui-btn-amber { background: #fffbeb; border-color: #fcd34d; color: #92400e; }
    .guidebook-prose .ui-btn-rose { background: #fff1f2; border-color: #fda4af; color: #9f1239; }
    .guidebook-prose .ui-btn-dark { background: #0f172a; border-color: #0f172a; color: #ffffff; }
    .guidebook-prose .ui-btn-sky { background: #f0f9ff; border-color: #7dd3fc; color: #075985; }
    .guidebook-prose code {
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-size: 12px;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 5px;
        padding: 1px 5px;
        color: #0f172a;
    }
    .guidebook-prose .callout {
        border-radius: 12px;
        padding: 13px 16px;
        margin: 14px 0;
        font-size: 13px;
    }
    .guidebook-prose .callout-title {
        font-weight: 800;
        margin-bottom: 5px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .guidebook-prose .callout-tip {
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        border-left: 4px solid #059669;
        color: #064e3b;
    }
    .guidebook-prose .callout-hp {
        background: #f0f9ff;
        border: 1px solid #bae6fd;
        border-left: 4px solid #0284c7;
        color: #0c4a6e;
    }
    .guidebook-prose .callout-info {
        background: #eef2ff;
        border: 1px solid #c7d2fe;
        border-left: 4px solid #4338ca;
        color: #312e81;
    }
    .guidebook-prose .callout-warn {
        background: #fffbeb;
        border: 1px solid #fde68a;
        border-left: 4px solid #d97706;
        color: #78350f;
    }
    .guidebook-prose .callout-danger {
        background: #fff1f2;
        border: 1px solid #fecdd3;
        border-left: 4px solid #be123c;
        color: #881337;
    }
    .guidebook-prose .callout-screenshot {
        display: none;
    }
    .guidebook-prose table {
        width: 100%;
        border-collapse: collapse;
        margin: 12px 0 16px;
        font-size: 13px;
        display: block;
        overflow-x: auto;
    }
    .guidebook-prose thead,
    .guidebook-prose tbody,
    .guidebook-prose tr {
        width: 100%;
    }
    @media (min-width: 640px) {
        .guidebook-prose table {
            display: table;
        }
    }
    .guidebook-prose th,
    .guidebook-prose td {
        border: 1px solid #cbd5e1;
        padding: 9px 12px;
        text-align: left;
        vertical-align: top;
    }
    .guidebook-prose th {
        background: #f1f5f9;
        color: #0f172a;
        font-weight: 800;
        font-size: 12px;
    }
    .guidebook-prose .badge-zero {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 6px;
        background: #fff1f2;
        border: 1px solid #fecdd3;
        color: #be123c;
        font-weight: 700;
        font-size: 11.5px;
    }
    .guidebook-prose .badge-ungraded {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 6px;
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #b45309;
        font-weight: 700;
        font-size: 11.5px;
    }
    .guidebook-prose .cheatsheet-page,
    .guidebook-prose .checklist-page {
        margin-top: 28px;
        padding-top: 22px;
        border-top: 2px solid #e2e8f0;
    }
    .guidebook-prose .cs-banner {
        background: linear-gradient(135deg, #065f46, #059669);
        color: #ffffff;
        border-radius: 14px;
        padding: 16px 20px;
        margin-bottom: 14px;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
    }
    .guidebook-prose .cl-banner {
        background: linear-gradient(135deg, #0f172a, #0f766e);
        color: #ffffff;
        border-radius: 14px;
        padding: 16px 20px;
        margin-bottom: 14px;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
    }
    .guidebook-prose .cs-banner h2,
    .guidebook-prose .cl-banner h2 {
        color: #ffffff;
        font-size: 1.15rem;
    }
    .guidebook-prose .cs-grid {
        display: grid;
        grid-template-columns: repeat(1, minmax(0, 1fr));
        gap: 12px;
    }
    @media (min-width: 768px) {
        .guidebook-prose .cs-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .guidebook-prose .cs-full {
            grid-column: 1 / -1;
        }
    }
    .guidebook-prose .cs-card {
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        padding: 13px 15px;
        background: #ffffff;
        font-size: 12.5px;
        line-height: 1.55;
    }
    .guidebook-prose .cs-card h4 {
        margin: 0 0 8px;
        font-size: 13px;
        font-weight: 800;
        color: #065f46;
        border-bottom: 1px solid #e2e8f0;
        padding-bottom: 5px;
    }
    .guidebook-prose .cl-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: grid;
        gap: 8px;
    }
    .guidebook-prose .cl-item {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 10px 13px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        background: #ffffff;
        font-size: 12.5px;
        line-height: 1.5;
    }
    .guidebook-prose .cl-box {
        font-size: 16px;
        line-height: 1.1;
        color: #115e59;
        font-weight: 800;
        flex-shrink: 0;
    }
    .guidebook-prose .book-footer {
        margin-top: 28px;
        padding: 14px 16px;
        background: #f8fafc;
        border-top: 2px solid #e2e8f0;
        border-radius: 12px;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 8px;
        font-size: 12px;
        color: #475569;
    }
</style>
@endsection
