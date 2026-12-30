# BUKU PANDUAN ADMINISTRATOR & WAKASEK — PORTAL ADMIN
## JurnalGuru — Sistem Administrasi Guru Terpadu SMP Negeri 2 Lemahabang

> **Edisi & Versi:** `v1.4.1`  
> **Sasaran Pembaca:** Administrator Sistem, Operator Sekolah, dan Wakasek Kurikulum *(termasuk Admin yang merangkap mengajar)*  
> **Alamat Aplikasi:** `[URL Aplikasi]`  
> **Kontak Pengelola Sistem:** `[Kontak Admin]`  
> **Hak Cipta:** © 2026 JurnalGuru — Sistem Administrasi Guru Terpadu • SMP Negeri 2 Lemahabang. *Seluruh hak cipta dilindungi.*

---

## Daftar Isi

- [Bagian Pembuka: Peran Admin / Wakasek & Struktur Panel](#bagian-pembuka-peran-admin--wakasek--struktur-panel)
- [Bab 1: Persiapan 1 — Kop Surat Sekolah & Tahun Ajaran (`Kop Sekolah & Tahun Ajaran`)](#bab-1-persiapan-1--kop-surat-sekolah--tahun-ajaran-kop-sekolah--tahun-ajaran)
- [Bab 2: Persiapan 2 — Master Mapel & Standar KKM / KKTP (`Mapel & Standar KKM/KKTP`)](#bab-2-persiapan-2--master-mapel--standar-kkm--kktp-mapel--standar-kkmkktp)
- [Bab 3: Persiapan 3 — Data Master Guru & Akun Pengguna (`Master Guru`)](#bab-3-persiapan-3--data-master-guru--akun-pengguna-master-guru)
- [Bab 4: Persiapan 4 — Master Rombel & Peserta Didik (`Master Rombel & Murid`)](#bab-4-persiapan-4--master-rombel--peserta-didik-master-rombel--murid)
- [Bab 5: Persiapan 5 — Master Jadwal Pelajaran Sekolah (`Master Jadwal Sekolah`)](#bab-5-persiapan-5--master-jadwal-pelajaran-sekolah-master-jadwal-sekolah)
- [Bab 6: Persiapan 6 — Kalender Akademik & Hari Libur (`Kalender & Hari Libur`)](#bab-6-persiapan-6--kalender-akademik--hari-libur-kalender--hari-libur)
- [Bab 7: Operasional Rutin — Dashboard Monitoring & Supervisi (`Dashboard Monitoring`)](#bab-7-operasional-rutin--dashboard-monitoring--supervisi-dashboard-monitoring)
- [Bab 8: Operasional Rutin — Supervisi & Verifikasi Modul Ajar (`Supervisi Modul Ajar`)](#bab-8-operasional-rutin--supervisi--verifikasi-modul-ajar-supervisi-modul-ajar)
- [Bab 9: Panduan Khusus Admin yang Merangkap Mengajar](#bab-9-panduan-khusus-admin-yang-merangkap-mengajar)
- [Bab 10: Pemeliharaan, Backup & Restore Database, dan Integrasi SSO (`Backup & Restore DB`)](#bab-10-pemeliharaan-backup--restore-database-dan-integrasi-sso-backup--restore-db)
- [Lampiran A: Checklist Persiapan Awal Semester (1 Halaman — Urutan 1 s.d. 6)](#lampiran-a-checklist-persiapan-awal-semester-1-halaman--urutan-1-sd-6)
- [Lampiran B: Checklist Rutin Mingguan & Akhir Semester](#lampiran-b-checklist-rutin-mingguan--akhir-semester)
- [Lampiran C: Tanya Jawab & Solusi Masalah Admin (FAQ)](#lampiran-c-tanya-jawab--solusi-masalah-admin-faq)

---

## Alur Urutan Wajib Setup Admin di Awal Semester

> **⚠️ Penting:** Selalu ikuti urutan **Langkah 1 → 6** saat menyiapkan Tahun Ajaran atau Semester baru. Master Jadwal Sekolah membutuhkan data **Master Guru** dan **Master Rombel** yang sudah lengkap terlebih dahulu.

```mermaid
flowchart LR
    A1["1. Kop Sekolah &<br/>Tahun Ajaran"] --> A2["2. Mapel &<br/>Standar KKM/KKTP"]
    A2 --> A3["3. Master Guru &<br/>Akun Pengguna"]
    A3 --> A4["4. Master Rombel &<br/>Peserta Didik"]
    A4 --> A5["5. Master Jadwal<br/>Sekolah + Sinkron"]
    A5 --> A6["6. Kalender &<br/>Hari Libur"]
    A6 --> A7["Operasional:<br/>Monitoring • Modul Ajar<br/>• Backup DB"]
```

---

## Bagian Pembuka: Peran Admin / Wakasek & Struktur Panel

### 1. Prinsip Dasar Panel Administrator

1. **Pusat Tunggal (*Single Source of Truth*):** Data sekolah, standar KKTP, akun guru, kode mengajar, wali kelas, jadwal piket, rombel, daftar murid, master jadwal, dan hari libur cukup diatur **satu kali oleh Admin** — seluruh guru otomatis menerima data yang seragam.
2. **Mode Kontrol Admin (*Read-Only* / Hanya Lihat):** Saat Admin membuka buku kelas milik guru lain, Admin dapat memantau seluruh isian serta mencetak PDF/Excel resmi, **tetapi sistem melindungi buku guru agar tidak tidak sengaja terubah oleh Admin**.
3. **Privasi Detail Nilai Guru:** Secara bawaan, rincian angka nilai siswa pada buku guru berstatus **Terkunci** bagi Admin hingga guru pengampu mengaktifkan tombol izin supervisi di menu Nilainya.

### 2. Login & Mengenal 2 Kelompok Menu Sidebar Admin

Masuk di **`[URL Aplikasi]`** memakai Email/NIP dan kata sandi akun Admin. Setelah login, Admin otomatis diarahkan ke **`Dashboard Monitoring`**. Pada sidebar kiri terdapat **2 kelompok menu**:

1. **`Kontrol & Monitoring Admin`** (10 menu pengelolaan pusat):
   - `Dashboard Monitoring`
   - `Kop Sekolah & Tahun Ajaran`
   - `Mapel & Standar KKM/KKTP`
   - `Master Guru`
   - `Master Rombel & Murid`
   - `Master Jadwal Sekolah`
   - `Kalender & Hari Libur`
   - `Supervisi Modul Ajar`
   - `Backup & Restore DB`
   - `Panduan Admin`
2. **`Buku Administrasi Kelas`** (5 menu ruang kerja mengajar):
   - `Jadwal Hari Ini`, `Jadwal Utama`, `Buku Administrasi Kelas`, `Modul Ajar`, dan `Panduan Guru` (khusus berguna bila Admin juga merangkap mengajar, membaca panduan guru, atau untuk supervisi langsung buku guru).

> **🖼️ [Tempat Screenshot Opsional — Sidebar & Dashboard Monitoring Admin]**  
> *Saran gambar: Tangkapan layar sidebar 9 menu Admin dan 5 kartu KPI pada Dashboard Monitoring.*

---

## Bab 1: Persiapan 1 — Kop Surat Sekolah & Tahun Ajaran (`Kop Sekolah & Tahun Ajaran`)

Langkah paling awal agar seluruh dokumen cetak PDF & Excel seluruh guru memiliki kop surat resmi dan periode semester yang benar.

### 1. Mengatur Identitas Kop Surat, 2 Logo, & Pejabat Pengesah

1. Buka menu **`Kop Sekolah & Tahun Ajaran`** di sidebar kiri.
2. Pada kolom kiri (**Identitas Kop Surat Resmi & Titimangsa**), lengkapi:
   - **`Baris Kop 1 (Pemerintah Daerah)`** dan **`Baris Kop 2 (Dinas / Yayasan)`**
   - **`Nama Sekolah *`**, **`NPSN`**, **`Kota Default Titimangsa *`**
   - **`Alamat Lengkap Sekolah`**, **`Telepon Sekolah`**, dan **`Email Sekolah`**
3. Atur **2 Logo Kop Surat**:
   - **`Logo Kop Kiri (Pemda / Yayasan)`** dan **`Logo Kop Kanan (Logo Sekolah)`** — unggah gambar (format PNG, JPG, JPEG, WebP).
   - Geser slider **`Ukuran Tinggi Logo Kiri`** / **`Kanan`** (`40–160 px`) sambil melihat pratinjau langsung di bawahnya.
   - Centang **`Kunci Ukuran Presisi Sama Besar (Logo Kiri = Logo Kanan)`** agar kedua logo tampil seimbang otomatis. *(Gunakan centang `Hapus Logo Kiri/Kanan` bila ingin menghapus logo lama.)*
4. Pada bagian **`Pejabat Pengesah (Kepala Sekolah)`**:
   - Isi **`Nama Lengkap & Gelar Kepala Sekolah *`** dan **`NIP Kepala Sekolah`**.
   - Pasang tanda tangan Kepala Sekolah lewat **`Kanvas TTD Kepala Sekolah`** (gores langsung + tombol **`Bersihkan`**) atau **`Atau Upload PNG TTD Kepala Sekolah`**.
5. Klik tombol hijau **`Simpan Pengaturan Sekolah & Kop`**.

### 2. Mengelola Periode Tahun Ajaran & Semester

Pada kolom kanan (**Tambah Periode Tahun Ajaran & Semester**):
1. Isi **`Tahun Ajaran *`** (misal `2026/2027`), pilih **`Semester *`** (`Ganjil` / `Genap`), serta **`Tanggal Mulai`** dan **`Tanggal Selesai`** (opsional), lalu simpan untuk menambahkan periode baru.
   - **💡 Pewarisan Rombel Otomatis:** Saat membuat **Semester `Genap`** pada Tahun Ajaran yang sama, seluruh **rombel & peserta didik** dari Semester **`Ganjil`** otomatis disalin (arsip `Ganjil` tetap aman & beku). Jika ada rombel `Genap` yang terlanjur kosong (`0 Murid`), gunakan tombol 1-klik **`Salin Rombel & Murid dari Ganjil`** di menu **Master Rombel** atau perintah `php artisan rombel:sync-semester`. Saat membuat **Semester `Ganjil` baru** (periode tahun ajaran baru), rombel dimulai kosong.
2. Pada daftar periode di bawahnya:
   - Klik **`Aktifkan`** untuk menjadikan periode tersebut sebagai semester aktif seluruh sekolah.
   - Klik **`Hapus`** jika ada periode salah input yang ingin dihapus.
3. **Melihat Arsip Semester Lama:** Cukup pilih periode `(Arsip)` melalui dropdown **Tahun Ajaran & Semester** di pojok kanan atas bar aplikasi. Data semester sebelumnya selalu tersimpan aman!

> **🖼️ [Tempat Screenshot Opsional — Halaman Kop Sekolah & Tahun Ajaran]**  
> *Saran gambar: Pratinjau 2 logo kop surat dengan slider ukuran dan panel Tambah Periode Tahun Ajaran.*

---

## Bab 2: Persiapan 2 — Master Mapel & Standar KKM / KKTP (`Mapel & Standar KKM/KKTP`)

Hanya Admin yang berwenang mengatur standar KKM/KKTP. Begitu disimpan, standar langsung berlaku otomatis pada seluruh buku nilai guru.

1. Buka menu **`Mapel & Standar KKM/KKTP`**.
2. Isi nilai **`KKM / KKTP Default Global Sekolah`** (`0–100`) sebagai nilai acuan awal.
3. **Menambah Mata Pelajaran Baru:**
   - Klik tombol **`+ Tambah Mata Pelajaran`**.
   - Masukkan Kode Mapel, Nama Mata Pelajaran, **`KKTP Default *`**, dan nilai KKTP per tingkat kelas (`VII`, `VIII`, `IX`), lalu klik **`Tambahkan`**.
4. **Mengubah Matriks KKTP Massal:**
   - Ubah angka KKTP default atau KKTP per tingkat langsung pada tabel matriks.
   - Klik tombol hijau **`Simpan Seluruh Standar KKM / KKTP`**.
5. **Menghapus Mapel & Fitur `Bersihkan`:**
   - Klik **`Hapus`** di kolom kanan baris mapel untuk menghapus mata pelajaran yang tidak terpakai.
   - **⚠️ Hati-hati dengan tombol `Bersihkan`:** Tombol ini membuka modal **`Konfirmasi Bersihkan Seluruh Kelas Mapel`** untuk menghapus seluruh buku administrasi kelas yang menggunakan mapel tersebut. Gunakan hanya saat benar-benar diperlukan (misal pembersihan data uji coba).

> **🖼️ [Tempat Screenshot Opsional — Matriks Mapel & Standar KKM/KKTP]**  
> *Saran gambar: Tabel matriks KKTP per mapel & tingkat kelas beserta tombol Simpan Seluruh Standar KKM/KKTP.*

---

## Bab 3: Persiapan 3 — Data Master Guru & Akun Pengguna (`Master Guru`)

Menu **`Master Guru`** adalah pusat data seluruh pendidik, akun login, penugasan mapel, kode mengajar jadwal, wali kelas, jadwal piket, sekaligus tanda tangan digital.

### 1. Menambah Data Master Guru / Admin Baru

1. Buka menu **`Master Guru`** lalu klik tombol **`Tambah Master Guru`**.
2. Isi identitas dasar: Nama Lengkap & Gelar, Email, NIP, Nomor Telepon, Peran (`Guru` atau `Admin`), serta Kata Sandi awal *(bawaan form terisi `guru123` — segera beri tahu guru agar menggantinya minimal 8 karakter di menu Profil)*.
3. Atur penugasan mengajar & kode guru:
   - Pilih Mata Pelajaran yang diampu (mendukung **lebih dari 1 mata pelajaran** / multi-mapel) beserta **Kode Mengajar unik** (tidak boleh duplikat antar guru karena dipakai pada Master Jadwal).
   - Untuk pejabat/tenaga yang tidak mengajar mapel tertentu (misalnya **Kepala Sekolah**), gunakan isian **Tugas Non-Mapel** (`role_label`) tanpa harus membuat mata pelajaran palsu.
4. *(Opsional)* Tetapkan penugasan **`Wali Kelas`** dan centang **`Hari Piket`** (bisa lebih dari 1 hari).
5. Simpan data guru.

### 2. Mengelola, Mencari, Mengurutkan, & Membantu Guru

- **Pencarian & Pengurutan (`Urutkan:`):** Cari berdasarkan nama, NIP, telepon, atau kode; atau urutkan tabel lewat dropdown **`Urutkan:`** (Nama A→Z/Z→A, NIP, Telepon, Kode Mapel, Kode Mengajar, Wali Kelas, Hari Piket, **`TTD (Belum Ada TTD Dulu)`**, **`TTD (Sudah Ada TTD Dulu)`**, hingga Status).
- **Pintasan Tanda Tangan Digital Guru:** Di kolom **TTD Digital**, klik tombol **`+ Upload TTD`** (atau klik gambar TTD yang sudah ada) untuk langsung mengunggah atau menggambar TTD guru tanpa harus masuk ke form Edit penuh.
- **Membantu Guru Lupa Kata Sandi:** Klik tombol **`Edit`** pada baris guru → isi kata sandi baru → simpan, lalu informasikan sandi barunya kepada guru.
- **Menonaktifkan / Mengaktifkan Akun:** Klik tombol **`Off`** (menonaktifkan akun agar tidak bisa login — juga otomatis memblokir SSO) atau **`On`** (mengaktifkan kembali).
- **Menghapus Akun:** Klik tombol **`×`** *(waspada: menghapus akun guru ikut menghapus seluruh buku kelas milik guru tersebut; lebih aman memakai tombol **`Off`** bila guru pensiun/mutasi agar arsip kelas tetap utuh)*.

> **🖼️ [Tempat Screenshot Opsional — Halaman Data Master Guru]**  
> *Saran gambar: Tabel Master Guru dengan dropdown Urutkan, kolom Kode Mengajar, Wali Kelas, Guru Piket, dan tombol + Upload TTD.*

---

## Bab 4: Persiapan 4 — Master Rombel & Peserta Didik (`Master Rombel & Murid`)

Satu daftar murid di Rombel otomatis dipakai bersama oleh **seluruh guru mata pelajaran** yang mengajar di kelas tersebut.

### 1. Membuat Rombongan Belajar (Rombel) Baru

1. Buka menu **`Master Rombel & Murid`**.
2. Klik **`Tambah Rombel Baru`** *(atau **`+ Tambah Rombel Sekarang`** jika belum ada rombel)*.
3. Pilih Tingkat Kelas, ketik Nama Rombel (misal `VII-A`), dan pilih **Wali Kelas** dari daftar Master Guru (Nama, NIP, dan TTD Digital wali kelas otomatis sinkron dari Master Guru).
4. Simpan Rombel.

### 2. Mengisi & Merapikan Daftar Peserta Didik per Rombel

Klik kartu Rombel (misal `VII-A`) untuk membuka halaman **`Kelola Rombel`**. Tersedia 5 aksi praktis:
1. **Cara Paling Cepat (Massal) — Import Excel:**
   - Klik **`Unduh Template`** → isi daftar murid dengan format **5 kolom** (`No | NISN | NIS | Nama Lengkap | L/P`; kolom NISN/NIS otomatis bertipe *Text* agar angka `0` di depan tidak hilang; format lama 4 kolom tetap didukung) → klik **`Import Excel Murid`** → unggah file.
2. **Tambah Satuan:** Klik **`+ Tambah Murid`** untuk menambahkan murid baru/pindahan.
3. **Merapikan Urutan Absen:** Klik **`Urut Abjad A-Z`** agar nomor urut absen seluruh murid tersusun alfabetis rapi seketika.
4. **Edit Data & Melengkapi NISN / NIS:** Klik **`Edit`** pada baris murid.
   - **💡 Penting untuk Portal Nilai Murid:** Pastikan kolom **`NISN`** dan/atau **`NIS`** terisi lengkap dan tidak ganda dalam satu rombel agar murid dapat melihat nilainya secara mandiri saat guru mengaktifkan *Sharing Nilai Murid*. *(Admin juga dapat melakukan sinkronisasi massal dari file absen multi-sheet lewat perintah `php artisan students:sync-nisn`.)*
5. **Hapus Murid:** Hapus satu per satu atau centang beberapa murid untuk hapus massal.

> **🖼️ [Tempat Screenshot Opsional — Halaman Kelola Rombel & Import Excel Murid]**  
> *Saran gambar: Tabel daftar peserta didik dengan tombol + Tambah Murid, Import Excel Murid, Unduh Template, dan Urut Abjad A-Z.*

---

## Bab 5: Persiapan 5 — Master Jadwal Pelajaran Sekolah (`Master Jadwal Sekolah`)

Menu ini adalah pusat penyusunan jadwal KBM sekolah oleh Wakasek Kurikulum / Admin.

### 1. Memeriksa Kesiapan 2 Pilar Master Data

Saat membuka **`Master Jadwal Sekolah`**, perhatikan **Banner Status Kesiapan 2 Pilar** di bagian atas:
- **1. Data Master Guru** (seluruh guru aktif sudah memiliki mapel & kode mengajar)
- **2. Master Rombel & Murid** (seluruh rombel tahun ajaran aktif sudah dibuat)

Jika banner masih berwarna kuning (**⚠️**), klik **`Lihat Checklist Kesiapan`** untuk melihat daftar guru yang datanya belum lengkap, lalu lengkapi dulu sebelum menyusun jadwal baru. Jika sudah hijau (**✅ Prasyarat Master Data Siap & Terkunci**), Anda siap menyusun jadwal!

### 2. Membuat Jadwal Baru dari Awal (2 Pilihan Jalur)

Klik tombol hijau **`Buat Jadwal Baru dari Awal`** di kanan atas. Muncul jendela pilihan **2 metode**:

- **Pilihan 1 — `Import File Excel (.xlsx / .csv)`** *(juga bisa diakses langsung dari tombol **`Import Excel`** di toolbar)*:
  1. Klik **`Buat dengan Import Excel`**.
  2. Unduh template sesuai model sekolah (**1 Shift** atau **2 Shift**).
  3. Isi jadwal di Excel lalu unggah file `.xlsx` / `.csv` dan klik **`Buat Jadwal Baru dari File Excel`**.
- **Pilihan 2 — `Susun Lewat 6 Tahapan Wizard` (*Smart Timetable Builder*):**
  1. Klik **`Lanjut ke 6 Tahapan`** untuk masuk ke wizard berurutan:
     - **Step 1 (Shift):** pilih **`🏢 1 Shift Reguler (Semua Kelas Pagi)`** atau **`🔄 2 Shift: Pagi & Siang`** dan atur pembagian rombel.
     - **Step 2 (Waktu):** atur durasi per JP, jam masuk, jumlah hari belajar, dan **Alokasi Jumlah JP per Hari**.
     - **Step 3 (Kegiatan Non-KBM):** tambahkan jam tetap seperti Upacara, Istirahat, atau Pembiasaan.
     - **Step 4 (Rombel & Beban Guru):** atur alokasi beban mengajar tiap guru per rombel (terkunci sesuai Master Guru & Master Rombel).
     - **Step 5 (Metode):** pilih metode penjadwalan (generator otomatis anti-bentrok atau matriks kosong).
     - **Step 6 (Konfirmasi):** tinjau ringkasan dan jalankan generate jadwal!

### 3. Mengelola Matriks 6 Hari & Mengatasi Bentrok Tanpa Pusing

Setelah jadwal terbentuk, seluruh 6 hari (**Senin–Sabtu**) tampil dalam matriks interaktif:
- **Deteksi Bentrok Otomatis:** Jika ada 1 guru terjadwal di 2 kelas pada jam yang sama, sistem menandai sel tersebut dengan **warna merah** beserta daftar bentrok di atas. Jika bebas bentrok, muncul banner hijau **`Jadwal Sempurna & Bebas Bentrok`**.
- **Cara Memperbaiki Bentrok Secara Langsung (2 Cara):**
  1. **Select & Tap (Klik Pilih → Klik Tujuan):** Klik sel bentrok (berubah menjadi warna biru/indigo terpilih) → perhatikan sel lain di kolom kelas yang sama: warna **hijau** menandakan tujuan **aman bebas bentrok**, sedangkan **kuning** menandakan masih bentrok → klik sel tujuan hijau untuk langsung menukar! Jika ingin membatalkan, klik tombol **Urungkan** yang muncul.
  2. **Drag & Drop:** Tekan-tahan sel lalu seret dan lepaskan di atas sel tujuan dalam kolom kelas yang sama.
  *(Selain itu tersedia modal **`Edit Guru & Mapel Jadwal`** untuk mengganti isi 1 sel secara manual — termasuk kegiatan bersama berteks panjang seperti `PEMBIASAAN` — dan modal **`Tukar Jadwal (Swap Slot)`**.)*
- **Panel Legenda `Semua Kode Guru, Wali Kelas & Guru Piket`:** Di bawah matriks, Anda bisa mencari kode guru lewat kotak pencarian atau mengklik kartu seorang guru untuk **menyorot seluruh jam mengajarnya** sepanjang Senin–Sabtu.

### 4. Sinkronisasi ke Guru & Cetak Poster Jadwal

1. **Wajib setelah selesai menyusun/mengubah jadwal:** Klik tombol **`Sinkronkan ke Guru`** (lalu konfirmasi **OK**). Seluruh hari mengajar dan jam pelajaran di Portal Guru langsung diperbarui otomatis sehingga guru bisa langsung membuat buku kelas dalam 1 klik!
2. Klik **`Cetak / Cetak PDF`** untuk mencetak poster jadwal resmi (otomatis menyesuaikan 1 Shift atau 2 Shift), atau klik **`Export Excel`** untuk mengunduh versi Excel poster.

> **🖼️ [Tempat Screenshot Opsional — Master Jadwal Sekolah & Select/Tap Swap]**  
> *Saran gambar: Matriks jadwal 6 hari dengan 5 tombol utama di atas dan contoh sel bentrok merah + pratinjau tujuan aman hijau.*

---

## Bab 6: Persiapan 6 — Kalender Akademik & Hari Libur (`Kalender & Hari Libur`)

> **ℹ️ Otomatis:** **Hari Minggu** sudah dideteksi otomatis sebagai hari libur (`Min`) pada seluruh absensi guru tanpa perlu ditambahkan manual.

1. Buka menu **`Kalender & Hari Libur`**.
2. Klik tombol **`Tambah Hari Libur / Agenda`**.
3. Isi **`Nama Hari Libur / Agenda Kegiatan *`** (misal *HUT RI*, *PTS Ganjil*, *Classmeeting*, *Libur Akhir Semester*).
4. Pilih tanggal tunggal atau rentang tanggal mulai–selesai.
5. Pilih **`Kategori Agenda *`** (misal `Libur Nasional / Tanggal Merah`, `Libur Akhir Semester`, dll.).
6. Pastikan centang **`Meliburkan KBM Tatap Muka (Kolom Absensi Diarsir)`** aktif jika pada tanggal tersebut tidak ada KBM tatap muka (sel yang kosong tidak akan dihitung alfa di absensi guru).
7. Klik **`Simpan Agenda`**. Untuk menghapus agenda yang batal/keliru, klik **`Hapus`** pada baris agenda tersebut.

> **🖼️ [Tempat Screenshot Opsional — Halaman Kalender & Hari Libur]**  
> *Saran gambar: Daftar agenda/tanggal merah dan modal Tambah Hari Libur / Agenda Sekolah.*

---

## Bab 7: Operasional Rutin — Dashboard Monitoring & Supervisi (`Dashboard Monitoring`)

Menu **`Dashboard Monitoring`** adalah layar utama bagi Admin dan Wakasek Kurikulum untuk memantau kedisiplinan administrasi seluruh guru secara real-time:

1. **5 Kartu Ringkasan KPI** di bagian atas:
   - **`Guru Aktif`** | **`Total Kelas Administrasi`** | **`Jurnal Harian Terisi`** | **`Hari Absensi Tercatat`** | **`Rata-rata Ketuntasan KKTP`**
2. **Filter Bar & Pintasan Cepat:**
   - Saring tabel menggunakan **`Filter Guru`**, **`Filter Mata Pelajaran`**, **`Tingkat Kelas`**, atau **`Pencarian Cepat`** → klik **`Terapkan Filter`** (atau **`Reset`** untuk menampilkan semua).
   - Tersedia pintasan cepat **`+ Buat Akun Guru`** dan **`Atur KKM / KKTP`** di sudut kanan atas tabel.
3. **Matriks Pengawasan Buku Administrasi Seluruh Guru:**
   - Pada kolom kanan **`Kontrol Langsung Semua Menu`**, setiap baris kelas menyediakan **4 tombol langsung**:
     - **`Jurnal`** — memantau Jurnal Harian guru (*Read-Only*) & cetak PDF/Excel.
     - **`Absensi`** — memantau Absensi Bulanan & Rekap Semester guru (*Read-Only*) & cetak PDF/Excel.
     - **`Nilai`** — melihat status nilai kelas guru. Jika guru belum membuka izin, muncul layar **`Buku Nilai Detail Terkunci`**; setelah guru menekan tombol izin akses di akunnya, Admin dapat melihat rincian nilai & mencetak laporan dalam mode *Read-Only*.
     - **`Murid`** — melihat halaman ringkasan daftar murid & pengaturan buku kelas milik guru tersebut.

> **🖼️ [Tempat Screenshot Opsional — Matriks Pengawasan Dashboard Monitoring]**  
> *Saran gambar: Tabel Matriks Pengawasan dengan kolom Jurnal, Absensi, Nilai & KKTP, serta 4 tombol aksi kanan.*

---

## Bab 8: Operasional Rutin — Supervisi & Verifikasi Modul Ajar (`Supervisi Modul Ajar`)

1. Klik menu **`Supervisi Modul Ajar`** di sidebar kiri (otomatis membuka tab **`Supervisi & Verifikasi Seluruh Guru`**; angka kuning berkedip menunjukkan jumlah modul baru yang menunggu telaah).
2. Gunakan kartu statistik (`Menunggu Telaah`, `Disetujui / Sah`, `Perlu Revisi`) dan filter status/mapel/guru untuk menemukan modul yang ingin ditelaah.
3. Klik tautan **`Buka PDF Dokumen`** (atau **`Unduh`**) untuk membaca isi berkas PDF modul ajar guru.
4. Berikan keputusan verifikasi:
   - **Modul berstatus `Menunggu Telaah`:** Klik tombol hijau **`Verifikasi`** untuk membuka modal **`Telaah & Verifikasi Modul Ajar`**, lalu pilih salah satu dari 2 keputusan:
     1. **`Setujui & Sahkan`** → *(opsional)* tulis **`Catatan Apresiasi / Pengesahan`** → klik **`Setujui & Sahkan Modul Ajar`**.
     2. **`Minta Perbaikan / Revisi`** → **wajib** isi **`Catatan Masukan / Bagian yang Perlu Direvisi *`** (langsung tampil di akun guru) → klik **`Kirim Permintaan Revisi`**.
   - **Modul berstatus `Disetujui / Sah`:** Jika di kemudian hari ditemukan bagian yang perlu diperbaiki, klik tombol **`Revisi`** untuk mengembalikannya ke guru dengan catatan perbaikan.
   - **Modul berstatus `Perlu Revisi`:** Tersedia tombol **`Sahkan`** apabila Anda ingin langsung menyetujuinya.

> **🖼️ [Tempat Screenshot Opsional — Modal Telaah & Verifikasi Modul Ajar]**  
> *Saran gambar: Modal keputusan Setujui & Sahkan vs Minta Perbaikan / Revisi dengan kolom catatan masukan.*

---

## Bab 9: Panduan Khusus Admin yang Merangkap Mengajar

Apabila akun Admin / Wakasek juga mengampu mata pelajaran di kelas tertentu, sistem memisahkan ruang kerja pribadi dan ruang supervisi secara rapi agar tidak tercampur:

1. **Pada Menu `Buku Administrasi Kelas`:**
   - Tab **`Kelas Saya`**: menampilkan hanya buku kelas yang Anda ampu sendiri. Anda memiliki **hak akses penuh** layaknya guru (membuat kelas dengan **`⚡ Buat Sekaligus dari Jadwal`**, mengisi Jurnal, Absensi, Nilai, mengatur Sharing Nilai Murid, dan menghapus buku milik sendiri).
   - Tab **`Supervisi Seluruh Guru`** *(juga bisa diakses lewat pintasan **`Supervisi & Filter Buku Guru`** di sidebar)*: menampilkan buku kelas seluruh guru lain dalam mode **Hanya Lihat (*Read-Only*)**.
2. **Pada Menu `Modul Ajar`:**
   - Tab **`Supervisi & Verifikasi Seluruh Guru`**: untuk menelaah modul ajar milik dewan guru.
   - Tab **`Modul Ajar Saya`**: untuk mengunggah dan mengelola modul ajar dari mata pelajaran yang Anda ampu sendiri.

---

## Bab 10: Pemeliharaan, Backup & Restore Database, dan Integrasi SSO (`Backup & Restore DB`)

### 1. Membuat & Mengunduh Cadangan Database (Backup)

> **💡 Kebiasaan Baik Admin:** Buat backup secara rutin minimal **1 minggu sekali**, serta wajib sebelum dan sesudah momen penting (impor murid massal, sebelum STS/SAS, pembagian rapor, dan sebelum pergantian semester).

1. Buka menu **`Backup & Restore DB`** di sidebar kiri.
2. Klik tombol **`Buat Backup Baru Sekarang`**. Sistem akan membuat berkas cadangan terkompresi (`.sql.gz` / `.sql`) yang tersimpan di server.
3. Klik tombol **`⬇️ Unduh`** pada file backup terbaru untuk menyimpannya juga ke komputer lokal, flashdisk khusus, atau Google Drive sekolah sebagai cadangan ganda!

### 2. Memulihkan Database (Restore) dengan Pengaman Berlapis

> **⚠️ Peringatan Penting:** Proses *Restore* akan mengganti seluruh isi database saat ini dengan kondisi pada file backup yang dipilih.

- **Cara A — Pulihkan dari Daftar Server:** Klik tombol **`🔄 Restore`** pada salah satu berkas cadangan di tabel.
- **Cara B — Pulihkan dari Komputer Lokal:** Klik tombol **`Upload & Restore File`** lalu pilih file `.sql` atau `.sql.gz` dari komputer Anda.
- **Lapisan Keamanan Otomatis Sistem:**
  1. Sebelum proses restore berjalan, sistem otomatis membuat cadangan darurat berlabel **`🛡️ Otomatis (Pra-Restore)`** agar kondisi terakhir tetap bisa dikembalikan bila diperlukan.
  2. File backup otomatis diperiksa keamanannya oleh sistem sebelum dieksekusi.
  3. Admin **wajib mencentang konfirmasi** dan **mengetikkan Kata Sandi akun Admin yang sedang login** agar tidak ada pihak lain yang bisa melakukan restore secara tidak sengaja.

### 3. Catatan Integrasi Single Sign-On (SSO) dengan Website Utama Sekolah

- Apabila integrasi **SSO** antara JurnalGuru dan Website Utama SMP Negeri 2 Lemahabang diaktifkan, **Data Master Guru** pada aplikasi ini menjadi **satu-satunya sumber akun resmi (*Single Source of Truth*)** untuk login guru ke Portal Guru Website Utama Sekolah (email, nama, NIP, mapel, dan status aktif disinkronkan otomatis).
- **Pengelolaan Akun Guru Terpusat di JurnalGuru:** Admin Website Utama **tidak dapat membuat akun berperan Guru** dan akun Guru berstatus **`Tertaut SSO`** bersifat **Hanya Lihat (*Read-Only*)** di Website Utama (tidak dapat diubah, direset kata sandinya, maupun dihapus). Seluruh pembuatan akun guru baru, perubahan data akun, reset kata sandi, penonaktifan (`Off`), hingga penghapusan akun Guru dilakukan terpusat melalui menu **`Master Guru`** pada aplikasi JurnalGuru ini.
- Jika Anda menonaktifkan akun seorang guru (`Off` di menu `Master Guru`), guru tersebut otomatis tidak bisa masuk baik ke JurnalGuru maupun lewat SSO ke Website Utama.
- **Pemisahan Akun Admin:** Demi keamanan sistem, akses **SSO khusus diperuntukkan bagi akun Guru**. Akun Admin Website Utama bersifat lokal tersendiri pada panel Website Utama (dibatasi maksimal **3 akun Admin Utama Website**) dan login melalui jalur terpisah.

> **🖼️ [Tempat Screenshot Opsional — Halaman Backup & Restore DB]**  
> *Saran gambar: Tombol Buat Backup Baru Sekarang, daftar file .SQL.GZ dengan badge Otomatis (Pra-Restore), dan modal konfirmasi sandi Admin.*

---

## Lampiran A: Checklist Persiapan Awal Semester (1 Halaman — Urutan 1 s.d. 6)

> **📋 Ikuti dari atas ke bawah setiap awal Tahun Ajaran / pergantian Semester:**

- [ ] **Langkah 1 — `Kop Sekolah & Tahun Ajaran`**:
  - Pastikan Kop Surat, Logo Kiri & Kanan, serta Nama/NIP/TTD Kepala Sekolah sudah benar.
  - Tambahkan periode Tahun Ajaran & Semester baru lalu klik **`Aktifkan`**.
- [ ] **Langkah 2 — `Mapel & Standar KKM/KKTP`**:
  - Periksa daftar mata pelajaran dan nilai KKTP per tingkat (`VII`, `VIII`, `IX`) → klik **`Simpan Seluruh Standar KKM / KKTP`**.
- [ ] **Langkah 3 — `Master Guru`**:
  - Tambah guru baru / nonaktifkan (`Off`) guru yang sudah tidak mengajar.
  - Pastikan seluruh guru aktif memiliki **Mapel**, **Kode Mengajar unik**, penugasan **Wali Kelas**, dan **Hari Piket**.
- [ ] **Langkah 4 — `Master Rombel & Murid`**:
  - Buat seluruh Rombel pada semester aktif & kaitkan Wali Kelasnya.
  - **`Import Excel Murid`** untuk tiap rombel → klik **`Urut Abjad A-Z`** → pastikan kolom **`NIS / NISN`** terisi lengkap.
- [ ] **Langkah 5 — `Master Jadwal Sekolah`**:
  - Cek banner hijau **Prasyarat Master Data Siap**.
  - Susun jadwal lewat **`Buat Jadwal Baru dari Awal`** (*Import Excel* atau *6 Tahapan Wizard*) → selesaikan semua bentrok hingga muncul banner hijau **`Jadwal Sempurna & Bebas Bentrok`**.
  - Klik **`Sinkronkan ke Guru`** lalu cetak/bagikan poster jadwal (`Cetak / Cetak PDF`).
- [ ] **Langkah 6 — `Kalender & Hari Libur`**:
  - Masukkan daftar tanggal merah nasional, agenda ujian/kegiatan non-KBM, dan libur semester.
- [ ] **Langkah Penutup — `Backup & Restore DB`**:
  - Klik **`Buat Backup Baru Sekarang`** sebagai titik cadangan bersih awal semester!

---

## Lampiran B: Checklist Rutin Mingguan & Akhir Semester

### Rutin Mingguan (5–10 Menit)
- [ ] Cek **`Dashboard Monitoring`** untuk melihat keaktifan pengisian Jurnal Harian dan Absensi seluruh guru.
- [ ] Cek **`Supervisi Modul Ajar`** (jika ada badge kuning berkedip `X Baru`) untuk menelaah, mengesahkan, atau memberi catatan revisi.
- [ ] Perbarui **`Kalender & Hari Libur`** jika ada agenda sekolah / libur mendadak.
- [ ] Buat cadangan database di **`Backup & Restore DB`**.

### Menjelang & Akhir Semester
- [ ] Pastikan kelengkapan **NIS / NISN** seluruh murid di `Master Rombel & Murid` sebelum guru membagikan *Sharing Nilai Murid*.
- [ ] Koordinasikan dengan guru untuk membuka izin supervisi nilai di `Menu 3: Nilai` bila Wakasek/Admin perlu mencetak rekap rapor.
- [ ] Buat backup di **`Backup & Restore DB`** lalu **`⬇️ Unduh`** file `.sql.gz` ke flashdisk/Google Drive sekolah sebagai arsip resmi semester.

---

## Lampiran C: Tanya Jawab & Solusi Masalah Admin (FAQ)

| Pertanyaan / Kendala | Solusi Cepat |
| :--- | :--- |
| **Guru tidak bisa membuat kelas otomatis dari jadwal (tombol kuning tidak muncul).** | Periksa dua hal: (1) pastikan guru tersebut sudah memiliki kode mengajar di **`Master Guru`** dan masuk dalam **`Master Jadwal Sekolah`**, lalu (2) klik tombol **`Sinkronkan ke Guru`** pada menu `Master Jadwal Sekolah`. |
| **Muncul peringatan kuning prasyarat belum lengkap di `Master Jadwal Sekolah`.** | Klik **`Lihat Checklist Kesiapan`** di banner tersebut untuk melihat persis guru mana yang belum memiliki kode mengajar/mapel atau apakah rombel pada semester aktif belum dibuat. |
| **Ada bentrok jadwal (sel berwarna merah) setelah import/generate.** | Gunakan cara tercepat **Select & Tap**: klik sel merah, lalu klik salah satu sel berwarna **hijau** pada kolom kelas yang sama untuk langsung menukar tanpa bentrok. Setelah selesai, jangan lupa klik **`Sinkronkan ke Guru`**. |
| **Guru lupa kata sandi atau akunnya terkunci 60 detik.** | Jika terkunci karena 5× salah sandi, tunggu 60 detik. Jika lupa sandi, buka **`Master Guru`** → klik **`Edit`** pada baris guru tersebut → masukkan kata sandi baru → simpan. |
| **Buku Nilai seorang guru tampil bertuliskan `Buku Nilai Detail Terkunci`.** | Ini adalah fitur privasi bawaan sistem. Minta guru pengampu membuka `Menu 3: Nilai` pada kelas tersebut lalu mengklik **`🔓 Beri Izin Akses ke Admin / Wakasek`**. |
| **Kop surat atau tanda tangan Kepala Sekolah di PDF guru masih kosong/lama.** | Buka **`Kop Sekolah & Tahun Ajaran`**, pastikan Logo Kiri/Kanan dan TTD Kepala Sekolah sudah diunggah/digores lalu klik **`Simpan Pengaturan Sekolah & Kop`**. |
| **Murid tidak ditemukan saat membuka link Sharing Nilai Murid.** | Buka **`Master Rombel & Murid`** → pilih rombel murid tersebut → pastikan nama murid ada dan kolom **`NIS / NISN`** terisi benar tanpa duplikat dengan murid lain di rombel yang sama. |
| **Gagal melakukan Restore Database.** | Pastikan file berformat `.sql` atau `.sql.gz` hasil unduhan resmi aplikasi ini dan kata sandi yang diketik pada kotak konfirmasi benar-benar **kata sandi akun Admin yang sedang login**. |

---

**Kontak Pengelola Sistem:** `[Kontak Admin]`  
**© 2026 JurnalGuru — Sistem Administrasi Guru Terpadu • SMP Negeri 2 Lemahabang (`v1.4.1`)**
