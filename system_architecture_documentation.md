# Arsitektur Sistem (System Architecture)
**Stack:** Fullstack Laravel 11+ (PHP 8.2+), MySQL 8.0, Blade / Livewire, Tailwind CSS

---

## 1. Gambaran Umum Arsitektur
Aplikasi menggunakan arsitektur **Modular Monolith berbasis MVC + Service Layer** di dalam ekosistem Laravel. Pemisahan *Service Layer* bertujuan agar aturan bisnis kompleks (validasi kuota pinjam, pengecekan tunggakan, kalkulasi jatuh tempo, dan perhitungan denda) terpusat, mudah diuji, dan tidak menumpuk di Controller.

```text
+-------------------------------------------------------------------+
|                        Presentation Layer                         |
|         Blade Views / Livewire Components + Tailwind CSS          |
+---------------------------------+---------------------------------+
                                  | HTTP Request / Form / Action
+---------------------------------v---------------------------------+
|                    Routing & Security Layer                       |
|    Web Routes -> Auth Middleware -> Role Middleware -> Policies   |
+---------------------------------+---------------------------------+
                                  |
+---------------------------------v---------------------------------+
|                        Application Layer                          |
|      Controllers / Livewire Components -> FormRequest Validation  |
+---------------------------------+---------------------------------+
                                  |
+---------------------------------v---------------------------------+
|                      Business Logic (Services)                    |
|   LoanService  |  ReturnService  |  PolicyConfigService | Report  |
+---------------------------------+---------------------------------+
                                  |
+---------------------------------v---------------------------------+
|                      Data Access & Storage                        |
|      Eloquent ORM (Models)  --->  MySQL 8.0  |  Local/S3 Storage  |
+-------------------------------------------------------------------+
```

---

## 2. Struktur Direktori Laravel yang Disarankan

```text
app/
├── Enums/
│   ├── UserRole.php              # student, librarian, admin
│   ├── CopyStatus.php            # available, borrowed, maintenance, lost
│   └── LoanStatus.php            # pending, active, overdue, returned, rejected
├── Http/
│   ├── Controllers/
│   │   ├── Student/              # Katalog, Rak Pinjaman, Profil
│   │   ├── Librarian/            # Sirkulasi Cepat, Manajemen Buku, Anggota
│   │   └── Admin/                # Kebijakan Perpustakaan, Manajemen User, Laporan
│   ├── Middleware/
│   │   └── EnsureUserHasRole.php # Proteksi rute berbasis role
│   └── Requests/                 # Validasi input form
├── Models/
│   ├── User.php
│   ├── Category.php
│   ├── Book.php
│   ├── BookCopy.php
│   ├── Loan.php
│   ├── Fine.php
│   └── LibrarySetting.php
├── Policies/
│   ├── BookPolicy.php
│   └── LoanPolicy.php
├── Services/
│   ├── LoanService.php           # Validasi kuota, jatuh tempo, perpanjangan
│   └── ReturnService.php         # Pengembalian buku, hitung denda, update stok
└── Console/
    └── Commands/
        └── CheckOverdueLoans.php # Scheduler harian penanda status overdue
```

---

## 3. Skema Database Relasional (MySQL)

### 3.1 Daftar Tabel & Kolom Utama

1. **`users`**
   * `id` (PK), `member_code` (NISN/NIP, unique), `name`, `email` (unique), `password`
   * `role` (`enum`: `'student'`, `'librarian'`, `'admin'`)
   * `class_or_department` (nullable, misal: `XII IPA 1`)
   * `is_active` (boolean, default `true`), `timestamps`

2. **`library_settings`** (Konfigurasi Kebijakan Tunggal)
   * `id` (PK)
   * `max_active_loans` (int, default `2`)
   * `loan_duration_days` (int, default `7`)
   * `renewal_duration_days` (int, default `3`)
   * `max_renewals` (int, default `1`)
   * `fine_per_day` (decimal `10,2`, default `1000.00`)
   * `timestamps`

3. **`categories`**
   * `id` (PK), `name` (unique), `slug` (unique), `timestamps`

4. **`books`** (Metadata Judul Buku)
   * `id` (PK), `category_id` (FK -> `categories.id`)
   * `isbn` (unique, nullable), `title`, `author`, `publisher`, `publication_year`
   * `synopsis` (text, nullable), `cover_path` (nullable), `ebook_path` (nullable)
   * `timestamps`

5. **`book_copies`** (Unit Eksemplar Fisik)
   * `id` (PK), `book_id` (FK -> `books.id`)
   * `copy_code` (unique, misal: `BK-2026-0001` untuk scan barcode)
   * `shelf_location` (misal: `Rak A-02`)
   * `status` (`enum`: `'available'`, `'borrowed'`, `'maintenance'`, `'lost'`)
   * `timestamps`

6. **`loans`** (Transaksi Peminjaman)
   * `id` (PK)
   * `user_id` (FK -> `users.id` — peminjam)
   * `book_copy_id` (FK -> `book_copies.id`)
   * `processed_by` (FK -> `users.id`, nullable — pustakawan yang memproses)
   * `status` (`enum`: `'pending'`, `'active'`, `'overdue'`, `'returned'`, `'rejected'`)
   * `requested_at` (datetime)
   * `borrowed_at` (datetime, nullable)
   * `due_date` (date, nullable)
   * `returned_at` (datetime, nullable)
   * `renewal_count` (tinyint, default `0`)
   * `notes` (text, nullable), `timestamps`

7. **`fines`** (Catatan Denda)
   * `id` (PK), `loan_id` (FK -> `loans.id`, unique), `user_id` (FK -> `users.id`)
   * `overdue_days` (int)
   * `amount` (decimal `10,2`)
   * `is_paid` (boolean, default `false`)
   * `paid_at` (datetime, nullable), `timestamps`

### 3.2 Diagram Relasi (ERD Ringkas)
```text
categories (1) ────< (N) books (1) ────< (N) book_copies
                                                  │ (1)
                                                  ▼
users (1) ─────────────────────────────< (N) loans (1) ──── (0..1) fines
```

---

## 4. Alur Logika Inti (Service Layer)

### 4.1 Validasi Peminjaman (`LoanService::borrow`)
1. Ambil pengaturan aktif dari `library_settings`.
2. Kunci baris data `user` dan `book_copy` di dalam `DB::transaction()`.
3. Jalankan pengecekan berurutan:
   * Apakah `user->is_active == true`?
   * Apakah jumlah `loans` milik user dengan status `['pending', 'active', 'overdue']` $<$ `max_active_loans`?
   * Apakah user memiliki `loans` berstatus `'overdue'`? Jika ya, tolak.
   * Apakah user memiliki `fines` dengan `is_paid == false`? Jika ya, tolak.
   * Apakah `book_copy->status == 'available'`? Jika tidak, tolak.
4. Simpan record `loans` dengan `borrowed_at = now()` dan `due_date = now()->addDays($settings->loan_duration_days)`.
5. Ubah `book_copy->status = 'borrowed'`.

### 4.2 Proses Pengembalian (`ReturnService::processReturn`)
1. Di dalam `DB::transaction()`, ambil record `loan` beserta `book_copy`.
2. Hitung selisih hari antara `today()` dan `loan->due_date` jika `today() > due_date`.
3. Jika terlambat ($> 0$ hari), buat record di tabel `fines` sebesar `overdue_days * fine_per_day`.
4. Perbarui `loan->status = 'returned'` dan `loan->returned_at = now()`.
5. Perbarui `book_copy->status = 'available'`.

---

## 5. Keamanan & Otorisasi
* **Middleware Role:** Rute dikelompokkan berdasarkan prefix dan middleware:
  * `/student/*` -> `middleware(['auth', 'role:student'])`
  * `/librarian/*` -> `middleware(['auth', 'role:librarian,admin'])`
  * `/admin/*` -> `middleware(['auth', 'role:admin'])`
* **Laravel Policies:** `LoanPolicy` memastikan siswa hanya bisa melihat detail atau mengajukan perpanjangan untuk transaksi `loans.user_id === auth()->id()`.