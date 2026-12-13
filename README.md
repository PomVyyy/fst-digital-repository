# FST Digital Repository (PHP + MySQL/SQLite)

Aplikasi Web **Digital Repository** untuk Fakultas Sains dan Teknologi (FST), dibangun dengan PHP 8 native (PDO), HTML5, CSS3, dan JavaScript tanpa ketergantungan framework eksternal.

## Fitur Utama
1. **Autentikasi & Hak Akses (RBAC)**: Login, Register, Logout, peran `Admin` dan `Pengguna` (`user`).
2. **Upload & Manajemen Dokumen PDF (CRUD)**: Upload PDF tervalidasi (`%PDF-`, maks 20 MB), edit metadata/ganti PDF, hapus dokumen.
3. **Pencarian & Pengelompokan**: Cari berdasarkan judul, penulis, tahun, atau kata kunci; filter berdasarkan kategori (`Jurnal`, `Skripsi`, `Penelitian`, `Artikel`, `Laporan`) dan Program Studi FST; pengurutan & **Pagination**.
4. **Preview PDF Inline & Download**: Membaca PDF langsung di browser (`view_pdf.php`) dengan mode layar penuh serta fitur unduh (`download.php`).
5. **Language Switcher (ID / EN)**: Alih bahasa Indonesia dan Inggris di seluruh halaman.
6. **Fitur Bonus Lengkap**:
   - Dashboard statistik jumlah dokumen berdasarkan kategori dan program studi (`dashboard.php`).
   - Bookmark / Dokumen Favorit (`bookmarks.php`).
   - Rating 1–5 bintang & Komentar (`document.php`).
   - Riwayat dokumen yang pernah diakses pengguna (`history.php`).

## Cara Menjalankan di XAMPP (MySQL)
1. Salin folder `fst-digital-repository` ke `C:\xampp\htdocs\`.
2. Jalankan Apache & MySQL di XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`, buat database `fst_repository`, lalu impor file `database/schema.sql`.
4. Jalankan perintah berikut sekali untuk membuat file PDF sampel:
   ```bash
   php -r "require 'config/database.php'; require 'database/seed_documents.php'; seedSampleDocuments(getDB());"
   ```
5. Akses aplikasi di browser: `http://localhost/fst-digital-repository/`.

## Cara Menjalankan Cepat (PHP Built-in Server + SQLite Auto-Init)
Jika MySQL sedang tidak aktif, `config/database.php` (`DB_DRIVER = 'auto'`) otomatis menginisialisasi `database/repository.sqlite` dan PDF sampel:
```bash
php -S localhost:8000
```
Lalu buka `http://localhost:8000`.

## Akun Demo
- **Admin**: `admin@fst.ac.id` / `admin123`
- **Pengguna (Mahasiswa)**: `mahasiswa@fst.ac.id` / `user123`
- **Pengguna (Dosen)**: `dosen@fst.ac.id` / `user123`
