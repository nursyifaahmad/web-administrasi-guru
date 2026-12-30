# Changelog — JurnalGuru (Sistem Administrasi Guru Terpadu)

Seluruh perubahan penting pada **JurnalGuru — Sistem Administrasi Guru Terpadu SMP Negeri 2 Lemahabang** dicatat pada berkas ini.

Proyek ini mengikuti aturan **[Semantic Versioning (SemVer)](https://semver.org/)** dengan format **`vMAJOR.MINOR.PATCH`** yang sumber tunggalnya tersimpan pada [`config/app.php`](config/app.php) (`'version'`):

- **MAJOR (`X.0.0`)**: Perubahan arsitektur besar atau perubahan yang tidak kompatibel mundur (*breaking changes*).
- **MINOR (`1.X.0`)**: Penambahan fitur baru yang tetap kompatibel dengan versi sebelumnya (*backward-compatible*).
- **PATCH (`1.0.X`)**: Perbaikan bug (*bugfix*), penyesuaian teks/tampilan ringan, atau perbaikan keamanan/performa tanpa menambah fitur baru.

> **Hak Cipta:** `&copy; 2026 JurnalGuru — Sistem Administrasi Guru Terpadu • SMP Negeri 2 Lemahabang.`

---

## [v1.6.1] — 2026-12-30

Perbaikan bug (*patch*): **Simpan Otomatis Konfigurasi Bot Telegram Saat Uji Koneksi Berhasil (Anti-Reset Input Setelah Redirect)**.

### Perbaikan
- **Pengaturan Bot Telegram (`Admin\FeedbackManagementController::testTelegram` & `updateTelegramSettings`)**: Memperbaiki bug di mana klik tombol **`Uji Kirim Pesan Telegram`** sebelum klik Simpan me-reset kolom `Bot Token` dan `Chat ID` menjadi kosong saat redirect, sehingga simpan berikutnya menyimpan konfigurasi kosong. Kini:
  - Ketika **`Uji Kirim Pesan Telegram`** berhasil, **Bot Token (terenkripsi), Chat ID, Thread ID, dan status Aktif** otomatis langsung tersimpan ke database.
  - Ketika uji gagal, `Chat ID` dan `Thread ID` tetap dipertahankan (`withInput()`) agar mudah diperbaiki.
  - Saat menekan **`Simpan Pengaturan Telegram`** dalam kondisi aktif namun Token/Chat ID masih kosong, sistem menampilkan peringatan yang jelas.
- **Sinkronisasi Versi & Pengujian**: Memperbarui cache Service Worker (`jurnalguru-static-v1.6.1`), Guide Book `docs/` ke `v1.6.1`, serta menambahkan pengujian regresi pada `tests/Feature/FeedbackUpdateLogAndMaintenanceTest.php`.

---

## [v1.6.0] — 2026-12-30

Penambahan fitur minor baru (*backward-compatible*): **Menu Log Update, Menu Pengaduan & Saran Guru (+ Notifikasi Bot Telegram), dan Mode Maintenance Web di Portal Admin**.

### Fitur Baru
- **Menu `Log Update` Otomatis (`ChangelogService`, `UpdateLogController`, `/log-update`)**: Membaca dan mem-parse `CHANGELOG.md` secara otomatis menjadi linimasa rilis modern lengkap dengan badge versi aktif (`v1.6.0`), lencana jenis kenaikan SemVer (`Rilis Besar`, `Fitur Baru`, `Perbaikan / Patch`), badge `TERBARU`, filter kategori, dan pencarian kata kunci.
- **Menu `Pengaduan & Saran` Guru + Notifikasi Bot Telegram Real-Time (`FeedbackReportController`, `Admin\FeedbackManagementController`, `TelegramNotificationService`)**:
  - **Guru (`/pengaduan`)**: Formulir laporan bug & saran fitur lengkap dengan kategori, tingkat urgensi, menu/area terkait, unggahan screenshot bukti (maks. 4 MB, terproteksi hanya pemilik & Admin), kode tiket otomatis (`JG-YYYYMMDD-XXX`), serta riwayat status dan balasan resmi Admin.
  - **Admin (`/admin/pengaduan`)**: Panel manajemen tiket dengan badge jumlah laporan `Baru` di sidebar, ubah status & kirim tanggapan ke guru, kirim ulang notifikasi ke Telegram, serta tab **Pengaturan Bot Telegram** (Bot Token terenkripsi + fallback `.env`, Chat ID, Topic/Thread ID, dan tombol **`Uji Kirim Pesan Telegram`**). Setiap pesan Telegram berlabel **`[WEB ADMINISTRASI GURU]`** disertai foto lampiran (`sendPhoto`) bila ada.
- **Mode Maintenance Web Anti-Lockout Admin (`Admin\MaintenanceModeController`, `MaintenanceSetting`, `CheckMaintenanceMode`, `maintenance.blade.php`)**:
  - Menu **`Mode Maintenance`** (`/admin/maintenance`) di sidebar Admin dengan badge merah `AKTIF` dan banner pengingat di puncak layar saat menyala.
  - Saat aktif, seluruh akses Guru, Portal Lihat Nilai Murid (`/nilai-murid/*`), dan endpoint SSO terkunci menampilkan halaman informasi pemeliharaan resmi **HTTP 503** (atau JSON 503 untuk back-channel SSO), sementara **Administrator tetap dapat login di `/login` dan mengakses seluruh panel Admin** (percobaan login baru dengan akun Guru otomatis ditolak dengan pemberitahuan maintenance).
- **Sinkronisasi Versi, PWA & Pengujian**: Memperbarui cache Service Worker (`jurnalguru-static-v1.6.0`), `.env.example`, Guide Book `docs/` ke `v1.6.0`, serta menambahkan `tests/Feature/FeedbackUpdateLogAndMaintenanceTest.php`.

---

## [v1.5.0] — 2026-12-30

Penambahan fitur minor baru (*backward-compatible*): **Transformasi Menu `Jadwal Hari Ini` menjadi `Dashboard` Guru**.

### Fitur Baru
- **Perubahan Nama Menu `Jadwal Hari Ini` → `Dashboard`**: Memperbarui label menu sidebar (`resources/views/layouts/app.blade.php`), shortcut PWA (`public/manifest.webmanifest`), dan judul halaman *(URL `/jadwal-mengajar` & route name `schedules.index` tetap sama demi kompatibilitas mundur)*.
- **Monitoring Jurnal & Absensi Terlewat (`TeacherDashboardService`)**: Menampilkan daftar kelas dan chip tanggal KBM yang sudah lewat (`< hari ini`) tanpa catatan Jurnal Harian atau Absensi (3 query batch anti N+1, rentang dari `start_date` semester / entri pertama / awal bulan maks. 30 hari terakhir; otomatis mengecualikan Minggu, hari non-KBM, dan hari libur sekolah `SchoolEvent is_holiday = true`), lengkap dengan tautan langsung ke bulan terkait.
- **Ringkasan Rata-Rata Nilai Setiap Kelas**: Menampilkan tabel `Kelas & Mapel`, `KKTP`, `Rata-Rata NA` (memakai `GradeCalculationService::buildGradebookData()` agar 100% identik dengan halaman *3. Nilai*), status `Tuntas / Remedial`, badge **`Belum Dinilai`** bila seluruh komponen nilai kosong, serta tombol cepat menuju buku nilai.
- **Sinkronisasi Versi & Pengujian**: Memperbarui cache Service Worker (`jurnalguru-static-v1.5.0`), Guide Book `docs/` ke `v1.5.0`, memperbarui assertion label menu di `AuthenticationAndLogoutTest` & `TeachingScheduleTest`, serta menambahkan `tests/Feature/TeacherDashboardTest.php`.

---

## [v1.4.2] — 2026-12-30

Pembaruan *patch* perapian antarmuka: **Penghapusan Grid Duplikat `Pemetaan Jadwal KBM Mingguan` dari Halaman `Jadwal Hari Ini`**.

### Perubahan
- **Ringkas Halaman `Jadwal Hari Ini` (`resources/views/workspace/schedule/index.blade.php`)**: Menghapus grid 6 kolom kartu `Pemetaan Jadwal KBM Mingguan (Senin s/d Sabtu)` karena jadwal mingguan lengkap sudah tersedia di menu **`Jadwal Utama`**. Banner **`JADWAL KBM HARI INI`**, 3 kartu statistik ringkas, peringatan kelas belum berjadwal, serta **cetak resmi 1 tabel Senin–Sabtu lengkap dengan Kop Surat 2 logo** tetap dipertahankan.
- **Sinkronisasi Versi & Pengujian**: Memperbarui cache Service Worker (`jurnalguru-static-v1.4.2`), Guide Book `docs/` ke `v1.4.2`, dan assertion di `tests/Feature/TeachingScheduleTest.php`.

---

## [v1.4.1] — 2026-12-30

Pembaruan *patch* tata letak antarmuka & perbaikan hasil cetak: **Perapian Header `Jadwal Hari Ini` & Cetak Jadwal Mingguan 1 Tabel + Kop Surat Resmi**.

### Perubahan
- **Perapian Halaman `Jadwal Hari Ini` (`resources/views/workspace/schedule/index.blade.php`)**: Menghapus kartu identitas guru di bagian atas dan memindahkan tombol **`Cetak Jadwal Mingguan`** tepat di sebelah badge **`Ada X Kelas Mengajar Hari Ini`** pada banner hijau gelap *(dropdown `Pilih Guru` tetap tampil ringkas khusus Admin)*.
- **Cetak Jadwal Mingguan 1 Tabel + Kop Surat Resmi SMP (`resources/views/workspace/schedule/index.blade.php`, `resources/views/layouts/app.blade.php`)**: Menambahkan `print:hidden` pada sidebar, topbar, flash alerts, footer, dan grid 6 kolom kartu web sehingga hasil cetak hanya memuat **1 tabel jadwal resmi** (`A4 portrait`). Mengganti kop teks polos lama (dan memperbaiki properti `$school->address_line1` yang tidak ada) dengan Kop Surat resmi **2 logo** menggunakan `resolvedLogoBox()`, `singleLineAddress()`, `contactAndIdentityLine()`, dan garis ganda bawah.
- **Sinkronisasi Versi & Dokumentasi**: Memperbarui cache Service Worker (`jurnalguru-static-v1.4.1`), Guide Book `docs/` ke `v1.4.1` (lokasi baru tombol `Cetak Jadwal Mingguan`), dan pengujian pada `tests/Feature/TeachingScheduleTest.php`.

---

## [v1.4.0] — 2026-12-27

Penambahan fitur minor baru (*backward-compatible*): **Pewarisan Otomatis Rombel & Peserta Didik (`Ganjil` → `Genap`) dalam Satu Periode Tahun Ajaran**.

### Fitur Baru
- **Service Pewarisan Semester (`SemesterRombelCarryoverService`)**: Saat membuat **Semester Genap** pada Tahun Ajaran (`year_name`) yang sama, seluruh rombel (`school_classes`: tingkat, nama rombel, wali kelas, NIP, TTD) beserta seluruh peserta didik (`class_students`: `order_number`, `nisn`, `nis`, `nis_nisn`, `full_name`, `gender`, `is_active`) otomatis disalin dari Semester Ganjil. Arsip Semester Ganjil tetap beku & aman bila ada perubahan murid di Genap.
- **Periode Baru Dimulai Bersih**: Membuat **Semester Ganjil baru** (mis. `2027/2028`) tidak menyalin rombel/murid periode sebelumnya sehingga dimulai kosong.
- **Pemulihan 1-Klik & Integrasi Jadwal**: Menambahkan banner & tombol **`Salin Rombel & Murid dari Ganjil`** (`POST /admin/rombel/salin-dari-ganjil`) di halaman **Master Rombel Admin** bila ditemukan rombel hilang atau `0 Murid` pada Semester Genap (idempoten, tidak menimpa rombel yang sudah terisi), integrasi otomatis di `SchoolScheduleService` saat rombel baru dibuat di Genap, serta command Artisan idempoten **`php artisan rombel:sync-semester`** (`--year`, `--dry-run`).
- **Sinkronisasi Versi & Pengujian**: Memperbarui cache Service Worker (`jurnalguru-static-v1.4.0`), Guide Book `docs/` ke `v1.4.0`, dan menambahkan `tests/Feature/SemesterRombelCarryoverTest.php`.

---

## [v1.3.0] — 2026-12-27

Penambahan fitur minor baru (*backward-compatible*): **Kolom Terpisah `NISN` & `NIS` Peserta Didik + Sinkronisasi Excel Multi-Sheet**.

### Fitur Baru
- **Skema & Model `ClassStudent` (`nisn` & `nis` terpisah)**: Menambahkan migrasi kolom `nisn` (`VARCHAR 20`, indexed) dan `nis` (`VARCHAR 30`, indexed) beserta *backfill* otomatis dari `nis_nisn` lama. Helper model (`normalizeNisn`, `normalizeNis`, `composeNisNisn`, `parseCombinedNisNisn`) otomatis melakukan *zero-pad* `'0'` untuk NISN 9 digit berawalan `10–14` dan menjaga kolom `nis_nisn` tetap sinkron agar Portal Nilai Mandiri Murid kompatibel mundur.
- **Command Artisan Idempoten (`students:sync-nisn`)**: Menambahkan `StudentNisnImportService` dan `php artisan students:sync-nisn {file}` (`--year`, `--semester`, `--dry-run`, `--no-pad`) untuk menyinkronkan data dari file absen Excel multi-sheet (format kolom terpisah Kelas 7 & gabungan Kelas 8/9), lengkap dengan laporan per rombel, deteksi duplikat NISN/NIS, dan zero-pad 10 digit.
- **Admin Master Rombel & Template/Import Excel 5 Kolom**: Menampilkan kolom **`NISN`** dan **`NIS`** terpisah pada tabel `/admin/rombel/{id}`, modal Tambah/Edit Murid, serta Template Excel resmi 5 kolom (`No | NISN | NIS | Nama Lengkap | Jenis Kelamin (L/P)`) dengan format sel Text (`@`). Import Excel mendukung format baru 5 kolom maupun format lama 4 kolom.
- **Portal Nilai Mandiri Murid (`StudentGradeShareService`)**: Pencarian dan hitungan murid belum memiliki identitas kini memeriksa `nisn`, `nis`, dan `nis_nisn` sekaligus.
- **Sinkronisasi Versi & Pengujian**: Memperbarui cache Service Worker (`jurnalguru-static-v1.3.0`), seluruh Guide Book `docs/` ke `v1.3.0`, dan menambahkan `tests/Feature/StudentNisnManagementTest.php`.

---

## [v1.2.1] — 2026-12-27

Pembaruan *patch* keamanan & hak akses akun: **Penguncian Kolom Email pada Profil Guru**.

### Perubahan
- **Pembatasan Perubahan Email Guru (`AuthController::updateProfile`, `resources/views/profile/edit.blade.php`)**: Kolom **Email** pada halaman **`Profil & Tanda Tangan Digital`** kini dikunci (`Terkunci` / `disabled`) untuk akun **`guru`** dan diabaikan secara penuh di sisi server saat menyimpan profil, sehingga email guru hanya dapat diubah oleh **Administrator** melalui menu *Master Guru*. Akun **`admin`** tetap dapat mengubah email secara normal.
- **Tombol Lihat / Sembunyikan Kata Sandi (`resources/views/auth/login.blade.php`, `resources/views/profile/edit.blade.php`)**: Menambahkan tombol ikon mata (*hide/unhide password*) pada input kata sandi di halaman **Login** dan ubah kata sandi pada halaman **Profil**.
- **Perbaikan Layout Halaman Profil (`resources/views/profile/edit.blade.php`)**: Mengubah wadah sempit `max-w-3xl` menjadi grid penuh 2 kolom responsif (`xl:col-span-8` form profil + `xl:col-span-4` kartu ringkasan akun, pratinjau blok TTD dokumen resmi, dan catatan keamanan akun) sehingga tidak ada ruang kosong di sisi kanan pada layar desktop.
- **Sinkronisasi Versi & Dokumentasi**: Memperbarui cache Service Worker (`jurnalguru-static-v1.2.1`), versi pada seluruh berkas Guide Book `docs/` ke `v1.2.1`, menambahkan catatan bahwa email guru hanya bisa diubah Admin, serta menambahkan pengujian di `tests/Feature/DatabaseAndAuthSecurityTest.php`.

---

## [v1.2.0] — 2026-12-27

Penambahan fitur minor baru (*backward-compatible*): **Progressive Web App (PWA) JurnalGuru & Pembaruan Ikon Monogram `JG`**.

### Fitur Baru
- **Install Aplikasi ke Layar Utama (Android, iPhone/iPad & Desktop)**: Menambahkan `public/manifest.webmanifest` (`display: standalone`, pintasan *Jadwal Hari Ini*, *Buku Kelas*, dan *Panduan Guru*), tombol **`Install Aplikasi JurnalGuru`** pada halaman `/login` dan Menu Akun (Mobile & Desktop — otomatis tersembunyi saat sudah terinstal), serta modal panduan manual otomatis untuk **iPhone/iPad Safari** dan fallback Android/Desktop.
- **Service Worker Aman & Halaman Offline Ramah**: Menambahkan `public/sw.js` (`jurnalguru-static-v1.2.0`) dengan strategi *stale-while-revalidate* khusus aset statis dan fallback `public/offline.html` saat koneksi terputus. Seluruh halaman sensitif/dinamis (HTML terautentikasi, `/nilai-murid/*`, `/sso/*`, `/login`, `/logout`, `/admin/backup/*`, `/livewire`, dan seluruh ekspor/download/cetak) tetap **network-only** dan tidak pernah di-cache. Portal Nilai Mandiri Murid (`/nilai-murid/*`) tidak mendaftarkan Service Worker.
- **Aset Ikon & Favicon Monogram `JG` (Opsi B)**: Menambahkan `public/icons/icon-192.png`, `public/icons/icon-512.png`, dan `public/icons/icon-maskable-512.png` serta memperbarui `public/favicon.svg`, `public/apple-touch-icon.png`, `public/favicon-32x32.png`, `public/favicon-16x16.png`, dan `public/favicon.ico` dari monogram lama `AG` ke **`JG`** bernuansa emerald gelap.
- **Konfigurasi Cache Nginx (`docker/nginx.conf`)**: Menambahkan header khusus untuk `/sw.js` (`Cache-Control: no-cache, no-store, must-revalidate`, `Service-Worker-Allowed: /`) dan `/manifest.webmanifest` (`application/manifest+json`, `no-cache`).
- **Sinkronisasi Guide Book & Pengujian**: Memperbarui versi seluruh dokumentasi `docs/` ke `v1.2.0` beserta panduan instalasi PWA satu klik, serta menambahkan `tests/Feature/PwaSupportTest.php`.

---

## [v1.1.2] — 2026-12-25

Pembaruan *patch* keamanan & kesiapan produksi Docker (**Docker Compose Unified** di VPS Ubuntu 24.04):

### Perubahan
- **Upgrade Runtime (`Dockerfile`)**: Menaikkan base image dari `php:8.2-fpm-bookworm` (EOL keamanan 31 Des 2026) ke **`php:8.3-fpm-bookworm`** (didukung hingga 31 Des 2027) serta menambahkan *healthcheck* `/up`.
- **Hardening Keamanan (`Dockerfile`, `docker/entrypoint.sh`, `.dockerignore`, `docker-compose.yml`, `docker/nginx.conf`)**: Memperketat izin `storage/app/backups` dari `777` menjadi **`750`**, mengikat port lokal `docker-compose.yml` ke `127.0.0.1` agar tidak melewati firewall UFW, mengecualikan `.env.*`, `storage/app/backups/*`, `storage/app/public/*`, dan `database/*.sqlite` dari build context Docker, memblokir eksekusi PHP di `/storage/`, menambahkan `server_tokens off`, serta memindahkan header keamanan ke Nginx Host agar tidak duplikat.
- **Tuning Performa (`docker/php.ini`, `docker/php-fpm-pool.conf`)**: Meningkatkan OPcache (`192 MB`, `20.000` file) dan menambahkan pool PHP-FPM `pm = ondemand` (`max_children = 10`, idle timeout `30s`) agar hemat RAM saat tidak digunakan.

---

## [v1.1.1] — 2026-12-25

Pembaruan *patch* (penyesuaian *copywriting* & *branding* resmi tanpa perubahan alur/fitur): **Penetapan Nama Resmi `JurnalGuru`**.

### Perubahan
- **Nama Resmi `JurnalGuru`**: Menjadikan **`JurnalGuru`** (dengan subjudul *Sistem Administrasi Guru Terpadu*) sebagai nama resmi di:
  - Halaman **Login** (`resources/views/auth/login.blade.php` — judul tab `Masuk — JurnalGuru`, heading utama `JurnalGuru`, dan footer hak cipta).
  - **Sidebar** (`resources/views/layouts/app.blade.php` — nama aplikasi `JurnalGuru` dan inisial fallback logo `JG`).
  - **Judul Tab Browser** & fallback header (`@yield('title', 'JurnalGuru') — JurnalGuru | ...`, `student-grades-closed.blade.php`).
  - **Footer** aplikasi (`© 2026 JurnalGuru — Sistem Administrasi Guru Terpadu • ...`).
  - **Default `config/app.php`** (`APP_NAME` default `JurnalGuru` dan `version` menjadi `1.1.1`).
  - **Peringatan Restore Upload** (`resources/views/admin/backup/index.blade.php`).
  - **Halaman & Kedua Guide Book** (`workspace/guide/index.blade.php`, `docs/README.md`, `docs/GUIDEBOOK_PORTAL_GURU.md/.html`, dan `docs/GUIDEBOOK_PORTAL_ADMIN.md/.html`).

---

## [v1.1.0] — 2026-12-22

Penambahan fitur minor baru (*backward-compatible*): **Menu Panduan Terintegrasi di Sidebar Aplikasi**.

### Fitur Baru
- **Portal Guru (`Panduan Guru` — `/panduan`)**: Menambahkan menu **`Panduan Guru`** langsung di sidebar kiri (*Buku Administrasi Kelas*) agar Bapak/Ibu Guru dapat membaca buku panduan lengkap langsung di dalam aplikasi, mencari topik secara cepat, serta membuka **`Versi Cetak / Simpan PDF`** (`/panduan/cetak`) dengan alamat web, kontak sekolah, dan versi aplikasi yang otomatis tersinkronisasi.
- **Portal Admin & Wakasek (`Panduan Admin` & `Panduan Guru` — `/admin/panduan` & `/panduan`)**: Menambahkan menu **`Panduan Admin`** pada kelompok sidebar *Kontrol & Monitoring Admin* (diproteksi khusus peran Admin / `403` bagi non-Admin) sekaligus akses **`Panduan Guru`** dan tab perpindahan cepat antar kedua panduan, lengkap dengan tombol cetak buku PDF (`/admin/panduan/cetak`).
- **Sinkronisasi Dokumentasi**: Memperbarui daftar menu sidebar pada berkas Guide Book (`docs/`) agar tetap 100% sinkron dengan antarmuka aplikasi.

---

## [v1.0.0] — 2026-12-21

Rilis perdana stabil (**Baseline Release**) Sistem Administrasi Guru Terpadu beserta dokumentasi resmi Portal Guru & Portal Admin/Wakasek.

### Fitur Portal Guru
- **Autentikasi & Profil**: Login dengan Email atau NIP, proteksi brute-force (`5` percobaan gagal jeda `60` detik), pengaturan profil, ganti kata sandi (minimal `8` karakter), dan **Tanda Tangan / Paraf Digital** (kanvas sentuh/mouse & unggah PNG transparan).
- **Jadwal Mengajar**: Menu **Jadwal Hari Ini** (ringkasan mingguan Senin–Sabtu & cetak jadwal) serta **Jadwal Utama** (3 tab: *Jadwal Mingguan Saya*, *Matriks Rombel Sekolah* dengan pop-up detail kode guru, dan *Guru Piket & Wali Kelas*).
- **Buku Administrasi Kelas**: Pembuatan buku kelas 1 klik (**Buat Sekaligus dari Jadwal**), pembuatan manual (*Mode Terpandu* & *Mode Mandiri*), Akses Cepat Kelas, Pindah Kelas, serta hapus satuan & hapus massal aman dengan konfirmasi ketik `HAPUS`.
- **Menu 1 — Jurnal Harian**: Aturan 1 hari maksimal 1 jurnal per kelas, sinkronisasi kehadiran otomatis dari Absensi, saran jam pelajaran dari Master Jadwal, tombol **Lihat** rincian murid tidak hadir, **Sync Absen**, dan 3 pilihan Paraf Jurnal Harian.
- **Menu 2 — Absensi**: Kode `.` (Hadir), `d` (Dispen — dihitung Hadir), `s` (Sakit), `i` (Izin), `a` (Alfa), filter **Tanggal KBM Saja** vs **Semua Tanggal**, klik tanggal untuk **Set Semua Hadir (.)**, tombol melayang **Mode HP** (bisa digeser), **Zoom (`70%–150%`)**, rekapitulasi 1 semester, dan pengingat simpan.
- **Menu 3 — Nilai**: Kolom **PH** & **NT** dinamis, pencegahan duplikasi tanggal PH bernilai, konfirmasi nilai murid tidak hadir & dispen (S/I/A/D), kontrak belajar fleksibel (total bobot 100%, pembulatan 0/1/2 desimal, Nilai Kehadiran Otomatis dengan toleransi Sakit/Izin vs Manual, salin rumus antar kelas), bantuan **Set Nilai Sama dengan Absen 1**, **Paste Excel** (`Ctrl + V`), **Import Excel**, sorting multi-kolom, 3 baris statistik otomatis (**MAX**, **MIN**, **AVERAGE**), kontrol **Zoom**, anti auto-zoom iOS Safari, serta kontrol privasi akses supervisi Admin/Wakasek.
- **Sharing Nilai Mandiri untuk Murid**: Link slug unik per kelas, verifikasi NIS/NISN, pilihan **Mode Anti-Screenshot** (*Tekan & Tahan* / *Intip 8 Detik* + watermark) vs **Mode Normal**, serta keterangan jelas untuk nilai `0` (**`0 • Tidak Menyerahkan Tugas`** untuk NT, **`0 • Tidak Mengikuti Pelajaran (Alpa)`** untuk PH, dan **`Belum Dinilai`** untuk kolom baru).
- **Modul Ajar**: Unggah PDF modul ajar, alur pengajuan **Draf Mandiri** → **Menunggu Telaah** → **Disetujui / Sah** / **Perlu Revisi** (dengan catatan revisi Wakasek).
- **Ekspor & Cetak Resmi**: Cetak PDF, unduh PDF, dan ekspor Excel (`.xlsx`) per menu maupun **Cetak Bundel Lengkap (1 Kelas)**.
- **Integrasi SSO**: Tautan satu klik **Portal Guru Web Sekolah (SSO)** dan Single Logout untuk akun Guru.

### Fitur Portal Admin / Wakasek
- **Persiapan Master Data Terpusat**: Pengaturan **Kop Sekolah (2 Logo Kiri & Kanan + Slider Ukuran)**, Kepala Sekolah + TTD, dan **Tahun Ajaran & Semester**; **Master Mapel & Standar KKM/KKTP**; **Master Guru** (multi-mapel, tugas non-mapel, kode mengajar unik, wali kelas, jadwal piket, pintasan TTD); **Master Rombel & Murid** (import Excel, urut abjad A–Z, kelengkapan NIS/NISN); **Master Jadwal Sekolah** (Import Excel 1/2 Shift, **Smart Timetable Builder 6 Langkah**, matriks 6 hari, deteksi bentrok merah, perbaikan bentrok **Select & Tap** + **Urungkan** & **Drag & Drop**, sinkronisasi ke guru, cetak poster PDF & Excel); serta **Kalender & Hari Libur**.
- **Monitoring & Supervisi**: **Dashboard Monitoring** (5 KPI, filter, akses *Read-Only* ke Jurnal, Absensi, Nilai, dan Murid), **Supervisi Modul Ajar** (*Verifikasi*, *Setujui & Sahkan*, *Minta Perbaikan / Revisi*), dukungan penuh bagi **Admin yang Merangkap Mengajar** (*Kelas Saya* vs *Supervisi Seluruh Guru*, *Modul Ajar Saya* vs *Supervisi*), serta **Backup & Restore Database** (cadangan `.sql.gz`, **Otomatis Pra-Restore**, dan konfirmasi kata sandi Admin).

### Dokumentasi
- Penambahan 2 Guide Book resmi (`v1.0.0`) dalam format Markdown dan HTML Siap Cetak PDF di folder [`docs/`](docs/README.md):
  - `docs/GUIDEBOOK_PORTAL_GURU.md` & `docs/GUIDEBOOK_PORTAL_GURU.html`
  - `docs/GUIDEBOOK_PORTAL_ADMIN.md` & `docs/GUIDEBOOK_PORTAL_ADMIN.html`
