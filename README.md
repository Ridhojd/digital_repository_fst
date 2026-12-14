# Digital Repository Fakultas Sains dan Teknologi (REPO-FST)
**Proyek Akhir Mata Kuliah Pemrograman Berbasis Platform (PBP)**

Aplikasi web digital repository modern berbasis PHP Native (Clean MVC/OOP), MySQL (dengan SQLite smart auto-fallback), dan Tailwind CSS untuk mengelola, menyimpan, mencari, membaca, dan mengunduh berbagai publikasi ilmiah civitas akademika Fakultas Sains dan Teknologi (FST).

---

## 🎓 Cakupan 8 Program Studi FST
1. **TI** - Teknik Informatika (*Informatics Engineering*)
2. **SI** - Sistem Informasi (*Information Systems*)
3. **MTK** - Matematika (*Mathematics*)
4. **BIO** - Biologi (*Biology*)
5. **KIM** - Kimia (*Chemistry*)
6. **AGR** - Agribisnis (*Agribusiness*)
7. **FIS** - Fisika (*Physics*)
8. **TBG** - Teknik Pertambangan (*Mining Engineering*)

---

## 📚 5 Kategori Dokumen Akademik
* **Jurnal**: Artikel ilmiah publikasi berkala.
* **Skripsi**: Karya ilmiah tugas akhir mahasiswa jenjang sarjana (S1).
* **Penelitian**: Laporan riset dosen dan kelompok peneliti FST.
* **Artikel**: Artikel prosiding ilmiah dan opini akademis.
* **Laporan**: Laporan proyek akhir dan kerja praktik industri.

---

## ✅ Matriks Pemenuhan Spesifikasi Teknis

### A. Fitur Utama (Bobot Wajib)
- [x] **Login dan Register Pengguna** (`login.php`, `register.php`, enkripsi BCrypt)
- [x] **Upload Dokumen PDF ke Server** (`upload.php`, sanitasi nama berkas, batas 25MB)
- [x] **CRUD Data Dokumen Akademik** (Create, Read, Update di `edit-document.php`, Delete di `delete-document.php`)
- [x] **Pencarian Multikriteria** (Judul, Penulis, Tahun, Kata Kunci, Abstrak di `browse.php`)
- [x] **Pengelompokan Kategori** (5 Kategori dokumen)
- [x] **Pengelompokan Program Studi FST** (8 Program studi FST)
- [x] **In-Browser PDF Preview** (Pembaca PDF tertanam langsung di peramban pada `document-detail.php` dan `document-view.php`)
- [x] **Pengelolaan Hak Akses Pengguna** (Role `admin` dan `user` di `admin-users.php` dan `admin-docs.php`)
- [x] **Language Switcher** (Dukungan dwibahasa ID 🇮🇩 / EN 🇬🇧 berbasis session di `config/lang.php`)

### B. Fitur Tambahan (Bonus Nilai Maksimal)
- [x] **Dashboard Statistik Visual** (Grafik batang per kategori & grafik donat per prodi menggunakan **Chart.js** di `dashboard.php`)
- [x] **Unduh Berkas PDF** (Proksi unduhan aman dilengkapi *download counter* di `download.php`)
- [x] **Bookmark / Favorit** (Simpan dokumen favorit via AJAX toggle satu klik di `bookmark.php` dan `bookmarks.php`)
- [x] **Rating & Komentar** (Nilai bintang 1-5 dan kolom diskusi pembaca di `rating.php`)
- [x] **Pagination** (Penomoran halaman katalog responsif mempertahankan filter aktif di `browse.php`)
- [x] **Riwayat Akses Dokumen** (Log pencatatan otomatis karya ilmiah yang pernah dibaca pengguna di `history.php`)
- [x] **Generator Sitasi Akademik** (Modal otomatis format APA 7th, IEEE, dan BibTeX)

---

## 🚀 Panduan Menjalankan Aplikasi

### Opsi 1: Menggunakan XAMPP (Sangat Direkomendasikan)
1. Salin folder `digital_repository_fst` ke direktori:
   ```
   C:\xampp\htdocs\digital_repository_fst
   ```
2. Jalankan **Apache** dan **MySQL** melalui **XAMPP Control Panel**.
3. Buka peramban dan akses:
   ```
   http://localhost/digital_repository_fst/
   ```
4. *(Opsional)* Jika ingin mengimpor database manual, buka phpMyAdmin (`http://localhost/phpmyadmin`), buat database `repository_fst`, lalu impor berkas `database/schema.sql`. (Sistem juga memiliki fitur pembuat basis data otomatis).

### Opsi 2: Menggunakan PHP Built-in Server
1. Buka terminal di dalam folder proyek:
   ```bash
   cd digital_repository_fst
   php -S localhost:8000
   ```
2. Akses melalui peramban: `http://localhost:8000`

---

## 🔑 Akun Pengujian Bawaan (Default Login)
* **Administrator**:
  * Username: `admin`
  * Password: `admin123`
* **Pengguna (Dosen)**:
  * Username: `ahmad_fauzi`
  * Password: `admin123`
* **Pengguna (Mahasiswa)**:
  * Username: `siti_mhs`
  * Password: `admin123`

*(Tersedia tombol pintas "Pilih Akun Demo" di halaman login untuk kemudahan evaluasi penguji).*

---

## 📄 Luaran Dokumen Modul Tutorial (Bobot 50%)
Dokumentasi lengkap perancangan dan modul pembuatan aplikasi tersedia pada folder `docs/`:
1. **Format DOCX**: [`docs/Modul_Tutorial_Digital_Repository_FST.docx`](docs/Modul_Tutorial_Digital_Repository_FST.docx)
2. **Format PDF**: [`docs/Modul_Tutorial_Digital_Repository_FST.pdf`](docs/Modul_Tutorial_Digital_Repository_FST.pdf)
3. **Format HTML**: [`docs/Modul_Tutorial_Digital_Repository_FST.html`](docs/Modul_Tutorial_Digital_Repository_FST.html)
