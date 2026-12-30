# BUKU PANDUAN PENGGUNA — PORTAL GURU
## JurnalGuru — Sistem Administrasi Guru Terpadu SMP Negeri 2 Lemahabang

> **Edisi & Versi:** `v1.6.0`  
> **Sasaran Pembaca:** Bapak/Ibu Guru Mata Pelajaran (Pengguna HP maupun Laptop/Komputer)  
> **Alamat Aplikasi:** `[URL Aplikasi]`  
> **Bantuan Teknis:** `[Kontak Admin]`  
> **Hak Cipta:** © 2026 JurnalGuru — Sistem Administrasi Guru Terpadu • SMP Negeri 2 Lemahabang. *Seluruh hak cipta dilindungi.*

---

## Daftar Isi

- [Bagian Pembuka: Kenalan dengan JurnalGuru](#bagian-pembuka-kenalan-dengan-jurnalguru)
- [Bab 1: Langkah Wajib Pertama — Profil Akun & Tanda Tangan Digital](#bab-1-langkah-wajib-pertama--profil-akun--tanda-tangan-digital)
- [Bab 2: Melihat Dashboard & Jadwal Mengajar (`Dashboard` & `Jadwal Utama`)](#bab-2-melihat-dashboard--jadwal-mengajar-dashboard--jadwal-utama)
- [Bab 3: Menyiapkan Buku Administrasi Kelas](#bab-3-menyiapkan-buku-administrasi-kelas)
- [Bab 4: Mengisi Absensi Peserta Didik (`Menu 2: Absensi`)](#bab-4-mengisi-absensi-peserta-didik-menu-2-absensi)
- [Bab 5: Mengisi Jurnal Harian KBM (`Menu 1: Jurnal Harian`)](#bab-5-mengisi-jurnal-harian-kbm-menu-1-jurnal-harian)
- [Bab 6: Mengelola Nilai Peserta Didik (`Menu 3: Nilai`)](#bab-6-mengelola-nilai-peserta-didik-menu-3-nilai)
- [Bab 7: Membagikan Nilai Secara Mandiri & Aman ke Murid (`Sharing Nilai Murid`)](#bab-7-membagikan-nilai-secara-mandiri--aman-ke-murid-sharing-nilai-murid)
- [Bab 8: Mengunggah & Mengelola Modul Ajar (`Modul Ajar`)](#bab-8-mengunggah--mengelola-modul-ajar-modul-ajar)
- [Bab 9: Mencetak & Mengunduh Laporan Resmi (PDF & Excel)](#bab-9-mencetak--mengunduh-laporan-resmi-pdf--excel)
- [Bab 10: Akses Terpadu ke Portal Guru Website Sekolah (SSO)](#bab-10-akses-terpadu-ke-portal-guru-website-sekolah-sso)
- [Lampiran A: Lembar Contekan Cepat (*Cheat Sheet* 1 Halaman)](#lampiran-a-lembar-contekan-cepat-cheat-sheet-1-halaman)
- [Lampiran B: Tanya Jawab Masalah Umum (FAQ)](#lampiran-b-tanya-jawab-masalah-umum-faq)
- [Lampiran C: Kamus Istilah Sederhana (Glosarium)](#lampiran-c-kamus-istilah-sederhana-glosarium)

---

## Alur Kerja Lengkap Portal Guru

```mermaid
flowchart LR
    S1["1. Login & Pasang<br/>TTD Digital"] --> S2["2. Cek Jadwal<br/>Hari Ini & Utama"]
    S2 --> S3["3. Buat Buku Kelas<br/>(1 Klik dari Jadwal)"]
    S3 --> S4["4. Isi Absensi<br/>(Menu 2)"]
    S4 --> S5["5. Isi Jurnal Harian<br/>(Menu 1 — Otomatis Sinkron)"]
    S5 --> S6["6. Isi Nilai &<br/>Atur Rumus NA (Menu 3)"]
    S6 --> S7["7. Sharing Nilai Murid &<br/>8. Modul Ajar"]
    S7 --> S8["9. Cetak Bundel PDF/Excel &<br/>10. SSO Web Sekolah"]
```

---

## Bagian Pembuka: Kenalan dengan JurnalGuru

### 1. Apa Kegunaan Aplikasi Ini untuk Bapak/Ibu Guru?

**JurnalGuru** (*Sistem Administrasi Guru Terpadu*) adalah buku kerja digital yang menggantikan buku tulis manual untuk tiga administrasi utama mengajar: **Jurnal Harian**, **Absensi Siswa**, dan **Buku Nilai**, ditambah **Jadwal Mengajar**, **Modul Ajar**, serta **Portal Lihat Nilai Murid**.

Keunggulan utamanya bagi Bapak/Ibu Guru:
- **Bisa dibuka dari HP maupun Laptop** tanpa perlu mengunduh aplikasi berat dari Play Store/App Store.
- **Tidak perlu menulis ulang berkali-kali**: daftar murid dan wali kelas sudah disiapkan oleh Admin Sekolah; begitu Bapak/Ibu mengisi **Absensi**, jumlah murid Hadir & Tidak Hadir otomatis terisi di **Jurnal Harian** sekaligus bisa langsung menjadi **Nilai Kehadiran**.
- **Anti pusing hitung rumus**: Nilai Akhir (NA), status Tuntas/Remedial sesuai KKTP, nilai tertinggi (MAX), terendah (MIN), dan rata-rata (AVERAGE) terhitung otomatis.
- **Laporan resmi siap cetak**: cukup klik satu tombol untuk mencetak PDF atau Excel lengkap dengan Kop Surat SMP Negeri 2 Lemahabang dan tanda tangan digital.

### 2. Cara Membuka Aplikasi & Memasang Pintasan di Layar Utama HP

Bapak/Ibu cukup membuka browser (**Google Chrome** di HP Android/Laptop, atau **Safari** di iPhone), lalu ketik alamat: **`[URL Aplikasi]`**.

> **📱 Tips Khusus Pengguna HP & Laptop — Install Sebagai Aplikasi (PWA):**
> Kini **JurnalGuru** sudah mendukung instalasi langsung ke Layar Utama HP maupun Laptop sehingga terbuka layar penuh layaknya aplikasi resmi:
> - **Cara Cepat (1 Klik):** Klik tombol **`Install Aplikasi JurnalGuru`** yang tersedia di halaman **Login** atau di dalam **Menu Akun** (pojok kanan atas layar, tepat di atas tombol `Keluar (Logout)`). *(Tombol otomatis tersembunyi bila aplikasi sudah terinstal.)*
> - **HP Android / Laptop (Google Chrome / Edge):** Saat muncul kotak konfirmasi instalasi, ketuk **Install / Tambahkan**. Jika kotak otomatis belum muncul, ketuk ikon **titik tiga (⋮)** di pojok kanan atas → pilih **Install aplikasi** atau **Tambahkan ke layar utama**.
> - **iPhone / iPad (Safari):** Saat menekan tombol **`Install Aplikasi JurnalGuru`**, layar akan menampilkan panduan otomatis 3 langkah:
>   1. Ketuk ikon **Bagikan** (kotak dengan panah ke atas) di bagian bawah/atas Safari.
>   2. Geser ke bawah, pilih **Tambah ke Layar Utama** (*Add to Home Screen*).
>   3. Ketuk **Tambah**. Ikon **`JG` JurnalGuru** kini muncul di layar utama perangkat Bapak/Ibu.

### 3. Cara Masuk (Login) dan Keluar (Logout)

1. Buka alamat **`[URL Aplikasi]`**. Bapak/Ibu akan melihat halaman **Masuk ke Akun Anda**.
2. Pada kotak **Email atau NIP**, ketik alamat email atau nomor NIP yang sudah didaftarkan oleh Admin Sekolah.
3. Pada kotak **Kata Sandi**, ketik kata sandi akun Bapak/Ibu.
4. *(Opsional)* Centang kotak **`Ingat sesi saya di perangkat ini`** jika menggunakan HP atau laptop pribadi agar tidak perlu mengetik ulang sandi setiap kali membuka aplikasi. *(Jangan dicentang jika meminjam komputer sekolah/umum.)*
5. Klik tombol hijau **`Masuk Sekarang`**.

> **⚠️ Info Keamanan Login:**
> Jika Bapak/Ibu salah mengetik kata sandi sebanyak **5 kali berturut-turut**, sistem akan memberi jeda keamanan otomatis selama **60 detik** sebelum bisa mencoba lagi. Jika lupa kata sandi, silakan hubungi `[Kontak Admin]` untuk dibantu reset.

**Cara Keluar (Logout) dengan Aman:**
- Klik ikon/tombol **Akun** di pojok kanan atas layar, lalu klik tombol merah **`Keluar (Logout)`**.

> **🖼️ [Tempat Screenshot Opsional — Halaman Login]**  
> *Saran gambar: Tangkapan layar halaman masuk dengan kotak Email/NIP, Kata Sandi, dan tombol Masuk Sekarang.*

### 4. Mengenal Bagian Layar Utama

Setelah berhasil masuk, Bapak/Ibu otomatis diarahkan ke halaman **Dashboard**. Kenali dua bagian utama layar:

1. **Menu Samping Kiri (Sidebar)** berwarna gelap:
   - Di **HP**: menu kiri tersembunyi agar layar lega. Ketuk ikon **garis tiga (`☰`)** di pojok kiri atas untuk membukanya, lalu ketuk tanda **`×`** atau area di luar menu untuk menutupnya.
   - Di **Laptop**: terdapat tombol panah kecil di tepi sidebar (dan tombol ikon di kiri atas) untuk **mengecilkan/membesarkan sidebar** agar tabel absensi dan nilai tampil lebih lebar.
   - Berisi 5 menu utama: **`Dashboard`**, **`Jadwal Utama`**, **`Buku Administrasi Kelas`**, **`Modul Ajar`**, dan **`Panduan Guru`** (membaca panduan ini langsung di dalam aplikasi), ditambah daftar **`Akses Cepat Kelas`** di bagian bawahnya.
2. **Bar Atas (Topbar)** berwarna putih:
   - **Pemilih Tahun Ajaran & Semester** (kotak hijau muda): memastikan Bapak/Ibu bekerja di semester `(Aktif)`, atau melihat data semester lama `(Arsip)`.
   - **Dropdown Pindah Kelas**: muncul otomatis saat Bapak/Ibu sedang membuka buku salah satu kelas (memudahkan loncat dari satu kelas ke kelas lain dalam 1 klik).
   - **Jam Realtime WIB**: penunjuk waktu sistem.
   - **Menu Akun** (pojok kanan atas): pintu menuju **`Profil & TTD Digital`**, **`Jadwal Utama`**, **`Portal Guru Web Sekolah (SSO)`** *(jika SSO aktif)*, dan **`Keluar (Logout)`**.

---

## Bab 1: Langkah Wajib Pertama — Profil Akun & Tanda Tangan Digital

> **💡 Lakukan 1 Kali Saja di Awal:** Begitu Bapak/Ibu menyimpan Tanda Tangan Digital di sini, seluruh cetakan Jurnal Harian, Absensi, dan Nilai akan otomatis terisi tanda tangan Bapak/Ibu tanpa perlu tanda tangan basah berulang-ulang.

### Langkah-Langkah Melengkapi Profil & TTD Digital

1. Klik **Menu Akun** (ikon orang / inisial nama) di pojok kanan atas layar.
2. Pilih **`Profil & TTD Digital`**.
3. Periksa kembali data diri Bapak/Ibu:
   - **Nama Lengkap & Gelar** *(muncul persis di semua dokumen PDF/Excel)*
   - **NIP / NUPTK**
   - **Email** *(terkunci — hanya dapat diubah oleh Administrator melalui menu Master Guru)*
   - **Nomor Telepon / WhatsApp**
   - **Mata Pelajaran / Jabatan Utama**
4. Geser ke bagian **Tanda Tangan / Paraf Digital**, lalu pilih salah satu dari **2 cara termudah**:
   - **Cara A — Goreskan Langsung di Layar:** Tanda tangan langsung memakai jari (di HP) atau mouse (di laptop) di dalam kotak putus-putus **`Goreskan Tanda Tangan di Kanvas`**. Jika kurang rapi, klik **`Bersihkan Kanvas`** lalu ulangi.
   - **Cara B — Unggah Foto/Gambar Tanda Tangan:** Klik **`Choose File / Pilih File`** di bawah tulisan **`Atau Unggah File PNG Transparan`** (mendukung format gambar PNG, JPG, JPEG, WebP). Sistem otomatis membersihkan latar belakang putih agar tampak rapi di atas garis nama.
   - *(Jika ingin menghapus tanda tangan lama, centang kotak **`Hapus TTD Tersimpan`**.)*
5. *(Sangat Disarankan saat pertama login)* Pada bagian **Ubah Kata Sandi (Opsional)**, ketik kata sandi baru minimal **8 karakter** pada kotak **`Kata Sandi Baru`** dan ulangi pada **`Konfirmasi Kata Sandi Baru`**. Kosongkan jika tidak ingin mengganti sandi.
6. Klik tombol hijau **`Simpan Perubahan Profil`**.

> **🖼️ [Tempat Screenshot Opsional — Halaman Profil & Tanda Tangan Digital]**  
> *Saran gambar: Tangkapan layar kotak kanvas tanda tangan digital dan tombol Simpan Perubahan Profil.*

---

## Bab 2: Melihat Dashboard & Jadwal Mengajar (`Dashboard` & `Jadwal Utama`)

### 1. Menu `Dashboard`

Menu ini adalah beranda harian Bapak/Ibu setiap kali membuka aplikasi:
- **Kartu Jadwal Hari Ini** di bagian atas: langsung menunjukkan kelas apa saja yang Bapak/Ibu ajar hari ini beserta tombol pintas masuk ke **Jurnal**, **Absensi**, dan **Nilai** kelas tersebut, diikuti 4 kartu statistik ringkas (`Total Kelas Diampu`, `Total Peserta Didik`, `Jurnal / Absen Terlewat`, dan `Rata-Rata Nilai Kelas`).
- **Panel Jurnal & Absensi Belum Diisi (Tanggal Terlewat)**: menampilkan tanggal KBM yang sudah lewat tanpa catatan Jurnal Harian atau Absensi *(mengecualikan hari ini, Minggu, hari non-KBM, dan hari libur sekolah; maks. 30 hari terakhir)* dengan chip tanggal yang langsung menuju bulan terkait.
- **Panel Rata-Rata Nilai Setiap Kelas**: menampilkan Nilai Akhir (NA), KKTP, serta jumlah Tuntas/Remedial tiap kelas (tampil **`Belum Dinilai`** bila seluruh nilai masih kosong). *(Untuk melihat pemetaan jadwal lengkap Senin–Sabtu, buka menu **`Jadwal Utama`**.)*
- **Cetak Jadwal Pribadi**: klik tombol **`Cetak Jadwal Mingguan`** di sebelah status **`Ada X Kelas Mengajar Hari Ini`** untuk mencetak jadwal mengajar pribadi dalam 1 tabel rapi lengkap dengan Kop Surat resmi sekolah.

> **ℹ️ Catatan:** Jika di bagian bawah muncul kotak kuning berisi kelas yang belum terpetakan harinya, artinya jadwal kelas tersebut belum disinkronkan dari Master Jadwal Admin atau buku kelas tidak terpakai (dapat dihapus melalui menu `Buku Administrasi Kelas`).

### 2. Menu `Jadwal Utama`

Buka menu **`Jadwal Utama`** di sidebar kiri untuk melihat jadwal tingkat sekolah. Halaman ini memiliki **3 tab** di bagian atas:

1. **Tab `Jadwal Mingguan Saya (Senin s.d. Sabtu)`**: menampilkan seluruh jam pelajaran pribadi Bapak/Ibu beserta kode guru dan informasi wali kelas (bila mengampu wali kelas).
2. **Tab `Matriks ... Rombel Sekolah`**: menampilkan matriks jadwal seluruh rombel di sekolah dengan tombol filter hari (**Senin** sampai **Sabtu**).
   - **Cara tahu siapa pemilik kode guru di tabel:** cukup **klik atau ketuk (tap) kode guru** di dalam sel jadwal — jendela informasi akan langsung menampilkan nama lengkap guru, mata pelajaran, wali kelas, dan hari piketnya!
3. **Tab `Guru Piket & Wali Kelas`**: menampilkan daftar **Jadwal Guru Piket Harian (Senin s.d. Sabtu)** serta **Daftar Wali Kelas** seluruh rombel yang selalu mutakhir sesuai data Admin.

> **🖼️ [Tempat Screenshot Opsional — Dashboard & Jadwal Utama]**  
> *Saran gambar: Tangkapan layar kartu Dashboard dan tampilan 3 tab pada Jadwal Utama.*

---

## Bab 3: Menyiapkan Buku Administrasi Kelas

### 1. Apa Itu Buku Administrasi Kelas?

Satu **Buku Administrasi Kelas** mewakili **1 Rombel × 1 Mata Pelajaran** yang Bapak/Ibu ajar pada semester aktif (misalnya *Kelas VII-A — Matematika*). Bapak/Ibu tidak perlu mengetik daftar nama murid satu per satu karena data murid dan wali kelas sudah tersinkron otomatis dari Master Data Admin Sekolah.

### 2. Cara Termudah Membuat Semua Buku Kelas (1 Klik!)

Jika Admin/Wakasek sudah menerbitkan Master Jadwal Sekolah, Bapak/Ibu cukup melakukan **1 klik**:

1. Buka menu **`Buku Administrasi Kelas`** di sidebar kiri.
2. Klik tombol oranye/kuning **`⚡ Buat Sekaligus dari Jadwal (X Kelas)`** *(atau **`⚡ Buat Sekaligus dari Master Jadwal (X Kelas)`** jika belum ada buku kelas sama sekali)*.
3. Selesai! Seluruh buku kelas sesuai jadwal mengajar Bapak/Ibu langsung terbentuk rapi dan siap diisi.

### 3. Cara Membuat Buku Kelas Secara Satuan

Jika Bapak/Ibu ingin membuat satu kelas saja (atau kelas tambahan di luar jadwal resmi):
1. Klik tombol hijau **`+ Buat Kelas Administrasi Baru`** *(atau **`+ Buat Kelas Baru Terpandu`** saat daftar masih kosong)*.
2. Secara bawaan, jendela **Buat Buku Kelas Administrasi Baru** berada pada **Mode Sesuai Jadwal** — cukup pilih kelas dari daftar alokasi jadwal Bapak/Ibu (rombel, mata pelajaran, dan informasi jadwal otomatis terisi dan terkunci sesuai jadwal resmi).
3. Jika perlu membuat buku kelas di luar jadwal resmi, klik tautan **`Mode Mandiri →`** lalu pilih Rombel dan Mata Pelajaran secara manual.
4. Klik tombol **`+ Buat Buku Kelas ...`** (atau **`Buat Kelas Sekarang`**).

### 4. Berpindah Kelas dengan Cepat

- Gunakan daftar **`Akses Cepat Kelas`** di sidebar kiri, **atau**
- Gunakan dropdown **`Pindah Kelas`** di bar atas ketika Bapak/Ibu sedang berada di dalam menu Jurnal, Absensi, atau Nilai (bahkan posisi menu tetap terjaga — misal dari Absensi VII-A langsung loncat ke Absensi VII-B!).

### 5. Menghapus Buku Kelas yang Salah atau Tidak Terpakai

> **🛡️ Tenang, Data Murid Tetap Aman:** Menghapus Buku Administrasi Kelas hanya menghapus catatan Jurnal, Absensi, dan Nilai di dalam buku kelas tersebut. **Data Master Rombel & Murid di Portal Admin TIDAK akan terhapus.**

- **Menghapus 1 Buku Kelas:**
  1. Pada kartu kelas di halaman `Buku Administrasi Kelas`, klik tombol **`Hapus Buku`**.
  2. Ketik kata **`Hapus`** pada kotak konfirmasi.
  3. Klik **`Hapus Buku Permanen`**.
- **Menghapus Beberapa Buku Sekaligus (Hapus Massal):**
  1. Centang kotak kecil di pojok kartu kelas yang ingin dihapus (atau centang **`Pilih Semua`** di bilah atas).
  2. Klik tombol merah **`Hapus (X) Buku Kelas Terpilih`**.
  3. Ketik kata **`HAPUS`** pada kotak konfirmasi, lalu klik **`Hapus (X) Buku Kelas Sekarang`**.

> **🖼️ [Tempat Screenshot Opsional — Halaman Buku Administrasi Kelas]**  
> *Saran gambar: Grid kartu kelas dengan tombol ⚡ Buat Sekaligus dari Jadwal, 3 menu kelas, sakelar Sharing Nilai Murid, dan Hapus Buku.*

---

## Bab 4: Mengisi Absensi Peserta Didik (`Menu 2: Absensi`)

> **💡 Rahasia Kerja Paling Ringan:** Setiap selesai mengajar, **isi `2. Absensi` terlebih dahulu sebelum `1. Jurnal Harian`**. Kenapa? Karena data kehadiran di Absensi akan otomatis mengisi jumlah murid Hadir & Tidak Hadir pada Jurnal Harian dan otomatis menghitung Nilai Kehadiran di Buku Nilai!

### 1. Membuka Absensi & Mengenal 5 Kode Singkat

1. Buka kelas dari **`Dashboard`** atau **`Buku Administrasi Kelas`**, lalu pilih tab **`2. Absensi`**.
2. Pilih bulan yang diinginkan pada dropdown pemilih bulan di atas tabel.
3. Gunakan **5 kode huruf/tanda** yang sangat sederhana:

| Kode | Arti | Pengaruh ke Kehadiran |
| :---: | :--- | :--- |
| **`.`** *(titik)* | **Hadir** | Dihitung **Hadir** |
| **`d`** | **Dispen** *(tugas sekolah/lomba)* | Tetap dihitung **Hadir** (muncul keterangan jumlah dispen) |
| **`s`** | **Sakit** | Dihitung tidak hadir (**S**), masuk kuota toleransi S+I di Nilai |
| **`i`** | **Izin** | Dihitung tidak hadir (**I**), masuk kuota toleransi S+I di Nilai |
| **`a`** | **Alfa** *(tanpa keterangan)* | Dihitung tidak hadir (**A**), langsung mengurangi Nilai Kehadiran |

- Kolom berlabel **`Min`** (Hari Minggu) atau tanggal yang ditandai di **📌 Agenda Sekolah Bulan Ini** otomatis berwarna merah muda (libur KBM) dan **tidak dihitung alfa** bila dikosongkan.
- Gunakan tombol toggle **`🗓️ Tanggal KBM Saja`** / **`🗓️ Semua Tanggal`** di toolbar atas untuk menyaring tabel agar hanya menampilkan hari jadwal mengajar Bapak/Ibu (lebih ringkas!) atau seluruh tanggal 1–31.

### 2. Cara Tercepat Mengisi 1 Tanggal Sekaligus (Trik 2 Detik!)

Daripada mengetik titik (`.`) untuk 32 murid satu per satu:
1. **Klik angka tanggal** di baris kepala tabel (misalnya tanggal `12`).
2. Muncul menu kecil — klik **`Set Semua Hadir (.)`**. Seluruh murid pada tanggal itu langsung terisi Hadir (`.`)!
3. Selanjutnya Bapak/Ibu cukup ubah **2 atau 3 murid saja** yang kebetulan Sakit (`s`), Izin (`i`), Dispen (`d`), atau Alfa (`a`).
4. *(Jika salah pilih tanggal, klik lagi angka tanggal tersebut lalu pilih **`Kosongkan Tanggal Ini`**.)*

### 3. Tips Khusus Pengguna HP (`Mode HP` & `Zoom`)

- **📱 Tombol Melayang `Mode HP` (Tap Cepat Tanpa Keyboard):**
  1. Ketuk tombol melayang **`Mode HP`** di pojok layar HP Bapak/Ibu.
  2. Pilih kode yang ingin ditempel (misal `.`, `d`, `s`, `i`, `a`, atau hapus).
  3. Cukup **ketuk kotak siswa** di tabel — kode langsung terisi tanpa memunculkan keyboard HP yang menutupi layar!
  4. Jika posisi tombol **`Mode HP`** menghalangi nama murid, **tekan-tahan lalu geser** tombol tersebut ke sudut layar mana pun yang nyaman.
- **🔍 Kontrol Zoom Tabel (`−` | `100%` | `+`):**
  - Di pojok kanan atas kartu tabel terdapat tombol **`−`** (perkecil hingga `70%`), **`100%`** (ketuk untuk kembalikan ke ukuran normal), dan **`+`** (perbesar hingga `150%`). Pilihan zoom otomatis diingat oleh HP/laptop Bapak/Ibu!

### 4. Wajib Simpan Perubahan!

- Jika ada kotak yang diubah, muncul penanda kuning **`Belum disimpan (X perubahan)`** dan kotak peringatan di bawah tabel.
- Klik tombol hijau **`Simpan Absensi (Ctrl+S)`** di atas tabel **atau** tombol hijau panjang **`Simpan Perubahan Absensi Bulan ...`** di bawah tabel (di laptop cukup tekan **`Ctrl + S`**).
- Jika ingin membatalkan ubahan sebelum disimpan, klik **`Urungkan Perubahan`**.
- **Pengaman Lupa Simpan:** Jika Bapak/Ibu tidak sengaja mengklik menu lain saat data belum disimpan, sistem akan memunculkan kotak pengingat agar pekerjaan tidak hilang!

### 5. Melihat Rekapitulasi 1 Semester

Klik sub-tab **`Rekapitulasi 1 Semester`** di kiri atas untuk melihat total Hadir (`.`), Dispen (`d`), Sakit (`s`), Izin (`i`), Alfa (`a`), dan persentase **`% Hadir`** seluruh murid sepanjang semester berjalan.

> **🖼️ [Tempat Screenshot Opsional — Menu 2: Absensi]**  
> *Saran gambar: Tangkapan layar matriks bulanan dengan menu klik tanggal "Set Semua Hadir (.)", tombol Zoom, dan tombol melayang Mode HP.*

---

## Bab 5: Mengisi Jurnal Harian KBM (`Menu 1: Jurnal Harian`)

### 1. Aturan Penting: 1 Hari Maksimal 1 Jurnal per Kelas

Untuk menjaga kerapian dokumen supervisi, setiap kelas hanya boleh memiliki **1 entri Jurnal Harian per tanggal**. Jika Bapak/Ibu memilih tanggal yang sudah pernah diisi jurnal, sistem otomatis menampilkan peringatan beserta tombol **`Buka & Edit Jurnal Ini`** agar tidak terjadi jurnal ganda.

### 2. Langkah Menambah Jurnal Harian Baru

1. Buka tab **`1. Jurnal Harian`** pada buku kelas yang dituju.
2. Klik tombol **`+ Tambah Jurnal Harian`**.
3. Pilih **Tanggal** pertemuan. Secara otomatis sistem akan:
   - Mengisi saran **`Jam Pelajaran Ke *`** sesuai Master Jadwal sekolah (tetap bisa disesuaikan bila jam tambahan/pengganti).
   - Menarik jumlah **Murid Hadir** dan **Tidak Hadir** langsung dari menu `2. Absensi` pada tanggal tersebut.
4. Isi kolom **Materi / Kegiatan Pembelajaran** dan **Catatan Kelas / Kejadian Khusus** (opsional, misalnya tindak lanjut tugas atau catatan siswa dispen).
5. Pada kotak **Paraf Jurnal Harian**, pilih salah satu dari **3 pilihan**:
   - **`Gunakan TTD Profil Saya`** *(paling praktis — memakai TTD yang sudah Bapak/Ibu buat di Bab 1)*.
   - **`Goreskan Paraf Baru`** *(gores paraf baru langsung di kanvas khusus entri ini)*.
   - **`Kosongkan (Paraf Basah)`** *(jika ingin menandatangani manual di kertas setelah dicetak)*.
6. Klik tombol hijau **`Simpan Jurnal`**.

### 3. Melihat Murid Tidak Hadir, Sync Absen, Edit, dan Hapus

- **Tombol `Lihat`** (di bawah angka murid Tidak Hadir): klik untuk melihat daftar nama murid yang Sakit, Izin, atau Alfa pada tanggal pertemuan tersebut.
- **Tombol `Sync Absen`**: klik tombol ini apabila Bapak/Ibu baru mengubah/melengkapi data di menu `2. Absensi` *setelah* jurnal hari itu telanjur dibuat, agar angka kehadiran di jurnal langsung selaras kembali.
- **Tombol `Edit`**: untuk memperbaiki materi, catatan, jam pelajaran (tersedia pintasan **`Terapkan Jam Master`** bila jam berbeda dari jadwal master), maupun paraf (tersedia opsi **`Pertahankan Paraf Saat Ini`**).
- **Tombol `Hapus`**: untuk menghapus baris jurnal yang keliru (muncul konfirmasi keamanan sebelum terhapus).

> **🖼️ [Tempat Screenshot Opsional — Menu 1: Jurnal Harian]**  
> *Saran gambar: Tangkapan layar tabel Jurnal Harian dengan tombol + Tambah Jurnal Harian, tombol Lihat, dan Sync Absen.*

---

## Bab 6: Mengelola Nilai Peserta Didik (`Menu 3: Nilai`)

### 1. Mengenal Komponen pada Tabel Buku Nilai

Buka tab **`3. Nilai`**. Bapak/Ibu akan melihat standar **`Standar KKM / KKTP Admin`** (ditetapkan terpusat oleh Admin) dan kolom-kolom berikut:
- **PH (Nilai Harian / Keaktifan / Karakter)**: bisa ditambah dinamis sesuai jumlah pertemuan penilaian.
- **Nilai Kehadiran**: bisa **Otomatis dari Absensi** (lengkap dengan batas toleransi Sakit+Izin) atau **Input Angka Manual**.
- **NT (Nilai Tugas)**: bisa ditambah dinamis sesuai jumlah tugas yang diberikan.
- **Nilai STS** (Sumatif Tengah Semester) & **Nilai SAS** (Sumatif Akhir Semester).
- **NA (Nilai Akhir)** & **Status KKTP**: otomatis menampilkan **`Tuntas`** (hijau) jika `NA ≥ KKTP`, atau **`Perlu Remedial`** (merah) jika `NA < KKTP`.

### 2. Mengatur Kontrak Belajar / Rumus Nilai Akhir (NA)

1. Klik tombol gelap **`Atur Persentase Rumus NA`** di bar atas tabel *(atau klik badge Kehadiran di samping standar KKTP)*.
2. Atur persentase masing-masing komponen: **Rata-rata PH (%)**, **Nilai Kehadiran (%)**, **Rata-rata Tugas / NT (%)**, **Nilai STS (%)**, dan **Nilai SAS (%)**. Pastikan penunjuk total berwarna hijau **`100% (Wajib 100%)`**.
3. Pilih **`Pembulatan NA`**: `2 Desimal (82.45)`, `1 Desimal (82.5)`, atau `Bulat (82)`.
4. Pada bagian **Sumber & Toleransi Nilai Kehadiran**, pilih:
   - **`Otomatis dari Absensi`**: atur **Batas Toleransi Sakit + Izin (kali / semester)** (misalnya `3` kali). Selama total `S + I ≤ 3` dan `Alfa = 0`, Nilai Kehadiran murid tetap **100**; kelebihan S/I atau adanya Alfa baru mengurangi nilai secara proporsional. Hadir (`.`) dan Dispen (`d`) selalu dihitung 100%.
   - **`Input Angka Manual`**: jika Bapak/Ibu ingin mengetik bebas angka Nilai Kehadiran (0–100).
5. *(Opsional)* Isi **Catatan Perjanjian / Kontrak Belajar** agar tercatat rapi.
6. **Hemat Waktu!** Jika Bapak/Ibu mengajar beberapa kelas sekaligus, centang kelas-kelas lain pada kotak **`Salin Rumus Persentase Ini ke Kelas Lainnya (Opsional)`** agar rumus yang sama langsung diterapkan sekaligus ke seluruh kelas pilihan.
7. Klik **`Simpan Rumus & Hitung Ulang NA`**.

### 3. Mengelola Kolom PH & NT (Tambah, Ubah, Hapus, & Tanggal PH)

- **Menambah Kolom Baru:** Klik **`+ Tambah Kolom PH`** atau **`+ Tambah Kolom NT`** di atas tabel.
- **Mengubah Judul / Materi / Menghapus Kolom:** Klik langsung pada judul kolom (misalnya `PH 1 ✎` atau `NT 1 ✎`) untuk memberi nama materi/topik (contoh: *Bilangan Bulat*, *Desimal ke Biner*) atau menghapus kolom.
- **Menautkan Tanggal & Konfirmasi Murid Tidak Hadir pada Kolom PH:**
  - Setiap kolom **PH** dapat ditautkan ke tanggal Jurnal Harian & Absensi.
  - **Aturan 1 Tanggal = 1 Kolom PH Bernilai:** Jika sebuah tanggal sudah memiliki nilai pada suatu kolom PH, tanggal tersebut tidak dapat dipakai untuk menambahkan nilai PH lagi pada kolom PH lain di hari yang sama (pengisian nilai susulan tetap dilakukan di kolom PH pemilik tanggal tersebut).
  - Klik tombol kecil di bawah judul kolom PH untuk membuka modal **`Konfirmasi Nilai Siswa Tidak Hadir & Dispen`** guna memeriksa dan mengatur nilai khusus murid yang berstatus **Sakit (S), Izin (I), Alfa (A), atau Dispen (D)** pada hari penilaian tersebut.

### 4. Empat Cara Cepat Mengisi Nilai

1. **Ketik Langsung (HP & Laptop):**
   - Ketik angka `0–100` di kotak nilai. Tekan **`Enter`** atau **`↓`** di laptop untuk turun otomatis ke murid berikutnya.
   - **📱 Khusus Pengguna HP / iPhone:** Kotak nilai sudah dirancang agar layar **tidak mendadak zoom sendiri** saat diketuk, dan tersedia kontrol **Zoom (`−` | `100%` | `+`)** di pojok kanan atas tabel.
2. **Isi Seragam Cepat (`Set Nilai Sama dengan Absen 1?`):**
   - Pada urutan absen normal (`default`), saat Bapak/Ibu mengisi nilai pada murid absen nomor 1 di kolom yang masih kosong, sistem dapat menawarkan bantuan cepat untuk menyamakan nilai tersebut ke seluruh kelas — cocok bila Bapak/Ibu ingin memberi nilai dasar seragam lalu hanya mengubah beberapa murid yang berbeda.
3. **Tempel Langsung dari Excel (`Paste Excel` / `Ctrl + V`):**
   - Salin (Copy) 1 kolom daftar nilai dari file Excel Bapak/Ibu, lalu klik sel murid absen 1 dan tekan **`Ctrl + V`**, **atau** klik tombol **`Paste Excel`** di atas tabel untuk menempel puluhan nilai sekaligus dalam hitungan detik!
4. **Impor File Excel (`Import Excel`):**
   - Klik **`Import Excel`**, unduh template Excel kelas yang sudah sesuai nama murid dan kolom aktif, isi nilainya di Excel, lalu unggah kembali.

### 5. Mengurutkan Nilai (Sorting) & Membaca Statistik MAX, MIN, AVERAGE

- **Mengurutkan Tabel:** Gunakan dropdown **`Urutkan:`** di kanan atas tabel atau klik ikon panah pada judul kolom mana pun (`No`, `Nama Lengkap`, `L/P`, tiap kolom `PH`/`NT`, `Nilai Kehadiran`, `STS`, `SAS`, `NA`, maupun `Status KKTP`). Klik **`↓ Turun` / `↑ Naik`** untuk membalik urutan, atau **`Reset`** untuk kembali ke urutan nomor absen.
- **3 Baris Ringkasan Otomatis di Bawah Tabel:** Geser ke bagian paling bawah daftar murid untuk langsung melihat per kolom:
  1. **`Nilai Tertinggi (MAX)`** *(hijau, lengkap dengan jumlah murid Tuntas)*
  2. **`Nilai Terendah (MIN)`** *(merah muda, lengkap dengan jumlah murid Remedial)*
  3. **`Rata-rata (AVERAGE)`** *(abu-abu/biru, rata-rata per kolom secara real-time)*

### 6. Menyimpan Nilai & Mengatur Privasi Akses Admin

- **Simpan Nilai:** Klik tombol hijau **`Simpan Nilai`** (atau tekan **`Ctrl + S`** di laptop). Pastikan indikator kuning *"Belum disimpan"* hilang dan berubah menjadi pesan hijau tersimpan.
- **Kontrol Privasi Nilai (`Hak Akses Supervisi Nilai untuk Admin / Wakasek`):**
  - Secara bawaan, rincian nilai kelas Bapak/Ibu berstatus **`🔒 Terkunci (Privat Guru)`** agar Bapak/Ibu bebas mengolah nilai sebelum difinalisasi.
  - Jika sudah siap dipantau atau dicetak untuk supervisi akademik, klik **`🔓 Beri Izin Akses ke Admin / Wakasek`**. Admin tetap hanya berada dalam mode **Hanya Lihat (*Read-Only*)** dan tidak bisa mengubah angka nilai Bapak/Ibu. Bapak/Ibu dapat menguncinya kembali kapan saja.

> **🖼️ [Tempat Screenshot Opsional — Menu 3: Nilai]**  
> *Saran gambar: Tangkapan layar Buku Nilai Dinamis dengan dropdown Urutkan, kontrol Zoom, serta 3 baris MAX/MIN/AVERAGE di bawah tabel.*

---

## Bab 7: Membagikan Nilai Secara Mandiri & Aman ke Murid (`Sharing Nilai Murid`)

Fitur ini memungkinkan setiap murid memeriksa nilai mereka **masing-masing secara mandiri** lewat HP mereka tanpa melihat nilai teman sekelasnya!

### 1. Langkah Mengaktifkan & Membagikan Link Nilai Murid

Bapak/Ibu dapat mengatur fitur ini dari **2 tempat** yang sama mudahnya:
- Langsung pada kotak **`Sharing Nilai Murid`** di kartu kelas pada menu `Buku Administrasi Kelas`, **atau**
- Pada panel **`Sharing Nilai Mandiri untuk Murid (Link Slug Unik)`** di bagian atas `Menu 3: Nilai`.

Langkahnya:
1. Periksa apakah ada catatan kuning **`⚠ Catatan: Ada X peserta didik aktif ... belum memiliki data NIS / NISN`**. Jika ada, sampaikan ke `[Kontak Admin]` agar NIS/NISN murid dilengkapi di Master Rombel supaya semua murid bisa login mengecek nilai.
2. Geser/klik sakelar **Sharing Nilai Murid** ke posisi **`ON`**.
3. Muncul jendela **`Konfirmasi Sharing Nilai Murid (ON)`** dengan **2 pilihan mode**:
   - **`Aktifkan dengan Anti-Screenshot`** *(disarankan untuk privasi tinggi)*: layar nilai murid buram secara bawaan; murid harus menekan **`Tekan & Tahan untuk Lihat Nilai`** atau **`Intip 8 Detik`**, dilengkapi watermark identitas, dan layar otomatis terkunci jika murid berpindah aplikasi/tab.
   - **`Aktifkan Tanpa Anti-Screenshot (Mode Normal)`** (*Boleh Screenshot*): setelah memasukkan NIS/NISN, rincian nilai langsung terlihat jelas dan boleh di-screenshot (misalnya untuk ditunjukkan ke orang tua).
4. Klik tombol **`Salin Link`** lalu tempelkan (Paste) ke grup WhatsApp kelas beserta pesan singkat: *"Silakan buka link berikut dan masukkan NIS atau NISN masing-masing untuk melihat perkembangan nilai kalian."*

### 2. Arti Keterangan Nilai `0` pada Layar Murid

Agar murid dan orang tua langsung paham mengapa rata-rata nilai turun bila ada tugas/PH yang kosong, tampilan portal murid menampilkan label yang jelas:

| Kondisi Nilai di Buku Nilai Guru | Tampilan di Layar HP Murid |
| :--- | :--- |
| Nilai lebih dari `0` (misal `85`, `95`) | Tampil angka nilai biasa (contoh: **`95`**) |
| **Nilai Tugas (NT)** bernilai `0` atau dibiarkan kosong saat murid lain di kelas sudah dinilai | Badge merah: **`0 • Tidak Menyerahkan Tugas`** |
| **Penilaian Harian (PH)** bernilai `0` atau dibiarkan kosong saat murid lain di kelas sudah dinilai | Badge merah: **`0 • Tidak Mengikuti Pelajaran (Alpa)`** |
| Kolom **NT** atau **PH** baru yang **belum ada satu pun murid di kelas yang dinilai** | Badge kuning: **`Belum Dinilai`** |

### 3. Mengganti Mode, Mematikan Akses, atau Mengganti Link Baru

- **Ganti Mode (Anti-Screenshot ↔ Mode Normal):** matikan sakelar ke **`OFF`**, lalu nyalakan kembali ke **`ON`** dan pilih mode yang diinginkan.
- **Tutup Akses Sementara:** matikan sakelar ke **`OFF`** (saat dibuka murid, muncul pemberitahuan bahwa akses lihat nilai ditutup sementara).
- **Buat Ulang Link Baru (Regenerasi Link):** klik tombol regenerasi/buat ulang link di panel `Menu 3: Nilai` jika ingin membuat alamat link baru dan memutus tautan lama.

> **🖼️ [Tempat Screenshot Opsional — Sharing Nilai Murid & Tampilan HP Murid]**  
> *Saran gambar: Modal pilihan Anti-Screenshot vs Mode Normal, serta contoh kartu Nilai Tugas murid dengan badge merah "0 • Tidak Menyerahkan Tugas".*

---

## Bab 8: Mengunggah & Mengelola Modul Ajar (`Modul Ajar`)

### 1. Cara Mengunggah Modul Ajar Baru

1. Buka menu **`Modul Ajar`** di sidebar kiri.
2. Klik tombol **`Unggah Modul Ajar`** *(atau **`Unggah Modul Baru`** / **`Unggah Modul Ajar Sekarang`**)*.
3. Lengkapi informasi modul (Mata Pelajaran, Tingkat/Kelas yang Bapak/Ibu ampu, Judul Modul, dan informasi pelengkap), lalu pilih file dokumen berformat **PDF**.
4. Simpan unggahan. Modul baru akan tersimpan dengan status **`Draf Mandiri`**.

### 2. Alur Pengajuan & 4 Status Modul Ajar

```mermaid
flowchart LR
    D["Draf Mandiri"] -->|"Klik Ajukan Telaah"| S["Menunggu Telaah<br/>(Antrean Wakasek)"]
    S -->|"Disahkan Admin/Wakasek"| A["Disetujui / Sah"]
    S -->|"Ada Catatan Perbaikan"| R["Perlu Revisi"]
    R -->|"Edit / Ganti PDF lalu<br/>Ajukan Telaah Ulang"| S
```

1. **`Draf Mandiri`**: modul baru tersimpan di akun Bapak/Ibu dan belum masuk ke meja telaah Wakasek. Masih bebas diubah (`Edit`) atau dihapus.
2. Klik tombol hijau **`Ajukan Telaah`** pada kartu modul (lalu konfirmasi **OK**) untuk mengirimkannya ke Admin/Wakasek. Status berubah menjadi **`Menunggu Telaah`**.
3. Jika sudah diperiksa Admin/Wakasek, status berubah menjadi salah satu dari dua hasil:
   - **`Disetujui / Sah`** (hijau): modul resmi disahkan beserta nama pemeriksa dan waktu pengesahan.
   - **`Perlu Revisi`** (merah): baca kotak **`⚠️ Catatan Revisi Wakasek:`** pada kartu modul → klik **`Edit`** untuk memperbaiki keterangan atau mengganti file PDF → klik **`Ajukan Telaah`** kembali.
4. Kapan pun diperlukan, Bapak/Ibu dapat membuka pratinjau dokumen PDF atau menekan tombol **`Unduh`** untuk menyimpan salinan berkasnya.

> **🖼️ [Tempat Screenshot Opsional — Halaman Modul Ajar Guru]**  
> *Saran gambar: Tangkapan layar kartu Modul Ajar dengan 4 kotak status statistik dan tombol Ajukan Telaah.*

---

## Bab 9: Mencetak & Mengunduh Laporan Resmi (PDF & Excel)

Seluruh dokumen resmi sudah otomatis dilengkapi **Kop Surat SMP Negeri 2 Lemahabang**, identitas kelas/mapel, tanda tangan **Kepala Sekolah**, **Wali Kelas**, serta **Tanda Tangan Digital Bapak/Ibu**.

### 1. Cetak per Menu (Satuan)

- Di `1. Jurnal Harian` atau `2. Absensi`: klik tombol merah **`Cetak PDF & Download Excel`**.
- Di `3. Nilai`: klik tombol merah **`Cetak PDF & Excel`**.

### 2. Cetak Bundel Lengkap 1 Kelas (Paling Praktis di Akhir Bulan/Semester!)

- Di pojok kanan atas setiap buku kelas (di atas tab 1–2–3), klik tombol hitam **`Cetak Bundel Lengkap`**.
- Fitur ini menggabungkan **Jurnal Harian + Absensi + Buku Nilai** kelas tersebut sekaligus ke dalam **1 berkas PDF atau 1 file Excel multi-sheet**.
- Jika masih ada perubahan Absensi/Nilai yang lupa disimpan, sistem otomatis menawarkan **Simpan sekarang** sebelum mencetak!

### 3. Mengatur Pilihan pada Jendela Cetak

Pada jendela pop-up cetak, Bapak/Ibu dapat mengatur:
- **Bulan Absensi** *(muncul pada cetak Absensi & Bundel)*
- **Tanggal Cetak (Titimangsa)** *(tanggal di atas kolom tanda tangan)*
- **Orientasi Kertas**: **`Landscape (Mendatar)`** *(disarankan untuk tabel lebar)* atau **`Portrait (Tegak)`**
- Centang **`Hanya Cetak Tanggal Mengajar Efektif (Rekomendasi - Lebih Rapi & Hemat Kertas)`** *(khusus Absensi agar hanya tanggal jadwal mengajar yang tercetak)*

Lalu pilih salah satu dari **3 tombol hasil**:
1. **`Buka / Cetak PDF`** — membuka pratinjau PDF di tab baru siap langsung cetak ke printer.
2. **`Unduh PDF`** — langsung mengunduh file `.pdf` ke HP atau laptop.
3. **`Download Excel (.xlsx)`** — mengunduh berkas Excel resmi bila perlu arsip spreadsheet.

> **🖼️ [Tempat Screenshot Opsional — Modal Cetak PDF & Download Excel]**  
> *Saran gambar: Jendela pengaturan cetak dengan 3 tombol Buka/Cetak PDF, Unduh PDF, dan Download Excel.*

---

## Bab 10: Akses Terpadu ke Portal Guru Website Sekolah (SSO)

> *Catatan: Menu ini otomatis muncul khusus untuk akun **Guru** apabila fitur Single Sign-On (SSO) diaktifkan oleh sekolah.*

Bapak/Ibu Guru cukup menggunakan **1 akun yang sama** (akun JurnalGuru ini) untuk masuk ke **Portal Guru di Website Utama SMP Negeri 2 Lemahabang** (untuk mengelola materi ajar/modul PDF dan CBT di website sekolah) tanpa harus menghafal kata sandi terpisah. Tersedia **2 cara masuk yang saling terhubung**:

- **Cara A — Masuk 1 Klik dari Dalam JurnalGuru:**
  1. Klik **Menu Akun** di pojok kanan atas layar.
  2. Klik tautan biru **`Portal Guru Web Sekolah (SSO)`**.
  3. Bapak/Ibu langsung diarahkan dan otomatis masuk ke Portal Guru Website Utama Sekolah tanpa perlu mengetik email/sandi lagi.
- **Cara B — Masuk Langsung dari Website Utama Sekolah:**
  1. Buka Website Utama Sekolah → klik **`Portal Guru`** → pilih **`Login Portal Web Utama`**.
  2. Ketik **Email atau NIP** beserta **kata sandi akun JurnalGuru** langsung pada halaman login Website Utama (`/guru/login`) → klik **`Masuk`**.
  3. Setelah berada di Portal Guru Website Utama, Bapak/Ibu juga dapat berpindah ke JurnalGuru tanpa login ulang melalui menu sidebar **`Web Administrasi Guru`**.
- **Keluar Terpadu (*Single Logout*):** Saat selesai menggunakan kedua aplikasi, cukup klik **`Keluar (Logout)`** — sistem otomatis mengamankan keluar secara terpadu. Jika ingin mengganti kata sandi, cukup ubah satu kali di menu **`Profil & TTD Digital`** JurnalGuru.

---

## Lampiran A: Lembar Contekan Cepat (*Cheat Sheet* 1 Halaman)

> **📋 Siap dibagikan ke Grup WhatsApp Guru / ditempel di meja kerja!**

### A. Persiapan Awal Semester (Cukup 1 Kali!)
1. **Login** di `[URL Aplikasi]` memakai **Email atau NIP**.
2. Klik **Menu Akun** (pojok kanan atas) → **`Profil & TTD Digital`** → gores/unggah tanda tangan → ganti sandi pribadi (min. 8 huruf) → **`Simpan Perubahan Profil`**.
3. Buka **`Buku Administrasi Kelas`** → klik **`⚡ Buat Sekaligus dari Jadwal`** → seluruh buku kelas langsung jadi!
4. Buka **`3. Nilai`** → klik **`Atur Persentase Rumus NA`** → atur bobot (total 100%) & toleransi S+I → centang **`Salin Rumus ke Kelas Lainnya`** → **`Simpan Rumus & Hitung Ulang NA`**.

### B. Rutinitas Setiap Kali Mengajar (Hanya ±2 Menit!)
1. Buka **`Dashboard`** → pilih kelas yang sedang diajar → klik **`Absensi`**.
2. Klik **angka tanggal** di atas tabel → pilih **`Set Semua Hadir (.)`** → ubah yang tidak hadir saja (`d` Dispen, `s` Sakit, `i` Izin, `a` Alfa). *(Di HP: pakai tombol melayang **`Mode HP`**!)*
3. Klik **`Simpan Absensi (Ctrl+S)`**.
4. Pindah ke tab **`1. Jurnal Harian`** → klik **`+ Tambah Jurnal Harian`** → pilih tanggal *(jumlah hadir & jam otomatis terisi!)* → isi Materi → **`Simpan Jurnal`**.

### C. Saat Penilaian, Bagi Nilai Murid, & Akhir Semester
- **Input Nilai:** Buka **`3. Nilai`** → tambah **`+ Tambah Kolom PH`** / **`+ Tambah Kolom NT`** → isi langsung / **`Paste Excel`** / **`Import Excel`** → klik **`Simpan Nilai`**.
- **Bagikan ke Murid:** Nyalakan sakelar **`Sharing Nilai Murid (ON)`** → pilih **Anti-Screenshot** atau **Mode Normal** → **`Salin Link`** → kirim ke grup kelas.
- **Kumpul Modul Ajar:** Menu **`Modul Ajar`** → **`Unggah Modul Ajar`** (PDF) → klik **`Ajukan Telaah`**.
- **Cetak Laporan:** Klik **`Cetak Bundel Lengkap`** di kanan atas kelas → pilih **`Unduh PDF`** atau **`Download Excel (.xlsx)`**.

**Butuh Bantuan?** Hubungi: **`[Kontak Admin]`**

---

## Lampiran B: Tanya Jawab Masalah Umum (FAQ)

| Pertanyaan / Kendala | Solusi Cepat |
| :--- | :--- |
| **Saya lupa kata sandi login, bagaimana cara masuk?** | Hubungi **`[Kontak Admin]`**. Admin dapat mengatur ulang kata sandi akun Bapak/Ibu melalui menu *Master Guru*, lalu Bapak/Ibu bisa menggantinya kembali di `Profil & TTD Digital`. |
| **Muncul pesan terlalu banyak percobaan login gagal.** | Tunggu **60 detik** lalu pastikan penulisan Email/NIP serta huruf besar-kecil kata sandi sudah benar. |
| **Tulisan tabel Absensi / Nilai terlalu kecil atau terlalu besar di HP.** | Gunakan tombol Zoom **`−` \| `100%` \| `+`** di pojok kanan atas tabel, atau aktifkan **`Mode HP`** pada halaman Absensi agar mengisi cukup dengan sentuhan tanpa keyboard. |
| **Data absensi/nilai yang baru saya isi hilang saat pindah halaman.** | Pastikan Bapak/Ibu selalu menekan tombol hijau **`Simpan Absensi`** / **`Simpan Nilai`** (atau `Ctrl + S`) sampai tanda kuning *"Belum disimpan"* hilang. |
| **Saya tidak bisa menambah Jurnal Harian pada tanggal tertentu.** | Sistem menerapkan aturan **1 hari maksimal 1 jurnal** per kelas. Jika tanggal itu sudah ada jurnalnya, klik tombol **`Buka & Edit Jurnal Ini`** yang muncul pada peringatan untuk memperbarui jurnal tersebut. |
| **Jumlah murid tidak hadir di Jurnal belum berubah padahal Absensi baru saya perbaiki.** | Di tabel Jurnal Harian, klik tombol **`Sync Absen`** pada baris tanggal tersebut agar jumlah hadir langsung tersinkronisasi ulang. |
| **Tanggal PH ditolak saat ingin menambahkan nilai PH baru.** | Satu tanggal Penilaian Harian hanya boleh bernilai pada **1 kolom PH**. Jika ada murid susulan pada tanggal tersebut, isikan nilainya pada kolom PH yang sudah menggunakan tanggal itu. |
| **Murid mengeluh tidak bisa membuka link Sharing Nilai Murid.** | Pastikan (1) sakelar **Sharing Nilai Murid** sedang **`ON`**, (2) murid mengetik NIS atau NISN yang benar, dan (3) data NIS/NISN murid sudah terisi di Master Rombel (hubungi `[Kontak Admin]` jika masih kosong). |
| **Di layar murid tertulis `0 • Tidak Menyerahkan Tugas` padahal saya hanya mengosongkan selnya.** | Memang demikian: pada kolom tugas yang sudah mulai dinilai untuk murid lain, sel kosong dihitung `0` dalam rata-rata, sehingga sistem menjelaskan alasannya secara transparan kepada murid. Jika tugas tersebut memang belum dinilai untuk seluruh kelas, pastikan seluruh sel di kolom itu kosong agar tampil **`Belum Dinilai`**. |
| **Ada nama murid baru/pindahan atau salah eja nama murid.** | Daftar murid dikelola terpusat oleh Admin Sekolah agar seragam bagi semua guru mapel. Cukup laporkan ke **`[Kontak Admin]`** untuk diperbarui di *Master Rombel & Murid*. |

---

## Lampiran C: Kamus Istilah Sederhana (Glosarium)

- **Rombel (Rombongan Belajar):** Kelas resmi sekolah (misalnya `VII-A`, `VIII-B`, `IX-C`) yang daftar muridnya dikelola terpusat oleh Admin.
- **Buku Administrasi Kelas:** Buku kerja digital milik 1 guru untuk 1 kelas dan 1 mata pelajaran (berisi 3 tab: Jurnal, Absensi, dan Nilai).
- **KKM / KKTP:** Kriteria Ketuntasan Minimal / Kriteria Ketercapaian Tujuan Pembelajaran (batas nilai minimal agar siswa berstatus **Tuntas**).
- **PH / NT / STS / SAS / NA:** Penilaian Harian (`PH`), Nilai Tugas (`NT`), Sumatif Tengah Semester (`STS`), Sumatif Akhir Semester (`SAS`), dan Nilai Akhir (`NA`).
- **Dispen (`d`):** Dispensasi (murid izin kegiatan resmi sekolah/lomba) — tetap dihitung **Hadir** dalam persentase kehadiran.
- **Toleransi S + I:** Batas jumlah ketidakhadiran Sakit + Izin dalam 1 semester yang masih ditoleransi sehingga Nilai Kehadiran otomatis tetap `100`.
- **Sinkronisasi:** Penyelarasan data secara otomatis antar menu (misal jadwal Admin masuk ke kelas guru, atau Absensi otomatis mengisi Jurnal Harian).
- **Read-Only (Hanya Lihat):** Mode pemantauan di mana Admin/Wakasek dapat melihat dan mencetak laporan tanpa bisa mengubah isi catatan/nilai Bapak/Ibu.
- **PDF & Excel (`.xlsx`):** Format dokumen resmi siap cetak (PDF) dan format lembar tabel yang bisa dibuka di Microsoft Excel (`.xlsx`).
- **SSO (*Single Sign-On*):** Fitur masuk satu akun terpadu yang menghubungkan akun JurnalGuru dengan Portal Guru di Website Utama Sekolah.
