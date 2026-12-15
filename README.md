<h1 align="center">Perpustakaan Digital Sekolah</h1>

<p align="center">
  Sistem informasi perpustakaan sekolah: katalog, sirkulasi peminjaman, kuota, perpanjangan,
  pengembalian, denda keterlambatan, dan laporan dalam satu aplikasi.
</p>

<p align="center">
  <img alt="Laravel" src="https://img.shields.io/badge/Laravel-12.77-FF2D20?style=flat-square&logo=laravel&logoColor=white">
  <img alt="PHP" src="https://img.shields.io/badge/PHP-%E2%89%A5%208.2-777BB4?style=flat-square&logo=php&logoColor=white">
  <img alt="Tailwind CSS" src="https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white">
  <a href="#pengujian"><img alt="Tests" src="https://img.shields.io/badge/tests-189%20passed-brightgreen?style=flat-square"></a>
  <img alt="SQLite" src="https://img.shields.io/badge/SQLite-ready-003B57?style=flat-square&logo=sqlite&logoColor=white">
  <img alt="MySQL" src="https://img.shields.io/badge/MySQL-ready-4479A1?style=flat-square&logo=mysql&logoColor=white">
  <img alt="Commit terakhir" src="https://img.shields.io/github/last-commit/areybra/digipus?style=flat-square&label=commit">
</p>

---

## Daftar Isi

- [Fitur](#fitur)
- [Aturan bisnis](#aturan-bisnis)
- [Alur status pinjaman](#alur-status-pinjaman)
- [Teknologi](#teknologi)
- [Menjalankan aplikasi](#menjalankan-aplikasi)
- [Akun demo](#akun-demo)
- [Konfigurasi](#konfigurasi)
- [Pengujian](#pengujian)
- [Penjadwalan otomatis](#penjadwalan-otomatis)
- [Struktur proyek](#struktur-proyek)
- [Troubleshooting](#troubleshooting)
- [Dokumen](#dokumen)

## Fitur

### Siswa

- Menelusuri katalog, melihat detail buku, lokasi rak, dan ketersediaan eksemplar.
- Mengajukan peminjaman dan memantau sisa kuota.
- Memperpanjang pinjaman satu kali (menambah 3 hari).
- **Mengembalikan buku kapan saja lewat dialog konfirmasi — termasuk sebelum jatuh tempo**, tanpa denda bila belum terlambat.
- Melihat riwayat pinjaman, status denda, dan total denda yang belum lunas.

### Pustakawan

- Dashboard antrean: menunggu verifikasi, jatuh tempo hari ini, terlambat, dan eksemplar tersedia.
- Sirkulasi cepat berbasis kode eksemplar: pinjam, kembali, dan verifikasi pengajuan.
- Manajemen koleksi: CRUD buku, sampul, e-book, kategori, eksemplar, serta lokasi rak — semuanya lewat dialog di halaman koleksi.
- Data anggota dan pembayaran denda.

### Admin

- Dashboard ringkasan sirkulasi dan denda.
- Manajemen pengguna: tambah, ubah, aktif/nonaktifkan, dan hapus akun.
- Kebijakan perpustakaan: kuota, durasi pinjam, perpanjangan, dan tarif denda.
- Laporan pinjaman, keterlambatan, dan denda dengan ekspor CSV.

## Aturan bisnis

| Aturan | Default | Dapat diubah di |
| --- | --- | --- |
| Kuota pinjaman aktif per siswa | 2 buku | Admin → Kebijakan |
| Durasi pinjam | 7 hari | Admin → Kebijakan |
| Perpanjangan | 1 kali, +3 hari | Admin → Kebijakan |
| Denda keterlambatan | Rp1.000 / hari | Admin → Kebijakan |
| Pemblokiran peminjaman | Kuota penuh, ada pinjaman terlambat, atau denda belum lunas | `LoanService` |

- Jatuh tempo dihitung dari `borrowed_at` + durasi pinjam.
- Denda dihitung dari jumlah hari terlambat × tarif harian, dan otomatis lunas bila petugas menandainya saat pengembalian.
- Pengembalian lebih awal selalu diperbolehkan dan tidak membuat denda.

## Alur status pinjaman

```mermaid
stateDiagram-v2
    [*] --> Pending: Siswa mengajukan
    Pending --> Active: Disetujui pustakawan
    Pending --> Rejected: Ditolak
    Active --> Overdue: Melewati jatuh tempo
    Active --> Returned: Dikembalikan (boleh lebih awal)
    Overdue --> Returned: Dikembalikan + denda
    Rejected --> [*]
    Returned --> [*]
```

## Teknologi

| Komponen | Keterangan |
| --- | --- |
| Framework | Laravel 12.77 |
| Bahasa | PHP ≥ 8.2 (diuji pada PHP 8.5) |
| Tampilan | Blade + Tailwind CSS 4, sidebar responsif, dialog native |
| Basis data | SQLite (default pengembangan) atau MySQL 8 |
| Pengujian | PHPUnit 11 (SQLite in-memory) |
| Aset | Vite + Tailwind 4, dengan fallback Tailwind Play CDN tanpa build |

## Menjalankan aplikasi

### Prasyarat

- PHP ≥ 8.2 dengan ekstensi `pdo_sqlite` (atau `pdo_mysql`), `mbstring`, `openssl`, `fileinfo`.
- Composer 2.
- Node.js 20.19+ atau 22.12+ hanya diperlukan bila ingin membangun aset dengan Vite.
- Tanpa PHP sistem? Repositori menyertakan peluncur portabel `bin/php` dan `bin/composer`.
  Peluncur ini mengasumsikan PHP berada di `~/.local/php85`; bila tidak ada, gunakan `php` sistem.

### Instalasi cepat

```bash
./bin/composer install
cp .env.example .env
./bin/php artisan key:generate
touch database/database.sqlite
./bin/php artisan migrate --seed
./bin/php artisan serve --no-reload
```

Buka <http://127.0.0.1:8000>, lalu masuk dengan akun demo di bawah.

Dengan PHP dan Composer global, ganti `./bin/php` menjadi `php` dan `./bin/composer` menjadi `composer`.

> **Catatan `--no-reload`:** pada toolchain PHP portabel, tanpa flag ini Laravel membuang
> variabel environment di luar whitelist saat server start, termasuk `LD_LIBRARY_PATH`
> yang dibutuhkan binary PHP portabel.

### Aset tampilan

Layout memakai Vite bila `public/build/manifest.json` tersedia. Jika belum ada, aplikasi
memuat Tailwind Play CDN sehingga styling tetap berjalan selama ada koneksi internet.
Untuk aset produksi:

```bash
npm install
npm run build
```

## Akun demo

Semua akun memakai password `password`. Login menerima **email** atau **NISN/NIP**.

| Peran | Email | NISN/NIP |
| --- | --- | --- |
| Admin | `admin@library.test` | `ADM-0001` |
| Pustakawan | `pustakawan@library.test` | `NIP-0001` |
| Siswa | `siswa@library.test` | `NISN-0001` |

Seeder juga mengisi 6 judul buku dan 15 eksemplar beserta lokasi rak.

## Konfigurasi

Variabel penting pada `.env`:

| Variabel | Default | Keterangan |
| --- | --- | --- |
| `APP_URL` | `http://localhost:8000` | Sesuaikan dengan alamat server |
| `DB_CONNECTION` | `sqlite` | `sqlite` atau `mysql` |
| `SESSION_DRIVER` | `database` | Sesi disimpan di tabel `sessions` |
| `QUEUE_CONNECTION` | `sync` | Tidak ada worker terpisah |

### Menggunakan MySQL

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=perpustakaan
DB_USERNAME=root
DB_PASSWORD=
```

```bash
./bin/php artisan migrate --seed
```

## Pengujian

```bash
./bin/php artisan test
```

- 189 test, 628 assertion.
- Memakai SQLite in-memory (lihat `phpunit.xml`), aman dijalankan berulang.
- Cakupan: aturan sirkulasi, kuota, perpanjangan, pengembalian dini/terlambat, denda,
  otorisasi per peran, dan render seluruh halaman.

## Penjadwalan otomatis

Pinjaman yang melewati jatuh tempo ditandai setiap hari oleh `loans:check-overdue`.

```bash
# Menjalankan scheduler di latar belakang (pengembangan)
./bin/php artisan schedule:work

# Atau lewat cron (produksi)
* * * * * cd /path/ke/proyek && php artisan schedule:run >> /dev/null 2>&1
```

Perintah dapat dijalankan manual:

```bash
./bin/php artisan loans:check-overdue
```

## Struktur proyek

```text
app/
├── Enums/            UserRole, CopyStatus, LoanStatus
├── Http/
│   ├── Controllers/  Student, Librarian, Admin, Auth
│   └── Requests/     Validasi per modul
├── Models/           User, Category, Book, BookCopy, Loan, Fine, LibrarySetting
├── Policies/         BookPolicy, LoanPolicy
├── Services/         LoanService, ReturnService
│                     (kuota, jatuh tempo, perpanjangan, denda)
└── Support/          Navigation (definisi menu sidebar per peran)

routes/
├── auth.php          Login, logout
├── catalog.php       Katalog, buku, kategori, eksemplar
├── circulation.php   Peminjaman, perpanjangan, pengembalian
├── reports.php       Laporan dan ekspor
└── console.php       Scheduler

resources/views/
├── layouts/          Shell sidebar + topbar + dialog
├── components/       card, stat, badge, button, input, modal, icon
├── student/          Dashboard, katalog, pinjaman, riwayat
├── librarian/        Dashboard, sirkulasi, koleksi, anggota, denda
└── admin/            Dashboard, pengguna, kebijakan, laporan
```

## Troubleshooting

| Gejala | Penyebab dan solusi |
| --- | --- |
| `php: command not found` | Gunakan `./bin/php artisan ...` atau pasang PHP ≥ 8.2. |
| Server gagal start / ekstensi hilang | Jalankan `./bin/php artisan serve --no-reload`. |
| Halaman tanpa styling | Tidak ada `public/build/manifest.json` dan CDN diblokir; jalankan `npm install && npm run build`. |
| `Database file does not exist` | Jalankan `touch database/database.sqlite` lalu `migrate --seed`. |
| Perubahan `.env` tidak terbaca | `./bin/php artisan config:clear`. |
| Tampilan lama setelah ubah Blade | `./bin/php artisan view:clear`. |

## Dokumen

- [`product_requirements_document_prd.md`](product_requirements_document_prd.md) — kebutuhan produk.
- [`system_architecture_documentation.md`](system_architecture_documentation.md) — arsitektur sistem.
- [`ui_ux_design_workflow_specification.md`](ui_ux_design_workflow_specification.md) — spesifikasi UI/UX.
- [`docs/superpowers/plans/2026-12-15-elibrary-build.md`](docs/superpowers/plans/2026-12-15-elibrary-build.md) — rencana dan kontrak kerja pengembangan.
