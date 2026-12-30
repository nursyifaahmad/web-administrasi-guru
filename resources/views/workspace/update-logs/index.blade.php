@extends('layouts.app')

@section('title', 'Log Update & Catatan Rilis')
@section('page_title', 'Log Update & Catatan Rilis')
@section('page_subtitle', 'Riwayat resmi pembaruan fitur, peningkatan kinerja, dan perbaikan patch JurnalGuru.')

@section('content')
<div class="space-y-5">
    {{-- Banner Header --}}
    <div class="rounded-2xl bg-gradient-to-r from-slate-900 via-emerald-900 to-teal-800 p-6 text-white shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/20 text-xs font-bold text-emerald-200 mb-2">
                <span>Changelog Resmi Sistem</span>
            </div>
            <h2 class="text-xl font-extrabold tracking-tight">Riwayat Pembaruan JurnalGuru</h2>
            <p class="text-sm text-emerald-100/90 mt-1">Setiap rilis fitur baru dan perbaikan bug tercatat otomatis agar Guru &amp; Admin selalu mengetahui pembaruan terbaru.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <span class="px-3.5 py-2 rounded-xl bg-white/15 border border-white/25 text-xs font-extrabold">Versi Aktif: {{ $appVersion }}</span>
            <span class="px-3.5 py-2 rounded-xl bg-white/10 border border-white/20 text-xs font-bold">{{ $totalReleases }} Rilis Tercatat</span>
        </div>
    </div>

    {{-- Filter & Pencarian --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3 shadow-2xs">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('update-logs.index', array_filter(['q' => $searchQuery])) }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-bold border transition {{ $activeType === 'all' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-50 text-slate-700 border-slate-200 hover:border-emerald-400' }}">
                Semua ({{ $totalReleases }})
            </a>
            <a href="{{ route('update-logs.index', array_filter(['type' => 'minor', 'q' => $searchQuery])) }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-bold border transition {{ $activeType === 'minor' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-50 text-slate-700 border-slate-200 hover:border-emerald-400' }}">
                ✨ Fitur Baru ({{ $minorCount }})
            </a>
            <a href="{{ route('update-logs.index', array_filter(['type' => 'patch', 'q' => $searchQuery])) }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-bold border transition {{ $activeType === 'patch' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-50 text-slate-700 border-slate-200 hover:border-emerald-400' }}">
                🛠️ Perbaikan / Patch ({{ $patchCount }})
            </a>
        </div>

        <form method="GET" action="{{ route('update-logs.index') }}" class="flex items-center gap-2 w-full sm:w-auto">
            @if($activeType !== 'all')
                <input type="hidden" name="type" value="{{ $activeType }}">
            @endif
            <input type="search"
                   name="q"
                   value="{{ $searchQuery }}"
                   placeholder="Cari versi atau fitur..."
                   class="w-full sm:w-64 rounded-xl border border-slate-300 px-3.5 py-1.5 text-sm text-slate-800 focus:border-emerald-500 focus:ring-emerald-500">
            <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition cursor-pointer">Cari</button>
        </form>
    </div>

    {{-- Linimasa Rilis --}}
    <div class="space-y-4">
        @forelse($entries as $idx => $entry)
            @php
                $isLatest = $idx === 0 && $activeType === 'all' && $searchQuery === '';
                $typeColor = match ($entry['type']) {
                    'major' => 'bg-rose-100 text-rose-800',
                    'minor' => 'bg-sky-100 text-sky-800',
                    default => 'bg-amber-100 text-amber-800',
                };
            @endphp
            <article class="bg-white rounded-2xl border {{ $isLatest ? 'border-emerald-400 ring-2 ring-emerald-100' : 'border-slate-200' }} p-5 shadow-2xs">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-3 border-b border-slate-100">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-lg font-extrabold text-slate-900 font-mono">{{ $entry['version'] }}</span>
                        @if($isLatest)
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-600 text-white">TERBARU</span>
                        @endif
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $typeColor }}">{{ $entry['type_label'] }}</span>
                    </div>
                    <span class="text-xs font-semibold text-slate-500">📅 {{ $entry['formatted_date'] }}</span>
                </div>

                @if($entry['summary_html'] !== '')
                    <p class="text-sm text-slate-700 leading-relaxed mb-3">{!! $entry['summary_html'] !!}</p>
                @endif

                @foreach($entry['sections'] as $section)
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-emerald-700 mt-3 mb-2">{{ $section['title'] }}</h3>
                    <ul class="list-disc pl-5 space-y-1.5 text-sm text-slate-700 leading-relaxed">
                        @foreach($section['items'] as $itemHtml)
                            <li>{!! $itemHtml !!}</li>
                        @endforeach
                    </ul>
                @endforeach
            </article>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                Tidak ada catatan pembaruan yang sesuai dengan filter atau pencarian Anda.
            </div>
        @endforelse
    </div>
</div>
@endsection
