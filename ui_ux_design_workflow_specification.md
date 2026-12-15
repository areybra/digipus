# Desain Antarmuka & Alur Kerja (UI/UX & Workflow Design)
**Aplikasi:** Sistem Perpustakaan Digital Sekolah (Fullstack Laravel)

---

## 1. Prinsip Desain & Navigasi
1. **Berbasis Tugas (Task-Oriented):** Setiap role hanya melihat menu yang relevan dengan tugas utamanya agar tidak membingungkan pengguna.
2. **Visibilitas Status & Batasan:** Siswa langsung melihat sisa kuota pinjam dan hitung mundur jatuh tempo di bagian atas halaman tanpa perlu mencari ke sub-menu.
3. **Efisiensi Satu Layar untuk Pustakawan:** Transaksi peminjaman dan pengembalian dirancang dengan fokus pada input cepat (autofocus pada kolom NISN/Kode Eksemplar) agar mendukung penggunaan *barcode scanner*.

---

## 2. Peta Navigasi & Tampilan per Role

### 2.1 Tampilan Siswa (`Role: Student`)

#### A. Dashboard Siswa (`/student/dashboard`)
* **Kartu Status Kuota (Top Banner):**
  * Menampilkan indikator visual, misalnya: **"Kuota Pinjam: 1 / 2 Buku"** (Hijau jika masih tersedia, Kuning/Merah jika penuh atau ada keterlambatan).
  * Peringatan tegas jika ada buku mendekati jatuh tempo atau denda belum lunas.
* **Pinjaman Aktif:** Kartu buku yang sedang dipinjam lengkap dengan tanggal pinjam, tanggal jatuh tempo (`Due Date`), sisa hari (misal: *"Sisa 4 hari"*), dan tombol **Perpanjang** (aktif hanya jika memenuhi syarat).
* **Rekomendasi & Buku Terbaru:** Daftar ringkas koleksi terbaru.

#### B. Katalog Buku (`/student/catalog`)
* **Search & Filter Bar:** Pencarian instan berdasarkan judul, penulis, atau ISBN + filter kategori dan filter status (*Semua* / *Tersedia Sekarang* / *Ada E-Book*).
* **Grid Kartu Buku:** Cover buku, judul, penulis, badge ketersediaan (misal: `Tersedia: 3 eksemplar`), dan tombol **Detail**.
* **Halaman Detail Buku:** Sinopsis lengkap, tabel daftar eksemplar beserta lokasi rak, tombol **Baca E-Book** (jika tersedia), dan tombol **Ajukan Pinjam** (otomatis nonaktif dengan tooltip penjelasan jika kuota siswa penuh atau stok kosong).

#### C. Riwayat & Denda (`/student/history`)
* Tabel riwayat buku yang pernah dipinjam, tanggal kembali, serta rincian status denda (`Lunas` / `Belum Lunas`).

---

### 2.2 Tampilan Pustakawan (`Role: Librarian`)

#### A. Dashboard Operasional (`/librarian/dashboard`)
* **4 Kartu Metrik Utama:**
  1. Permintaan Pinjam Menunggu Verifikasi (`Pending`)
  2. Jatuh Tempo Hari Ini (`Due Today`)
  3. Pinjaman Terlambat (`Overdue`)
  4. Total Eksemplar Tersedia
* **Daftar Aksi Cepat:** Tabel ringkas pengajuan pinjam terbaru dengan tombol langsung **Setujui** / **Tolak**, serta daftar siswa yang terlambat mengembalikan buku.

#### B. Meja Sirkulasi Cepat (`/librarian/circulation`) — *Fitur Efisiensi Utama*
Dirancang dengan dua tab utama berdampingan agar pustakawan tidak berpindah-pindah halaman:
* **Tab 1: Peminjaman Langsung (Walk-in / Scan)**
  1. Input **NISN / Kode Anggota** -> sistem langsung menampilkan profil singkat siswa, sisa kuota pinjam, dan status kelayakan (*Layak Pinjam* / *Terblokir karena Terlambat*).
  2. Input / Scan **Kode Eksemplar Buku** -> sistem menampilkan judul buku dan otomatis menghitung tanggal jatuh tempo.
  3. Klik **Proses Pinjam** -> transaksi tercatat dan kuota siswa langsung terbarui.
* **Tab 2: Pengembalian Cepat**
  1. Input / Scan **Kode Eksemplar Buku** yang dikembalikan.
  2. Sistem menampilkan data peminjam, tanggal jatuh tempo, dan kalkulasi denda otomatis jika terlambat.
  3. Klik **Konfirmasi Pengembalian** (serta opsi centang *Denda Dibayar* jika ada denda).

#### C. Manajemen Koleksi & Eksemplar (`/librarian/books`)
* Daftar judul buku dengan jumlah total eksemplar dan jumlah tersedia.
* Form tambah/edit buku beserta manajemen kode eksemplar (`copy_code`), lokasi rak, dan status kondisi fisik buku.

#### D. Data Anggota (`/librarian/members`)
* Daftar siswa, jumlah pinjaman aktif saat ini, riwayat keterlambatan, dan tombol aktif/nonaktif akun.

---

### 2.3 Tampilan Kepala Perpustakaan / Admin (`Role: Admin`)

Memiliki akses ke seluruh menu Pustakawan ditambah:
* **Pengaturan Kebijakan (`/admin/settings`):** Form sederhana untuk mengatur:
  * Maksimal Buku per Siswa (`max_active_loans`)
  * Durasi Peminjaman dalam Hari (`loan_duration_days`)
  * Durasi & Maksimal Perpanjangan (`renewal_duration_days`, `max_renewals`)
  * Tarif Denda per Hari (`fine_per_day`)
* **Manajemen Staf & Role (`/admin/users`):** Tambah akun pustakawan/admin dan ubah hak akses.
* **Laporan & Rekap (`/admin/reports`):** Filter laporan berdasarkan rentang tanggal, statistik buku paling sering dipinjam, rekap keterlambatan per kelas, dan tombol ekspor CSV/PDF.

---

## 3. Diagram Alur Kerja Pengguna (User Workflows)

### Workflow A: Peminjaman Buku oleh Siswa (Dengan Pembatasan)
```text
[Siswa Login] 
      │
      ▼
[Cek Katalog & Pilih Buku]
      │
      ▼
[Klik "Ajukan Pinjam" / Datang ke Meja Pustakawan]
      │
      ▼
<Validasi Sistem Otomatis>
 ├── Kuota pinjam penuh? ──────────► [Ditolak: Wajib kembalikan buku dulu]
 ├── Ada buku overdue / denda? ────► [Ditolak: Selesaikan pinjaman/denda]
 └── Stok tersedia & lolos cek? ───► [Transaksi Aktif + Set Due Date (+7 Hari)]
                                            │
                                            ▼
                                     [Stok Eksemplar = Borrowed]
```

### Workflow B: Pengembalian Buku oleh Pustakawan
```text
[Siswa Menyerahkan Buku]
      │
      ▼
[Pustakawan Buka Menu "Sirkulasi Cepat -> Pengembalian"]
      │
      ▼
[Scan / Ketik Kode Eksemplar Buku]
      │
      ▼
<Sistem Cek Tanggal Kembali vs Due Date>
 ├── Tepat Waktu ──► [Denda = Rp 0]
 └── Terlambat ────► [Hitung Hari Terlambat × Tarif Denda Harian]
      │
      ▼
[Pustakawan Klik "Konfirmasi Kembali"]
      │
      ▼
[Status Pinjaman = Returned | Stok Eksemplar = Available | Kuota Siswa Bertambah]
```

---

## 4. Konvensi Komponen UI (Konsistensi Visual)
* **Warna Status (Badge):**
  * `Tersedia` / `Returned` / `Lunas`: **Hijau** (`bg-emerald-100 text-emerald-800`)
  * `Menunggu Konfirmasi` / `Mendekati Jatuh Tempo`: **Kuning** (`bg-amber-100 text-amber-800`)
  * `Dipinjam` (`Active`): **Biru** (`bg-blue-100 text-blue-800`)
  * `Terlambat` (`Overdue`) / `Terblokir` / `Belum Lunas`: **Merah** (`bg-rose-100 text-rose-800`)
* **Umpan Balik Instan:** Setiap aksi simpan, persetujuan, atau penolakan validasi menampilkan *toast/alert* yang jelas (misalnya: *"Peminjaman gagal: Siswa masih memiliki 2 buku aktif yang belum dikembalikan"*).