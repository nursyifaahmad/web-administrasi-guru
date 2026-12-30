@extends('layouts.app')

@section('title', 'Dashboard — ' . $teacher->name)
@section('page_title', 'Dashboard')
@section('page_subtitle', 'Ringkasan jadwal hari ini, kelengkapan jurnal/absensi, dan rata-rata nilai kelas untuk ' . $teacher->name . ' — ' . ($academicYear?->full_label ?? '-'))

@section('content')
<div class="space-y-5 print:hidden">

    {{-- Banner Pintar: KBM Hari Ini (Quick Glance) --}}
    <div class="rounded-2xl border p-4 md:p-5 shadow-2xs transition {{ $todayClasses->isNotEmpty() ? 'bg-gradient-to-r from-emerald-900 via-emerald-800 to-slate-900 text-white border-emerald-700/60' : 'bg-slate-900 text-slate-200 border-slate-800' }}">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-3 pb-3 border-b border-white/10">
            <div class="flex items-center gap-2.5">
                <span class="w-3 h-3 rounded-full {{ $todayClasses->isNotEmpty() ? 'bg-emerald-400 animate-pulse' : 'bg-slate-500' }}"></span>
                <h3 class="text-sm font-extrabold uppercase tracking-wide">
                    Jadwal KBM Hari Ini: <span class="text-amber-300">{{ $todayDayName }}, {{ \App\Support\IndonesianDate::formatLong($today) }}</span>
                </h3>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                {{-- Dropdown Pemilih Guru (Khusus Akun Admin) --}}
                @if(auth()->user()->isAdmin() && $allTeachers->count() > 1)
                    <form method="GET" action="{{ route('schedules.index') }}" class="flex items-center">
                        <select name="teacher_id" onchange="this.form.submit()"
                                title="Pilih Guru"
                                class="rounded-full border border-white/25 bg-white/10 text-white text-xs font-bold px-3 py-1 focus:ring-emerald-400 focus:border-emerald-400 cursor-pointer">
                            @foreach($allTeachers as $t)
                                <option value="{{ $t->id }}" class="text-slate-900" @selected($t->id === $teacher->id)>
                                    {{ $t->name }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif

                @if($todayClasses->isNotEmpty())
                    <span class="px-2.5 py-1 rounded-full bg-emerald-500/20 text-emerald-200 border border-emerald-400/30 font-bold">
                        Ada {{ $todayClasses->count() }} Kelas Mengajar Hari Ini
                    </span>
                @else
                    <span class="px-2.5 py-1 rounded-full bg-slate-800 text-slate-400 font-medium">
                        Tidak Ada Jadwal Mengajar Hari Ini
                    </span>
                @endif

                <button type="button" onclick="window.print()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-white text-slate-900 hover:bg-emerald-50 font-bold text-xs shadow-xs transition cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Jadwal Mingguan</span>
                </button>
            </div>
        </div>

        @if($todayClasses->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($todayClasses as $cls)
                    <div class="rounded-xl bg-white/10 backdrop-blur-xs border border-white/15 p-3.5 flex flex-col justify-between gap-3 hover:bg-white/15 transition">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2 py-0.5 rounded-lg bg-emerald-500 text-slate-950 font-black text-xs">
                                    Kelas {{ $cls->class_name }}
                                </span>
                                <span class="text-[11px] text-emerald-200 font-semibold truncate">
                                    {{ $cls->subject->name ?? '-' }}
                                </span>
                            </div>
                            <div class="mt-2 text-xs font-bold text-amber-200 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>{{ $cls->scheduleForDay($todayDayOfWeek) ?: 'Jadwal Jam Reguler' }}</span>
                            </div>
                            <div class="mt-1 text-[11px] text-slate-300">
                                Wali Kelas: {{ $cls->homeroom_teacher_name ?: '-' }} &bull; {{ $cls->activeStudents->count() }} Siswa
                            </div>
                        </div>

                        <div class="pt-2 border-t border-white/10 grid grid-cols-3 gap-1.5 text-[11px]">
                            <a href="{{ route('journals.index', $cls) }}"
                               class="py-1.5 px-1 rounded-lg bg-white text-slate-900 font-bold hover:bg-emerald-50 text-center transition truncate">
                                📝 Jurnal
                            </a>
                            <a href="{{ route('attendances.index', $cls) }}"
                               class="py-1.5 px-1 rounded-lg bg-emerald-500 text-slate-950 font-extrabold hover:bg-emerald-400 text-center transition truncate">
                                📋 Absensi
                            </a>
                            <a href="{{ route('grades.index', $cls) }}"
                               class="py-1.5 px-1 rounded-lg bg-white/20 text-white font-bold hover:bg-white/30 text-center transition truncate">
                                📊 Nilai
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-xs text-slate-400 leading-relaxed">
                Hari ini tidak ada kelas tatap muka yang terjadwal. Anda dapat memanfaatkan waktu untuk menyusun administrasi, memeriksa tugas peserta didik, atau kegiatan akademik lainnya.
            </p>
        @endif
    </div>

    {{-- Kartu Statistik Ringkas (4 KPI) --}}
    @php
        $totalMissing = (int) ($missingSummary['total_missing_items'] ?? 0);
        $missingJ = (int) ($missingSummary['total_missing_journals'] ?? 0);
        $missingA = (int) ($missingSummary['total_missing_attendances'] ?? 0);
    @endphp
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 print:hidden">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            </div>
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase text-slate-400 truncate">Total Kelas Diampu</div>
                <div class="text-lg font-black text-slate-900">{{ $classes->count() }} <span class="text-xs font-semibold text-slate-500">Buku</span></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            </div>
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase text-slate-400 truncate">Total Peserta Didik</div>
                <div class="text-lg font-black text-slate-900">{{ $totalStudents }} <span class="text-xs font-semibold text-slate-500">Siswa</span></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border {{ $totalMissing > 0 ? 'border-amber-300 bg-amber-50/40' : 'border-emerald-200 bg-emerald-50/30' }} p-4 shadow-2xs flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl {{ $totalMissing > 0 ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700' }} flex items-center justify-center shrink-0">
                @if($totalMissing > 0)
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/></svg>
                @else
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                @endif
            </div>
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase text-slate-400 truncate">Jurnal / Absen Terlewat</div>
                @if($totalMissing > 0)
                    <div class="text-lg font-black text-amber-700">{{ $totalMissing }} <span class="text-[11px] font-bold text-slate-600">(J:{{ $missingJ }} &bull; A:{{ $missingA }})</span></div>
                @else
                    <div class="text-lg font-black text-emerald-700">Lengkap</div>
                @endif
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            </div>
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase text-slate-400 truncate">Rata-Rata Nilai Kelas</div>
                @if($overallAverage !== null)
                    <div class="text-lg font-black text-slate-900">{{ number_format($overallAverage, 2) }} <span class="text-xs font-semibold text-slate-500">NA</span></div>
                @else
                    <div class="text-sm font-bold text-slate-500">Belum Dinilai</div>
                @endif
            </div>
        </div>
    </div>

    {{-- 2 Panel Monitoring Dashboard --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start print:hidden">
        {{-- Panel Kiri: Jurnal & Absensi yang Belum Diisi (Tanggal Terlewat) --}}
        <section class="xl:col-span-6 bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900">Jurnal &amp; Absensi Belum Diisi</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Daftar tanggal KBM yang sudah terlewat tanpa catatan jurnal atau absensi.</p>
                </div>
                @if($totalMissing > 0)
                    <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 border border-amber-200 text-[11px] font-extrabold shrink-0">
                        {{ $missingSummary['affected_classes'] }} Kelas Perlu Dilengkapi
                    </span>
                @else
                    <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-extrabold shrink-0">
                        Semua Lengkap
                    </span>
                @endif
            </div>

            <div class="p-4 sm:p-5">
                @if($classOverdueList->isEmpty())
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-6 text-center space-y-1.5">
                        <div class="w-10 h-10 mx-auto rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <div class="text-sm font-extrabold text-emerald-900">Seluruh Jurnal &amp; Absensi Sudah Lengkap!</div>
                        <p class="text-xs text-emerald-800/80">Tidak ada tanggal KBM terlewat yang belum terisi pada periode pemantauan.</p>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach($classOverdueList as $item)
                            @php
                                $ovCls = $item['class'];
                                $mJournals = $item['missing_journals'];
                                $mAtts = $item['missing_attendances'];
                            @endphp
                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3.5 space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="px-2 py-0.5 rounded-lg bg-slate-900 text-white text-[11px] font-extrabold shrink-0">
                                            Kelas {{ $ovCls->class_name }}
                                        </span>
                                        <span class="text-xs font-bold text-slate-700 truncate">{{ $ovCls->subject->name ?? '-' }}</span>
                                    </div>
                                    <div class="flex items-center gap-1.5 text-[10px] font-extrabold shrink-0">
                                        @if($item['missing_journal_count'] > 0)
                                            <span class="px-2 py-0.5 rounded-md bg-rose-100 text-rose-800 border border-rose-200">
                                                Jurnal: {{ $item['missing_journal_count'] }}
                                            </span>
                                        @endif
                                        @if($item['missing_attendance_count'] > 0)
                                            <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 border border-amber-200">
                                                Absen: {{ $item['missing_attendance_count'] }}
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                @if($item['missing_journal_count'] > 0)
                                    <div class="space-y-1">
                                        <div class="text-[10.5px] font-bold text-rose-700">Jurnal Harian Belum Diisi:</div>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach(array_slice($mJournals, 0, 6) as $dMeta)
                                                <a href="{{ route('journals.index', $ovCls) }}?month={{ $dMeta['month'] }}&year={{ $dMeta['year'] }}"
                                                   class="px-2 py-1 rounded-lg bg-white border border-rose-200 text-rose-800 hover:bg-rose-50 text-[11px] font-semibold transition">
                                                    {{ $dMeta['label'] }}
                                                </a>
                                            @endforeach
                                            @if(count($mJournals) > 6)
                                                <span class="px-2 py-1 rounded-lg bg-rose-50 text-rose-700 text-[11px] font-bold">
                                                    +{{ count($mJournals) - 6 }} tanggal lain
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                @endif

                                @if($item['missing_attendance_count'] > 0)
                                    <div class="space-y-1">
                                        <div class="text-[10.5px] font-bold text-amber-800">Absensi Belum Diisi:</div>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach(array_slice($mAtts, 0, 6) as $dMeta)
                                                <a href="{{ route('attendances.index', $ovCls) }}?month={{ $dMeta['month'] }}&year={{ $dMeta['year'] }}"
                                                   class="px-2 py-1 rounded-lg bg-white border border-amber-200 text-amber-800 hover:bg-amber-50 text-[11px] font-semibold transition">
                                                    {{ $dMeta['label'] }}
                                                </a>
                                            @endforeach
                                            @if(count($mAtts) > 6)
                                                <span class="px-2 py-1 rounded-lg bg-amber-50 text-amber-800 text-[11px] font-bold">
                                                    +{{ count($mAtts) - 6 }} tanggal lain
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                <p class="mt-3 pt-3 border-t border-slate-100 text-[11px] text-slate-400 leading-relaxed">
                    * Mengecualikan hari ini, Minggu, hari non-KBM, dan hari libur sekolah (rentang pemantauan maks. 30 hari terakhir). Klik chip tanggal untuk langsung menuju bulan terkait.
                </p>
            </div>
        </section>

        {{-- Panel Kanan: Rata-Rata Nilai Setiap Kelas --}}
        <section class="xl:col-span-6 bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900">Rata-Rata Nilai Setiap Kelas</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Nilai Akhir (NA) kelas dan ketuntasan terhadap KKTP.</p>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-[11px] font-bold shrink-0">
                    {{ $classGradeSummaries->count() }} Kelas
                </span>
            </div>

            @if($classGradeSummaries->isEmpty())
                <div class="p-8 text-center text-xs text-slate-500">
                    Belum ada buku kelas aktif pada semester ini.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 text-slate-600 uppercase text-[10.5px] border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3">Kelas &amp; Mapel</th>
                                <th class="px-2.5 py-3 text-center">KKTP</th>
                                <th class="px-3 py-3 text-center">Rata-Rata NA</th>
                                <th class="px-3 py-3 text-center">Tuntas / Rem.</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($classGradeSummaries as $gs)
                                @php
                                    $gCls = $gs['class'];
                                    $hasScores = $gs['has_scores'];
                                    $avgVal = $gs['class_average'];
                                    $isPassing = $hasScores && $avgVal !== null && $avgVal >= $gs['kktp'];
                                @endphp
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="px-4 py-3">
                                        <div class="font-extrabold text-slate-900">Kelas {{ $gCls->class_name }}</div>
                                        <div class="text-[11px] text-slate-500 truncate max-w-[180px]">
                                            {{ $gCls->subject->name ?? '-' }} &bull; {{ $gs['student_count'] }} siswa
                                        </div>
                                    </td>
                                    <td class="px-2.5 py-3 text-center font-mono font-bold text-slate-600">
                                        {{ rtrim(rtrim(number_format($gs['kktp'], 2), '0'), '.') }}
                                    </td>
                                    <td class="px-3 py-3 text-center">
                                        @if($hasScores && $avgVal !== null)
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg font-mono font-extrabold text-xs {{ $isPassing ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                                {{ number_format($avgVal, 2) }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-500 text-[11px] font-semibold">
                                                Belum Dinilai
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-center whitespace-nowrap">
                                        @if($hasScores)
                                            <span class="text-emerald-700 font-bold">{{ $gs['tuntas_count'] }}</span>
                                            <span class="text-slate-300 mx-0.5">/</span>
                                            <span class="text-rose-600 font-bold">{{ $gs['remedial_count'] }}</span>
                                            <div class="text-[10px] text-slate-400">{{ number_format($gs['tuntas_pct'], 0) }}% tuntas</div>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('grades.index', $gCls) }}"
                                           class="inline-flex items-center px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-emerald-600 text-slate-700 hover:text-white font-bold text-[11px] transition whitespace-nowrap">
                                            Nilai &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    {{-- Peringatan Kelas yang Belum Diatur Hari Mengajarnya (Jika Ada) --}}
    @if($unscheduledClasses->isNotEmpty())
        <div class="bg-amber-50 rounded-2xl border border-amber-200 p-4 md:p-5 text-xs text-amber-900 space-y-2 print:hidden">
            <div class="flex items-start gap-2.5">
                <div class="w-6 h-6 rounded-lg bg-amber-500 text-white flex items-center justify-center shrink-0 font-bold">
                    !
                </div>
                <div class="space-y-1">
                    <h4 class="font-extrabold text-amber-950">
                        Terdapat {{ $unscheduledClasses->count() }} Kelas yang Belum Diatur Hari Mengajarnya:
                    </h4>
                    <p class="text-amber-800 leading-relaxed">
                        Kelas di bawah ini belum memiliki pemetaan hari mengajar dari Portal Admin sehingga belum tampil pada jadwal KBM mingguan. Silakan hubungi Admin Sekolah untuk sinkronisasi jadwal, atau hapus buku yang tidak terpakai melalui halaman <a href="{{ route('classes.index') }}" class="font-bold underline hover:text-amber-950">Buku Administrasi Kelas</a>:
                    </p>
                    <div class="flex flex-wrap gap-2 pt-1">
                        @foreach($unscheduledClasses as $uCls)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-amber-300 font-bold text-amber-900 shadow-2xs">
                                <span>Kelas {{ $uCls->class_name }} ({{ $uCls->subject->code ?? $uCls->subject->name }})</span>
                                <span class="text-[10px] font-semibold text-amber-600">&bull; Sinkron via Admin</span>
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>

{{-- AREA CETAK RESMI (Hanya Muncul Saat window.print()) --}}
<style>
    @media print {
        @page {
            size: A4 portrait;
            margin: 12mm 14mm;
        }
        .print-schedule-sheet {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .print-kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 3px double #111827;
            margin-bottom: 14px;
            padding-bottom: 8px;
        }
        .print-kop-table td {
            vertical-align: middle;
            border: none;
            padding-bottom: 8px;
        }
    }
</style>
@php
    $leftLogo = $school->resolvedLogoBox('left');
    $rightLogo = $school->resolvedLogoBox('right');
    $sideCellWidth = max($leftLogo['cell_width'], $rightLogo['cell_width']);
    $addressLine = $school->singleLineAddress();
    $contactLine = $school->contactAndIdentityLine();
    $addrLen = mb_strlen($addressLine);
    $addrFontPt = $addrLen <= 75 ? '8.2pt' : ($addrLen <= 92 ? '7.3pt' : ($addrLen <= 110 ? '6.7pt' : '6.2pt'));
@endphp
<div class="hidden print:block print-schedule-sheet text-slate-900 text-xs">
    {{-- Kop Surat Resmi SMP Negeri 2 Lemahabang (2 Logo + Garis Ganda) --}}
    <table class="print-kop-table">
        <tr>
            <td style="width: {{ $sideCellWidth }}px; text-align: center;">
                @if(!empty($leftLogo['data_uri']))
                    <img src="{{ $leftLogo['data_uri'] }}"
                         width="{{ $leftLogo['width'] }}"
                         height="{{ $leftLogo['height'] }}"
                         style="width: {{ $leftLogo['width'] }}px; height: {{ $leftLogo['height'] }}px; object-fit: contain; display: inline-block;"
                         alt="Logo Kiri">
                @endif
            </td>
            <td style="text-align: center; padding: 0 6px 8px 6px;">
                @if(!empty($school->gov_header))
                    <div style="font-size: 10.5pt; font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; line-height: 1.15;">{{ $school->gov_header }}</div>
                @endif
                @if(!empty($school->department_header))
                    <div style="font-size: 11pt; font-weight: 700; text-transform: uppercase; line-height: 1.1;">{{ $school->department_header }}</div>
                @endif
                <div style="font-size: 14.5pt; font-weight: 800; text-transform: uppercase; line-height: 1.1; margin-top: 1px;">{{ $school->school_name ?: 'SMP NEGERI 2 LEMAHABANG' }}</div>
                <div style="font-size: 8pt; color: #374151; line-height: 1.3; margin-top: 2px;">
                    @if($addressLine !== '')
                        <div style="font-size: {{ $addrFontPt }};">{{ $addressLine }}</div>
                    @endif
                    @if($contactLine !== '')
                        <div>{{ $contactLine }}</div>
                    @endif
                </div>
            </td>
            <td style="width: {{ $sideCellWidth }}px; text-align: center;">
                @if(!empty($rightLogo['data_uri']))
                    <img src="{{ $rightLogo['data_uri'] }}"
                         width="{{ $rightLogo['width'] }}"
                         height="{{ $rightLogo['height'] }}"
                         style="width: {{ $rightLogo['width'] }}px; height: {{ $rightLogo['height'] }}px; object-fit: contain; display: inline-block;"
                         alt="Logo Kanan">
                @endif
            </td>
        </tr>
    </table>

    {{-- Judul Jadwal Cetak --}}
    <div class="text-center mb-4">
        <h2 class="text-sm font-black uppercase underline">JADWAL MENGAJAR MINGGUAN GURU</h2>
        <p class="text-xs font-medium text-slate-700 mt-0.5">Tahun Ajaran {{ $academicYear?->full_label ?? '-' }}</p>
    </div>

    {{-- Identitas Guru --}}
    <table class="w-full text-xs mb-4">
        <tr>
            <td class="w-28 font-bold py-0.5">Nama Guru</td>
            <td class="w-3">:</td>
            <td class="font-bold">{{ $teacher->name }}</td>
            <td class="w-28 font-bold py-0.5">Mata Pelajaran</td>
            <td class="w-3">:</td>
            <td>{{ $classes->pluck('subject.name')->unique()->filter()->implode(', ') ?: '-' }}</td>
        </tr>
        <tr>
            <td class="font-bold py-0.5">NIP</td>
            <td>:</td>
            <td>{{ $teacher->nip ?: '-' }}</td>
            <td class="font-bold py-0.5">Total Kelas</td>
            <td>:</td>
            <td>{{ $classes->count() }} Kelas ({{ $totalStudents }} Murid)</td>
        </tr>
    </table>

    {{-- Tabel Jadwal Cetak Senin s/d Sabtu --}}
    <table class="w-full border-collapse border border-slate-800 text-xs mb-6">
        <thead>
            <tr class="bg-slate-100">
                <th class="border border-slate-800 px-2 py-2 text-center w-8">No</th>
                <th class="border border-slate-800 px-3 py-2 text-left w-24">Hari</th>
                <th class="border border-slate-800 px-3 py-2 text-center w-24">Kelas</th>
                <th class="border border-slate-800 px-3 py-2 text-left">Mata Pelajaran</th>
                <th class="border border-slate-800 px-3 py-2 text-left w-48">Jam Pelajaran / Keterangan</th>
                <th class="border border-slate-800 px-3 py-2 text-left w-48">Wali Kelas</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @foreach($daysMap as $dNum => $dName)
                @php $dClasses = $scheduledByDay[$dNum] ?? collect(); @endphp
                @if($dClasses->isNotEmpty())
                    @foreach($dClasses as $cIdx => $cls)
                        <tr>
                            <td class="border border-slate-800 px-2 py-1.5 text-center">{{ $no++ }}</td>
                            @if($cIdx === 0)
                                <td rowspan="{{ $dClasses->count() }}" class="border border-slate-800 px-3 py-1.5 font-bold align-top bg-slate-50/50">
                                    {{ $dName }}
                                </td>
                            @endif
                            <td class="border border-slate-800 px-3 py-1.5 text-center font-bold">
                                Kelas {{ $cls->class_name }}
                            </td>
                            <td class="border border-slate-800 px-3 py-1.5">
                                {{ $cls->subject->name ?? '-' }}
                            </td>
                            <td class="border border-slate-800 px-3 py-1.5">
                                {{ $cls->scheduleForDay($dNum) ?: 'Jam KBM Reguler' }}
                            </td>
                            <td class="border border-slate-800 px-3 py-1.5">
                                {{ $cls->homeroom_teacher_name ?: '-' }}
                            </td>
                        </tr>
                    @endforeach
                @else
                    <tr>
                        <td class="border border-slate-800 px-2 py-1.5 text-center">{{ $no++ }}</td>
                        <td class="border border-slate-800 px-3 py-1.5 font-bold bg-slate-50/50">{{ $dName }}</td>
                        <td colspan="4" class="border border-slate-800 px-3 py-1.5 text-slate-500 italic text-center">
                            Tidak ada jadwal mengajar KBM tatap muka
                        </td>
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>

    {{-- Tanda Tangan Cetak --}}
    <table class="w-full text-xs">
        <tr>
            <td class="w-1/2 text-center align-top">
                <div>Mengetahui,</div>
                <div>Kepala {{ $school->school_name ?: 'SMP Negeri 2 Lemahabang' }}</div>
                <div class="h-20"></div>
                <div class="font-bold underline">{{ $school->headmaster_name ?: '....................................' }}</div>
                <div>NIP. {{ $school->headmaster_nip ?: '....................................' }}</div>
            </td>
            <td class="w-1/2 text-center align-top">
                <div>{{ $school->default_city ?: 'Lemahabang' }}, {{ \App\Support\IndonesianDate::formatLong(now()) }}</div>
                <div>Guru Mata Pelajaran,</div>
                <div class="h-20"></div>
                <div class="font-bold underline">{{ $teacher->name }}</div>
                <div>NIP. {{ $teacher->nip ?: '....................................' }}</div>
            </td>
        </tr>
    </table>
</div>
@endsection
