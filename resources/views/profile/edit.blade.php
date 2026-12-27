@extends('layouts.app')

@section('title', 'Profil & Tanda Tangan Digital')
@section('page_title', 'Profil Akun & Tanda Tangan Digital')
@section('page_subtitle', 'Data Nama, Gelar, NIP, dan Tanda Tangan Digital otomatis digunakan pada cetakan PDF & Excel resmi.')

@section('content')
<div class="w-full grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data"
          class="xl:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-2xs p-5 sm:p-6 space-y-6"
          x-data="{
            sigData: '',
            pad: null,
            init() {
                this.$nextTick(() => {
                    this.pad = window.initSignatureCanvas(this.$refs.sigCanvas, (data) => {
                        this.sigData = data;
                    });
                });
            }
          }">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap & Gelar</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">NIP / NUPTK</label>
                <input type="text" name="nip" value="{{ old('nip', $user->nip) }}" placeholder="Contoh: 19900412 201903 1 008"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <div class="flex items-center justify-between gap-2 mb-1">
                    <label class="block text-xs font-bold text-slate-700">Email</label>
                    @unless($user->isAdmin())
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-[10px] font-bold text-slate-600">
                            <svg class="w-3 h-3 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                            <span>Terkunci</span>
                        </span>
                    @endunless
                </div>
                @if($user->isAdmin())
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                @else
                    <input type="email" value="{{ $user->email }}" disabled readonly aria-readonly="true"
                           class="w-full rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2 text-sm text-slate-500 cursor-not-allowed">
                    <p class="mt-1 text-[11px] text-slate-500">Email hanya dapat diubah oleh Administrator melalui menu Master Guru.</p>
                @endif
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Telepon / WhatsApp</label>
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-700 mb-1">Mata Pelajaran / Jabatan Utama</label>
                <input type="text" name="default_subject" value="{{ old('default_subject', $user->default_subject) }}"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100">
            <h3 class="text-sm font-bold text-slate-900 mb-1">Tanda Tangan / Paraf Digital</h3>
            <p class="text-xs text-slate-500 mb-3">Digunakan untuk Paraf Jurnal Harian dan tanda tangan Guru Mata Pelajaran saat Cetak PDF / Excel.</p>

            @if(!empty($user->signature_data))
                <div class="mb-4 p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-4">
                    <div>
                        <div class="text-xs font-semibold text-slate-700 mb-1">Tanda Tangan Saat Ini:</div>
                        <img src="{{ $user->signature_data }}" alt="TTD Tersimpan" class="max-h-16 bg-white border border-slate-200 rounded p-1">
                    </div>
                    <label class="flex items-center gap-2 text-xs text-rose-600 font-semibold cursor-pointer">
                        <input type="checkbox" name="clear_signature" value="1" class="rounded border-slate-300 text-rose-600">
                        <span>Hapus TTD Tersimpan</span>
                    </label>
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-xs font-semibold text-slate-700">Goreskan Tanda Tangan di Kanvas:</span>
                        <button type="button" @click="pad && pad.clear()" class="text-xs text-rose-600 font-semibold hover:underline">Bersihkan Kanvas</button>
                    </div>
                    <canvas x-ref="sigCanvas" width="360" height="130"
                            class="w-full h-32 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 cursor-crosshair touch-none"></canvas>
                    <input type="hidden" name="signature_data" :value="sigData">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Atau Unggah File PNG Transparan:</label>
                    <input type="file" name="signature_file" accept="image/*"
                           class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:text-emerald-700 file:font-semibold hover:file:bg-emerald-100">
                    <p class="mt-2 text-[11px] text-slate-500">Format PNG latar transparan disarankan agar hasil cetakan di atas garis nama tampak rapi seperti tanda tangan asli.</p>
                </div>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100">
            <h3 class="text-sm font-bold text-slate-900 mb-3">Ubah Kata Sandi (Opsional)</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div x-data="{ showPassword: false }">
                    <label for="profile-password" class="block text-xs font-bold text-slate-700 mb-1">Kata Sandi Baru</label>
                    <div class="relative">
                        <input id="profile-password" type="password" :type="showPassword ? 'text' : 'password'" name="password" placeholder="Kosongkan jika tidak diubah"
                               class="w-full rounded-xl border border-slate-300 pl-3.5 pr-11 py-2 text-sm">
                        <button type="button"
                                @click="showPassword = !showPassword"
                                :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                                :title="showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                                aria-label="Lihat kata sandi"
                                class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-emerald-600 transition cursor-pointer">
                            <svg x-show="!showPassword" class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <svg x-show="showPassword" x-cloak class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                            </svg>
                        </button>
                    </div>
                </div>
                <div x-data="{ showPassword: false }">
                    <label for="profile-password-confirmation" class="block text-xs font-bold text-slate-700 mb-1">Konfirmasi Kata Sandi Baru</label>
                    <div class="relative">
                        <input id="profile-password-confirmation" type="password" :type="showPassword ? 'text' : 'password'" name="password_confirmation" placeholder="Ulangi kata sandi baru"
                               class="w-full rounded-xl border border-slate-300 pl-3.5 pr-11 py-2 text-sm">
                        <button type="button"
                                @click="showPassword = !showPassword"
                                :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                                :title="showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                                aria-label="Lihat kata sandi"
                                class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-emerald-600 transition cursor-pointer">
                            <svg x-show="!showPassword" class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <svg x-show="showPassword" x-cloak class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-2xs transition cursor-pointer">
                Simpan Perubahan Profil
            </button>
        </div>
    </form>

    {{-- Kolom Ringkasan Akun & Pratinjau Dokumen Resmi --}}
    <aside class="xl:col-span-4 space-y-4 xl:sticky xl:top-20">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs p-5 space-y-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-emerald-600 text-white font-extrabold text-lg flex items-center justify-center shadow-xs shrink-0">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <h2 class="text-sm font-extrabold text-slate-900 truncate">{{ $user->name }}</h2>
                    <p class="text-xs text-slate-500 truncate">{{ $user->email }}</p>
                    <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $user->isAdmin() ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                        {{ $user->isAdmin() ? 'Administrator' : 'Guru Mata Pelajaran' }}
                    </span>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 space-y-2.5 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-500">NIP / NUPTK</span>
                    <span class="font-semibold text-slate-800 font-mono">{{ $user->nip ?: '-' }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-500">Telepon / WA</span>
                    <span class="font-semibold text-slate-800">{{ $user->phone ?: '-' }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-500">Mapel / Jabatan</span>
                    <span class="font-semibold text-slate-800 text-right truncate max-w-[60%]">{{ $user->default_subject ?: '-' }}</span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs p-5">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-3">Pratinjau Blok TTD Dokumen</h3>
            <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/80 px-4 py-5 text-center">
                <div class="text-[11px] text-slate-500 mb-2">Guru Mata Pelajaran,</div>
                <div class="h-14 flex items-center justify-center mb-1">
                    @if(!empty($user->signature_data))
                        <img src="{{ $user->signature_data }}" alt="Pratinjau TTD" class="max-h-14 object-contain">
                    @else
                        <span class="text-[11px] italic text-slate-400">(Belum ada TTD digital)</span>
                    @endif
                </div>
                <div class="text-xs font-bold text-slate-900 underline decoration-slate-400 underline-offset-4">{{ $user->name }}</div>
                <div class="text-[11px] text-slate-600 mt-0.5">NIP. {{ $user->nip ?: '-' }}</div>
            </div>
            <p class="mt-2.5 text-[11px] text-slate-500 leading-relaxed">
                Otomatis terpasang pada cetakan PDF &amp; Excel Jurnal Harian, Absensi, serta Buku Nilai.
            </p>
        </div>

        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 text-xs text-emerald-900 space-y-1.5">
            <div class="font-extrabold flex items-center gap-1.5">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Catatan Keamanan Akun</span>
            </div>
            <ul class="list-disc list-inside text-[11px] text-emerald-800/90 space-y-1 leading-relaxed">
                @unless($user->isAdmin())
                    <li>Alamat email akun terkunci dan hanya dapat diubah oleh Administrator.</li>
                @endunless
                <li>Gunakan kata sandi minimal <strong>8 karakter</strong> bila ingin memperbarui sandi.</li>
                <li>Jangan menyimpan sesi login pada komputer umum atau bersama.</li>
            </ul>
        </div>
    </aside>
</div>
@endsection
