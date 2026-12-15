# Product Requirements Document (PRD)
**Nama Produk:** Sistem Informasi & Perpustakaan Digital Sekolah (E-Library)  
**Tech Stack:** Fullstack Laravel (PHP), MySQL, Blade/Livewire + Tailwind CSS  
**Versi Dokumen:** 1.0  

---

## 1. Latar Belakang & Tujuan
Pada pengelolaan perpustakaan konvensional, sering terjadi penumpukan peminjaman oleh siswa yang sama, keterlambatan pengembalian tanpa pemantauan tenggat yang jelas, serta proses pencatatan sirkulasi manual yang memakan waktu bagi pustakawan.

Aplikasi ini bertujuan untuk:
1. **Membatasi & Mengontrol Peminjaman:** Menerapkan batas maksimal jumlah buku aktif per siswa dan mengunci peminjaman baru apabila masih terdapat pinjaman melebihi kuota, melewati jatuh tempo (*overdue*), atau denda belum lunas.
2. **Menetapkan Rentang Waktu Jelas:** Memberikan durasi peminjaman standar (misalnya 7 hari) dengan perhitungan tanggal jatuh tempo otomatis dan opsi perpanjangan terbatas.
3. **Meningkatkan Efisiensi Pengelolaan:** Menyediakan antarmuka sirkulasi cepat (berbasis kode eksemplar/barcode dan NISN), kalkulasi denda otomatis, serta pemisahan peran (*role*) yang terstruktur.

---

## 2. Target Pengguna (User Roles)
1. **Siswa (`student`):** Mencari koleksi buku/e-book, memantau sisa kuota pinjam, mengajukan peminjaman/perpanjangan, dan memantau tenggat pengembalian.
2. **Pustakawan (`librarian`):** Mengelola data katalog & eksemplar buku, memverifikasi peminjaman, memproses pengembalian cepat, dan menangani keterlambatan/denda.
3. **Kepala Perpustakaan / Admin (`admin`):** Mengatur kebijakan sirkulasi (batas buku, durasi pinjam, tarif denda), mengelola akun pengguna & role, serta memantau laporan analitik.

---

## 3. Fitur Utama & Kebutuhan Fungsional

### 3.1 Autentikasi & Manajemen Role
* **FR-01:** Sistem menyediakan login berbasis NISN/NIP atau Email dan Password.
* **FR-02:** Sistem membatasi akses halaman dan aksi berdasarkan role (`student`, `librarian`, `admin`).
* **FR-03:** Admin dapat menambah, menonaktifkan, atau mengubah role akun pengguna.

### 3.2 Katalog & Manajemen Koleksi
* **FR-04:** Pustakawan/Admin dapat mengelola data induk buku (Judul, Penulis, Penerbit, Tahun, ISBN, Kategori, Sinopsis, Sampul, dan file E-Book opsional).
* **FR-05:** Setiap judul buku memiliki unit eksemplar fisik (`book_copies`) dengan kode unik/barcode masing-masing dan status (`available`, `borrowed`, `maintenance`, `lost`).
* **FR-06:** Siswa dapat mencari buku berdasarkan judul, penulis, ISBN, atau kategori serta melihat jumlah eksemplar yang tersedia secara real-time.

### 3.3 Aturan Pembatasan & Sirkulasi Peminjaman
* **FR-07 (Pembatasan Kuota):** Siswa hanya dapat meminjam maksimal $N$ buku aktif secara bersamaan (default: 2 buku) sesuai pengaturan kebijakan aktif.
* **FR-08 (Pemblokiran Otomatis):** Siswa tidak dapat meminjam buku baru jika:
  * Jumlah pinjaman aktif $\ge$ batas maksimal kuota.
  * Memiliki minimal 1 buku berstatus `overdue` (melewati jatuh tempo).
  * Memiliki tagihan denda dengan status `unpaid`.
* **FR-09 (Rentang Waktu Pinjam):** Saat peminjaman disetujui/diproses, sistem mencatat `borrowed_at` dan menghitung `due_date = borrowed_at + loan_duration_days` (default: 7 hari).
* **FR-10 (Perpanjangan):** Siswa dapat mengajukan perpanjangan maksimal 1 kali (default: +3 hari) selama buku belum melewati `due_date` dan tidak ada antrean permintaan untuk judul tersebut.
* **FR-11 (Sirkulasi Cepat Pustakawan):** Pustakawan dapat memproses peminjaman dan pengembalian menggunakan input cepat kode eksemplar (`copy_code`) dan NISN siswa dalam satu layar.

### 3.4 Pengembalian, Denda & Notifikasi
* **FR-12:** Saat pengembalian diproses, sistem otomatis menghitung keterlambatan:
  $$\text{Hari Terlambat} = \max(0, \text{Tanggal Kembali} - \text{Due Date})$$
  $$\text{Total Denda} = \text{Hari Terlambat} \times \text{Tarif Denda Harian}$$
* **FR-13:** Status eksemplar buku otomatis kembali menjadi `available` setelah pengembalian dikonfirmasi.
* **FR-14:** Scheduler harian (`artisan schedule:run`) otomatis memperbarui status pinjaman aktif yang melewati `due_date` menjadi `overdue`.

### 3.5 Kebijakan & Laporan (Admin)
* **FR-15:** Admin dapat mengubah parameter kebijakan perpustakaan (`max_active_loans`, `loan_duration_days`, `renewal_duration_days`, `max_renewals`, `fine_per_day`) tanpa mengubah kode program.
* **FR-16:** Admin dan Pustakawan dapat melihat rekap peminjaman, buku terpopuler, daftar keterlambatan, dan laporan denda (ekspor CSV/PDF).

---

## 4. Kebutuhan Non-Fungsional
* **Integritas Data:** Perubahan status transaksi dan status eksemplar harus menggunakan *database transaction* (`DB::transaction`) dan *row-level locking* untuk mencegah peminjaman ganda pada eksemplar yang sama.
* **Keamanan:** Proteksi CSRF bawaan Laravel, validasi server-side pada seluruh form, otorisasi menggunakan Laravel Policy/Middleware, dan penyimpanan file e-book terproteksi (hanya dapat diakses pengguna terautentikasi).
* **Performa:** Waktu respon pencarian katalog di bawah 1 detik menggunakan indexing MySQL pada kolom `title`, `isbn`, `copy_code`, dan `status`.

---

## 5. Kriteria Keberhasilan (Success Metrics)
1. Tidak ada siswa yang memiliki pinjaman aktif melebihi batas kebijakan yang ditetapkan.
2. 100% transaksi peminjaman memiliki tanggal jatuh tempo (`due_date`) yang tercatat otomatis.
3. Proses pencatatan peminjaman atau pengembalian oleh pustakawan selesai dalam waktu $< 30$ detik per transaksi.