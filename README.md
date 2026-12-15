# Perpustakaan Digital Sekolah (E-Library)

Sistem informasi dan perpustakaan digital sekolah: katalog, sirkulasi peminjaman, pembatasan kuota, perpanjangan, denda keterlambatan, dan laporan.

Dokumen sumber:
- `product_requirements_document_prd.md`
- `system_architecture_documentation.md`
- `ui_ux_design_workflow_specification.md`
- `docs/superpowers/plans/2026-12-15-elibrary-build.md` (kontrak kerja multi-agen)

## Stack

- Laravel 12 (PHP 8.2+; proyek ini diuji dengan PHP 8.5)
- Blade + Tailwind CSS
- SQLite untuk pengembangan/testing; MySQL 8 didukung lewat `.env`
- PHPUnit

## Menjalankan (tanpa PHP sistem / sudo)

Repositori menyertakan peluncur PHP portabel di `bin/php` dan `bin/composer`.

```bash
cp .env.example .env
./bin/php artisan key:generate
touch database/database.sqlite
./bin/php artisan migrate --seed
./bin/php artisan serve --no-reload
```

Buka `http://127.0.0.1:8000`.

> Flag `--no-reload` diperlukan pada toolchain PHP portabel ini: tanpa flag tersebut Laravel membuang variabel environment di luar whitelist saat memulai server, termasuk `LD_LIBRARY_PATH` yang dibutuhkan binary PHP portabel.

### Akun demo (password: `password`)

| Role | Email | NISN/NIP |
|---|---|---|
| Admin | admin@library.test | ADM-0001 |
| Pustakawan | pustakawan@library.test | NIP-0001 |
| Siswa | siswa@library.test | NISN-0001 |

Login menerima **email atau NISN/NIP**.

## Testing

```bash
./bin/php artisan test
```

Test memakai SQLite in-memory (lihat `phpunit.xml`), sehingga aman dijalankan paralel.

## Menggunakan MySQL

Ubah `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=perpustakaan
DB_USERNAME=root
DB_PASSWORD=
```

Lalu `./bin/php artisan migrate --seed`.

## Struktur domain

- `app/Enums` — `UserRole`, `CopyStatus`, `LoanStatus`
- `app/Models` — `User`, `Category`, `Book`, `BookCopy`, `Loan`, `Fine`, `LibrarySetting`
- `app/Services` — `LoanService`, `ReturnService` (aturan kuota, jatuh tempo, denda, perpanjangan)
- `app/Http/Controllers/{Student,Librarian,Admin}` — per role
- `routes/{auth,catalog,circulation,reports}.php` — route per modul
- `resources/views/layouts/app.blade.php` + `resources/views/components/*` — layout & komponen bersama

## Catatan operasional

- Status eksemplar: `available`, `borrowed`, `maintenance`, `lost`.
- Status pinjaman: `pending`, `active`, `overdue`, `returned`, `rejected`.
- Scheduler harian menandai pinjaman lewat jatuh tempo: `./bin/php artisan schedule:run` (cron) atau `./bin/php artisan loans:check-overdue` manual.
