@extends('layouts.app')

@section('title', 'Rombel ' . $schoolClass->name . ' — Murid & Wali Kelas')
@section('page_title', 'Kelola Rombel: ' . $schoolClass->name . ' (Tingkat ' . $schoolClass->grade_level . ')')
@section('page_subtitle', 'Tahun Ajaran: ' . $schoolClass->academicYear->full_label . ' • ' . $students->count() . ' Peserta Didik Terdaftar')

@section('content')
<div class="mb-3">
    <a href="{{ route('admin.classes.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-slate-900 transition">
        &larr; Kembali ke Daftar Master Rombel
    </a>
</div>

<div class="grid grid-cols-1 xl:grid-cols-12 gap-5"
     x-data="{
        addStudentModal: false,
        importModal: false,
        editStudent: null,
        wkSigData: '',
        wkPad: null,
        selectedStudents: [],
        selectAll: false,
        allStudentIds: @js($students->pluck('id')->all()),
        duplicateStudentIds: @js($duplicateStudentIds ?? []),
        toggleSelectAll() {
            if (this.selectAll) {
                this.selectedStudents = [...this.allStudentIds];
            } else {
                this.selectedStudents = [];
            }
        },
        updateSelectAllState() {
            this.selectAll = this.allStudentIds.length > 0 && this.selectedStudents.length === this.allStudentIds.length;
        },
        selectDuplicates() {
            this.selectedStudents = [...this.duplicateStudentIds];
            this.updateSelectAllState();
        },
        confirmBulkDelete() {
            if (!this.selectedStudents.length) return;
            const count = this.selectedStudents.length;
            if (confirm(`Apakah Anda yakin ingin MENGHAPUS ${count} murid yang dipilih dari Rombel ini?\n\nTindakan ini tidak dapat dibatalkan.`)) {
                this.$refs.bulkDeleteForm.submit();
            }
        },
        init() {
            this.$nextTick(() => {
                if (this.$refs.wkCanvas) {
                    this.wkPad = window.initSignatureCanvas(this.$refs.wkCanvas, (d) => this.wkSigData = d);
                }
            });
        }
     }">

    {{-- Kolom Kiri: Tabel Peserta Didik & Aksi --}}
    <div class="xl:col-span-8 space-y-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Daftar Peserta Didik ({{ $students->count() }} Murid)</h2>
                <p class="text-xs text-slate-500">Semua guru mata pelajaran di Rombel ini akan otomatis menggunakan data murid ini.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <button type="button" @click="addStudentModal = true"
                        class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white font-bold hover:bg-emerald-700 shadow-2xs transition">
                    + Tambah Murid
                </button>
                <button type="button" @click="importModal = true"
                        class="px-3.5 py-2 rounded-xl bg-indigo-50 text-indigo-700 border border-indigo-200 font-bold hover:bg-indigo-100 transition">
                    Import Excel Murid
                </button>
                <a href="{{ route('admin.classes.students.template', $schoolClass) }}" data-skip-dirty-guard="1"
                   class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 font-semibold hover:bg-slate-50 transition">
                    Unduh Template
                </a>
                @if(!empty($duplicateStudentIds) && count($duplicateStudentIds) > 0)
                    <button type="button" @click="selectDuplicates()"
                            class="px-3 py-2 rounded-xl bg-amber-50 text-amber-800 border border-amber-300 font-bold hover:bg-amber-100 transition inline-flex items-center gap-1.5"
                            title="Otomatis centang {{ count($duplicateStudentIds) }} data baris duplikat">
                        <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                        <span>Pilih Duplikat ({{ count($duplicateStudentIds) }})</span>
                    </button>
                @endif
                @if($students->count() > 1)
                    <form method="POST" action="{{ route('admin.classes.students.sort', $schoolClass) }}">
                        @csrf
                        <button type="submit" class="px-3 py-2 rounded-xl border border-slate-300 text-slate-700 font-semibold hover:bg-slate-50 transition">
                            Urut Abjad A-Z
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Bulk Actions Bar saat ada murid yang dicentang --}}
        <div x-show="selectedStudents.length > 0" x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-1"
             class="p-3.5 bg-rose-50 border border-rose-200 rounded-2xl flex flex-wrap items-center justify-between gap-3 text-xs shadow-xs">
            <div class="flex items-center gap-2.5 text-rose-950 font-bold">
                <span class="w-6 h-6 rounded-full bg-rose-600 text-white flex items-center justify-center text-xs font-mono font-bold" x-text="selectedStudents.length"></span>
                <span>Peserta didik dipilih untuk dihapus sekaligus</span>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="selectedStudents = []; selectAll = false"
                        class="px-3.5 py-1.5 rounded-xl border border-slate-300 bg-white text-slate-700 font-semibold hover:bg-slate-50 transition cursor-pointer">
                    Batal Pilih
                </button>
                <button type="button" @click="confirmBulkDelete()"
                        class="px-4 py-1.5 rounded-xl bg-rose-600 text-white font-bold hover:bg-rose-700 transition shadow-2xs cursor-pointer inline-flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    <span>Hapus (<span x-text="selectedStudents.length"></span>) Murid Terpilih</span>
                </button>
            </div>
        </div>

        {{-- Hidden Form untuk Bulk Delete --}}
        <form x-ref="bulkDeleteForm" method="POST" action="{{ route('admin.classes.students.bulk-destroy', $schoolClass) }}" class="hidden">
            @csrf
            @method('DELETE')
            <template x-for="id in selectedStudents" :key="id">
                <input type="hidden" name="student_ids[]" :value="id">
            </template>
        </form>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                        <tr>
                            <th class="px-3 py-3 w-10 text-center">
                                <input type="checkbox"
                                       x-model="selectAll"
                                       @change="toggleSelectAll()"
                                       class="rounded border-slate-300 text-rose-600 focus:ring-rose-500 cursor-pointer w-4 h-4"
                                       title="Pilih Semua Murid">
                            </th>
                            <th class="px-3 py-3 w-14 text-center">No</th>
                            <th class="px-3 py-3 w-28">NISN</th>
                            <th class="px-3 py-3 w-28">NIS</th>
                            <th class="px-4 py-3">Nama Lengkap</th>
                            <th class="px-3 py-3 w-20 text-center">L / P</th>
                            <th class="px-4 py-3 w-36 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($students as $st)
                            @php
                                $displayNisn = $st->nisn;
                                $displayNis = $st->nis;
                                if ($displayNisn === null && $displayNis === null && ! empty($st->nis_nisn)) {
                                    $parsedId = \App\Models\ClassStudent::parseCombinedNisNisn($st->nis_nisn);
                                    $displayNisn = $parsedId['nisn'];
                                    $displayNis = $parsedId['nis'];
                                }
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition" :class="selectedStudents.includes({{ $st->id }}) ? 'bg-rose-50/40' : ''">
                                <td class="px-3 py-2.5 text-center">
                                    <input type="checkbox"
                                           :value="{{ $st->id }}"
                                           x-model.number="selectedStudents"
                                           @change="updateSelectAllState()"
                                           class="rounded border-slate-300 text-rose-600 focus:ring-rose-500 cursor-pointer w-4 h-4">
                                </td>
                                <td class="px-3 py-2.5 text-center font-bold text-slate-700">{{ $st->order_number }}</td>
                                <td class="px-3 py-2.5 font-mono {{ $displayNisn ? 'text-slate-700 font-semibold' : 'text-amber-600 italic' }}">{{ $displayNisn ?: '-' }}</td>
                                <td class="px-3 py-2.5 font-mono text-slate-600">{{ $displayNis ?: '-' }}</td>
                                <td class="px-4 py-2.5 font-bold text-slate-900">{{ $st->full_name }}</td>
                                <td class="px-3 py-2.5 text-center">
                                    <span class="px-2 py-0.5 rounded-full font-bold text-[11px] {{ $st->gender === 'P' ? 'bg-pink-50 text-pink-700' : 'bg-sky-50 text-sky-700' }}">
                                        {{ $st->gender }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                @click="editStudent = @js([
                                                    'order_number' => $st->order_number,
                                                    'nisn' => $displayNisn,
                                                    'nis' => $displayNis,
                                                    'nis_nisn' => $st->nis_nisn,
                                                    'full_name' => $st->full_name,
                                                    'gender' => $st->gender,
                                                    'update_url' => route('admin.classes.students.update', [$schoolClass, $st]),
                                                ])"
                                                class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-semibold hover:bg-slate-200">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('admin.classes.students.destroy', [$schoolClass, $st]) }}"
                                              onsubmit="return confirm('Hapus murid {{ $st->full_name }} dari Rombel ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 font-semibold hover:bg-rose-100">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-slate-500">
                                    Belum ada peserta didik di Rombel ini. Klik <strong>+ Tambah Murid</strong> atau <strong>Import Excel Murid</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Kolom Kanan: Pengaturan Identitas Rombel & Wali Kelas (+ TTD) --}}
    <div class="xl:col-span-4 space-y-4">
        <form method="POST" action="{{ route('admin.classes.update', $schoolClass) }}" enctype="multipart/form-data"
              class="bg-white rounded-2xl border border-slate-200 shadow-2xs p-5 space-y-4 text-xs">
            @csrf
            @method('PUT')

            <div>
                <h3 class="text-sm font-bold text-slate-900">Identitas Rombel & Wali Kelas</h3>
                <p class="text-[11px] text-slate-500">Perubahan di sini otomatis berlaku pada kop/tanda tangan seluruh guru pengampu.</p>
            </div>

            <div class="space-y-3">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Tingkat *</label>
                        <select name="grade_level" required class="w-full rounded-xl border border-slate-300 px-3 py-2 font-bold">
                            @foreach($gradeLevels as $lvl)
                                <option value="{{ $lvl }}" @selected($lvl === $schoolClass->grade_level)>Kelas {{ $lvl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nama Rombel *</label>
                        <input type="text" name="name" value="{{ old('name', $schoolClass->name) }}" required
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 font-bold">
                    </div>
                </div>

                @php
                    $wkName = $schoolClass->homeroomTeacher?->name ?: ($schoolClass->homeroom_teacher_name ?: '-');
                    $wkNip = $schoolClass->homeroomTeacher?->nip ?: $schoolClass->homeroom_teacher_nip;
                    $wkSig = $schoolClass->homeroomTeacher?->signature_data ?: $schoolClass->homeroom_teacher_signature;
                @endphp

                {{-- Identitas Wali Kelas Sinkron Otomatis dari Master Guru --}}
                <div class="p-3.5 rounded-xl bg-emerald-50/50 border border-emerald-200 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-slate-800 text-xs">Wali Kelas (Sinkron dari Master Guru)</span>
                        <a href="{{ route('admin.teachers.index', $schoolClass->homeroomTeacher ? ['q' => $schoolClass->homeroomTeacher->name] : []) }}"
                           class="text-[11px] font-bold text-emerald-700 hover:underline shrink-0">
                            Kelola / Ubah di Master Guru &rarr;
                        </a>
                    </div>
                    <div class="text-xs font-extrabold text-slate-900">{{ $wkName }}</div>
                    <div class="text-[11px] text-slate-600 font-mono">NIP: {{ $wkNip ?: '-' }}</div>
                    @if(!empty($wkSig))
                        <div class="pt-1">
                            <img src="{{ $wkSig }}" class="h-12 max-w-[140px] object-contain bg-white border border-slate-200 rounded p-1" alt="TTD Wali Kelas">
                        </div>
                    @else
                        <div class="text-[11px] text-slate-400 italic">TTD Digital belum diunggah pada profil Master Guru.</div>
                    @endif
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 text-white font-bold hover:bg-emerald-700 transition">
                    Simpan Nama &amp; Tingkat Rombel
                </button>
            </div>
        </form>

        {{-- Kartu Guru Pengampu Terhubung --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs p-4 space-y-2 text-xs">
            <h4 class="font-bold text-slate-900">Guru Pengampu Terhubung di Rombel Ini:</h4>
            @if($schoolClass->teachingClasses->isEmpty())
                <p class="text-slate-400">Belum ada kelas ajar guru yang terhubung ke rombel ini.</p>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($schoolClass->teachingClasses as $tc)
                        <div class="py-2 flex items-center justify-between gap-2">
                            <div>
                                <div class="font-bold text-slate-800">{{ $tc->subject->name ?? '-' }}</div>
                                <div class="text-[11px] text-slate-500">{{ $tc->teacher->name ?? '-' }} (NIP. {{ $tc->teacher->nip ?: '-' }})</div>
                            </div>
                            <a href="{{ route('grades.index', $tc) }}" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-semibold hover:bg-slate-200 text-[11px]">
                                Buka Nilai &rarr;
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Tambah Murid --}}
    <div x-show="addStudentModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.away="addStudentModal = false" class="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-md w-full overflow-hidden">
            <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between">
                <h3 class="text-sm font-bold">Tambah Murid ke Rombel {{ $schoolClass->name }}</h3>
                <button type="button" @click="addStudentModal = false" class="text-slate-400 hover:text-white text-xl leading-none">&times;</button>
            </div>
            <form method="POST" action="{{ route('admin.classes.students.store', $schoolClass) }}" class="p-5 space-y-3.5 text-xs">
                @csrf
                <div class="grid grid-cols-5 gap-2.5">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">No.</label>
                        <input type="number" name="order_number" value="{{ $students->count() + 1 }}" min="1"
                               class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-center font-bold">
                    </div>
                    <div class="col-span-2">
                        <label class="block font-bold text-slate-700 mb-1">NISN (10 Digit)</label>
                        <input type="text" name="nisn" placeholder="0137909837" maxlength="20"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono">
                    </div>
                    <div class="col-span-2">
                        <label class="block font-bold text-slate-700 mb-1">NIS</label>
                        <input type="text" name="nis" placeholder="262707015" maxlength="30"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono">
                    </div>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Lengkap Murid *</label>
                    <input type="text" name="full_name" required placeholder="Contoh: Muhammad Rizky Pratama"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 font-bold">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Jenis Kelamin *</label>
                    <select name="gender" required class="w-full rounded-xl border border-slate-300 px-3 py-2 font-bold">
                        <option value="L">Laki-laki (L)</option>
                        <option value="P">Perempuan (P)</option>
                    </select>
                </div>
                <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                    <button type="button" @click="addStudentModal = false" class="px-4 py-2 rounded-xl border border-slate-300 font-semibold">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 text-white font-bold hover:bg-emerald-700">Simpan Murid</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Murid --}}
    <div x-show="editStudent !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <template x-if="editStudent">
            <div @click.away="editStudent = null" class="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-md w-full overflow-hidden">
                <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between">
                    <h3 class="text-sm font-bold">Edit Data Murid</h3>
                    <button type="button" @click="editStudent = null" class="text-slate-400 hover:text-white text-xl leading-none">&times;</button>
                </div>
                <form method="POST" :action="editStudent.update_url" class="p-5 space-y-3.5 text-xs">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-5 gap-2.5">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">No. *</label>
                            <input type="number" name="order_number" x-model="editStudent.order_number" required min="1"
                                   class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-center font-bold">
                        </div>
                        <div class="col-span-2">
                            <label class="block font-bold text-slate-700 mb-1">NISN (10 Digit)</label>
                            <input type="text" name="nisn" x-model="editStudent.nisn" placeholder="0137909837" maxlength="20"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono">
                        </div>
                        <div class="col-span-2">
                            <label class="block font-bold text-slate-700 mb-1">NIS</label>
                            <input type="text" name="nis" x-model="editStudent.nis" placeholder="262707015" maxlength="30"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nama Lengkap Murid *</label>
                        <input type="text" name="full_name" x-model="editStudent.full_name" required
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 font-bold">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jenis Kelamin *</label>
                        <select name="gender" x-model="editStudent.gender" required class="w-full rounded-xl border border-slate-300 px-3 py-2 font-bold">
                            <option value="L">Laki-laki (L)</option>
                            <option value="P">Perempuan (P)</option>
                        </select>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" @click="editStudent = null" class="px-4 py-2 rounded-xl border border-slate-300 font-semibold">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 text-white font-bold hover:bg-emerald-700">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </template>
    </div>

    {{-- Modal Import Excel Murid --}}
    <div x-show="importModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.away="importModal = false" class="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-md w-full overflow-hidden">
            <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between">
                <h3 class="text-sm font-bold">Import Peserta Didik dari Excel</h3>
                <button type="button" @click="importModal = false" class="text-slate-400 hover:text-white text-xl leading-none">&times;</button>
            </div>
            <form method="POST" action="{{ route('admin.classes.students.import', $schoolClass) }}" enctype="multipart/form-data" class="p-5 space-y-4 text-xs">
                @csrf
                <div class="p-3 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-900 flex items-center justify-between gap-2">
                    <span>Template resmi <strong>5 kolom</strong> (<code>No | NISN | NIS | Nama Lengkap | L/P</code>). Format lama 4 kolom tetap didukung:</span>
                    <a href="{{ route('admin.classes.students.template', $schoolClass) }}" data-skip-dirty-guard="1"
                       class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white font-bold hover:bg-indigo-700 shrink-0">
                        Unduh Template
                    </a>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Pilih File Excel (.xlsx / .xls / .csv) *</label>
                    <input type="file" name="excel_file" accept=".xlsx,.xls,.csv" required class="w-full text-xs">
                </div>
                <div class="space-y-1 pt-1">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="replace_existing" value="1" class="rounded border-slate-300 text-emerald-600">
                        <span class="text-slate-700 font-semibold">Gantikan (hapus) seluruh daftar murid lama rombel ini</span>
                    </label>
                    <p class="text-[11px] text-slate-500">Biarkan tidak dicentang jika ingin menambahkan murid baru ke daftar yang sudah ada.</p>
                </div>
                <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                    <button type="button" @click="importModal = false" class="px-4 py-2 rounded-xl border border-slate-300 font-semibold">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold hover:bg-emerald-700">Mulai Import Murid</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
