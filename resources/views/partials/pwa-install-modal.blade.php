{{-- Modal Panduan Install PWA JurnalGuru (iOS Safari & Fallback Android/Desktop) --}}
<div x-data="{
         open: false,
         isIos: false,
         init() {
             window.addEventListener('open-pwa-install-guide', (e) => {
                 this.isIos = Boolean(e && e.detail && e.detail.isIos);
                 this.open = true;
             });
         }
     }"
     x-show="open"
     x-cloak
     @keydown.escape.window="open = false"
     class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs"
     role="dialog"
     aria-modal="true"
     aria-labelledby="pwa-install-modal-title">
    <div @click.outside="open = false"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 scale-95 translate-y-2"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
         x-transition:leave-end="opacity-0 scale-95 translate-y-2"
         class="w-full max-w-md rounded-3xl bg-white shadow-2xl border border-slate-200 overflow-hidden text-slate-800">
        {{-- Header --}}
        <div class="bg-gradient-to-br from-emerald-900 to-slate-900 px-6 py-5 text-white flex items-start justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <img src="{{ asset('icons/icon-192.png') }}" alt="Ikon JurnalGuru" class="w-12 h-12 rounded-2xl shadow-md shrink-0 border border-emerald-400/40">
                <div class="min-w-0">
                    <h3 id="pwa-install-modal-title" class="text-base font-extrabold tracking-tight">Install Aplikasi JurnalGuru</h3>
                    <p class="text-xs text-emerald-200/90 mt-0.5">Buka cepat langsung dari Layar Utama HP / Laptop</p>
                </div>
            </div>
            <button type="button"
                    @click="open = false"
                    class="p-1.5 rounded-xl text-slate-300 hover:text-white hover:bg-white/10 transition cursor-pointer shrink-0"
                    title="Tutup">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Body --}}
        <div class="p-6 space-y-4 text-sm">
            {{-- Panduan iPhone / iPad (Safari) --}}
            <div class="rounded-2xl border p-4 transition"
                 :class="isIos ? 'border-emerald-300 bg-emerald-50/70' : 'border-slate-200 bg-slate-50'">
                <div class="flex items-center justify-between gap-2 mb-2.5">
                    <div class="font-extrabold text-slate-900 text-xs uppercase tracking-wider">iPhone / iPad (Safari)</div>
                    <span x-show="isIos" class="px-2 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-bold">Perangkat Anda</span>
                </div>
                <ol class="space-y-2 text-xs text-slate-700 leading-relaxed">
                    <li class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-emerald-600 text-white font-bold text-[11px] flex items-center justify-center shrink-0 mt-0.5">1</span>
                        <span>Ketuk ikon <strong>Bagikan (Share)</strong> — kotak dengan panah ke atas di bagian bawah/atas layar Safari.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-emerald-600 text-white font-bold text-[11px] flex items-center justify-center shrink-0 mt-0.5">2</span>
                        <span>Geser ke bawah, lalu pilih menu <strong>Tambah ke Layar Utama</strong> (<em>Add to Home Screen</em>).</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-emerald-600 text-white font-bold text-[11px] flex items-center justify-center shrink-0 mt-0.5">3</span>
                        <span>Ketuk <strong>Tambah</strong> di pojok kanan atas. Ikon <strong>JurnalGuru</strong> siap digunakan.</span>
                    </li>
                </ol>
            </div>

            {{-- Panduan Android / Chrome / Edge --}}
            <div class="rounded-2xl border p-4 transition"
                 :class="!isIos ? 'border-emerald-300 bg-emerald-50/70' : 'border-slate-200 bg-slate-50'">
                <div class="flex items-center justify-between gap-2 mb-2.5">
                    <div class="font-extrabold text-slate-900 text-xs uppercase tracking-wider">Android / Laptop (Chrome / Edge)</div>
                    <span x-show="!isIos" class="px-2 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-bold">Panduan Alternatif</span>
                </div>
                <ol class="space-y-2 text-xs text-slate-700 leading-relaxed">
                    <li class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-slate-800 text-white font-bold text-[11px] flex items-center justify-center shrink-0 mt-0.5">1</span>
                        <span>Ketuk menu <strong>titik tiga (⋮)</strong> di pojok kanan atas browser (atau ikon install di bilah alamat laptop).</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-slate-800 text-white font-bold text-[11px] flex items-center justify-center shrink-0 mt-0.5">2</span>
                        <span>Pilih <strong>Install aplikasi</strong> atau <strong>Tambahkan ke layar utama</strong>.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-slate-800 text-white font-bold text-[11px] flex items-center justify-center shrink-0 mt-0.5">3</span>
                        <span>Konfirmasi dengan mengetuk <strong>Install / Tambahkan</strong>.</span>
                    </li>
                </ol>
            </div>

            <button type="button"
                    @click="open = false"
                    class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm transition cursor-pointer">
                Mengerti, Tutup Panduan
            </button>
        </div>
    </div>
</div>
