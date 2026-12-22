# Dokumentasi Resmi — Sistem Administrasi Guru Terpadu (`v1.1.0`)

**© 2026 SMP Negeri 2 Lemahabang — Sistem Administrasi Guru Terpadu**  
**Versi Aplikasi & Panduan:** `v1.1.0` *(Mengikuti aturan Semantic Versioning `vMAJOR.MINOR.PATCH`)*

Folder `docs/` ini berisi **2 Buku Panduan resmi** dalam format **Markdown (`.md`)** (mudah dibaca dan diperbarui) serta **HTML Siap Cetak PDF (`.html`)** (100% bisa dibuka tanpa internet, langsung dicetak menjadi buku PDF profesional, dan **otomatis ditampilkan langsung di dalam aplikasi web** melalui menu sidebar **`Panduan Guru`** serta **`Panduan Admin`**).

---

## Daftar Berkas Panduan

| Berkas | Sasaran Pembaca | Kegunaan |
| :--- | :--- | :--- |
| [`GUIDEBOOK_PORTAL_GURU.md`](GUIDEBOOK_PORTAL_GURU.md) | Bapak/Ibu Guru Mata Pelajaran | Sumber teks Markdown — mudah disunting/diperbarui saat fitur bertambah. |
| [`GUIDEBOOK_PORTAL_GURU.html`](GUIDEBOOK_PORTAL_GURU.html) | Bapak/Ibu Guru Mata Pelajaran | **Siap Cetak PDF** — lengkap dengan sampul, daftar isi interaktif, diagram alur, dan *Cheat Sheet* 1 halaman siap bagikan ke grup WA guru. |
| [`GUIDEBOOK_PORTAL_ADMIN.md`](GUIDEBOOK_PORTAL_ADMIN.md) | Administrator / Operator / Wakasek Kurikulum | Sumber teks Markdown panduan persiapan semester, monitoring, supervisi modul ajar, dan backup database. |
| [`GUIDEBOOK_PORTAL_ADMIN.html`](GUIDEBOOK_PORTAL_ADMIN.html) | Administrator / Operator / Wakasek Kurikulum | **Siap Cetak PDF** — lengkap dengan sampul, daftar isi interaktif, diagram alur persiapan 1→6, dan Checklist Setup 1 halaman. |

---

## Cara Mengganti Placeholder Sebelum Dibagikan

Seluruh berkas panduan memakai dua penanda standar agar mudah disesuaikan dengan alamat dan kontak resmi sekolah:

1. **`[URL Aplikasi]`** — ganti dengan alamat web aplikasi yang aktif (misalnya `https://jurnalguru.smpn2lemahabang.sch.id`).
2. **`[Kontak Admin]`** — ganti dengan nama dan nomor WhatsApp Operator/Admin sekolah (misalnya `Operator Sekolah — 0812-xxxx-xxxx`).

> **Tips Cepat:** Buka berkas `.md` atau `.html` dengan Notepad/VS Code, tekan **`Ctrl + H`** (*Find & Replace*), lalu ganti `[URL Aplikasi]` dan `[Kontak Admin]` secara massal (*Replace All*).

---

## Cara Mencetak Berkas `.html` Menjadi PDF Buku (3 Langkah)

1. **Klik dua kali** berkas [`GUIDEBOOK_PORTAL_GURU.html`](GUIDEBOOK_PORTAL_GURU.html) atau [`GUIDEBOOK_PORTAL_ADMIN.html`](GUIDEBOOK_PORTAL_ADMIN.html) agar terbuka di **Google Chrome** atau **Microsoft Edge**.
2. Klik tombol hijau **`🖨️ Cetak / Simpan PDF`** di pojok kanan bawah layar (atau tekan **`Ctrl + P`**).
3. Pada jendela cetak:
   - **Destination / Tujuan**: pilih **`Save as PDF`** (*Simpan sebagai PDF*).
   - **Paper size / Ukuran kertas**: **`A4`**.
   - **More settings / Pengaturan lainnya**: **centang `Background graphics`** (*Grafis latar belakang*) agar sampul, diagram alur, dan kotak tips berwarna tampil rapi.
   - Klik **Save / Simpan**.

---

## Aturan Pembaruan Versi (Semantic Versioning)

Setiap perubahan kode aplikasi maupun buku panduan di masa mendatang mengikuti standar **`vMAJOR.MINOR.PATCH`** (sumber versi utama berada pada [`config/app.php`](../config/app.php) dan riwayat dicatat di [`CHANGELOG.md`](../CHANGELOG.md)):

- **MAJOR (`v2.0.0`)**: perubahan besar alur/arsitektur yang mengubah cara kerja utama sistem.
- **MINOR (`v1.1.0`)**: penambahan fitur baru tanpa mengganggu fitur yang sudah ada.
- **PATCH (`v1.0.1`)**: perbaikan bug, penyempurnaan tampilan kecil, atau pembaruan keamanan.
