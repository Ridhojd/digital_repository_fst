-- ============================================================
-- DATABASE SCHEMA: DIGITAL REPOSITORY FAKULTAS SAINS DAN TEKNOLOGI (FST)
-- Proyek Akhir Pemrograman Berbasis Platform
-- ============================================================

CREATE DATABASE IF NOT EXISTS `repository_fst` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `repository_fst`;

-- 1. Tabel Program Studi FST
CREATE TABLE IF NOT EXISTS `study_programs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(20) NOT NULL UNIQUE,
    `name_id` VARCHAR(100) NOT NULL,
    `name_en` VARCHAR(100) NOT NULL,
    `color` VARCHAR(30) DEFAULT 'blue',
    `icon` VARCHAR(50) DEFAULT 'book',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Tabel Kategori Dokumen
CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `slug` VARCHAR(50) NOT NULL UNIQUE,
    `name_id` VARCHAR(50) NOT NULL,
    `name_en` VARCHAR(50) NOT NULL,
    `description` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Tabel Pengguna (Users)
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'user') DEFAULT 'user',
    `study_program_id` INT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_user_study_program` FOREIGN KEY (`study_program_id`) REFERENCES `study_programs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Tabel Dokumen Akademik
CREATE TABLE IF NOT EXISTS `documents` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `authors` VARCHAR(255) NOT NULL,
    `year` INT NOT NULL,
    `abstract` TEXT NOT NULL,
    `keywords` VARCHAR(255) DEFAULT '',
    `category_id` INT NOT NULL,
    `study_program_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `file_path` VARCHAR(255) NOT NULL,
    `file_size` INT DEFAULT 0,
    `original_filename` VARCHAR(255) NOT NULL,
    `views_count` INT DEFAULT 0,
    `downloads_count` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_doc_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_doc_study_program` FOREIGN KEY (`study_program_id`) REFERENCES `study_programs` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_doc_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Tabel Bookmark Dokumen Favorit
CREATE TABLE IF NOT EXISTS `bookmarks` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `document_id` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_user_doc` (`user_id`, `document_id`),
    CONSTRAINT `fk_bookmark_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_bookmark_doc` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Tabel Rating dan Komentar / Ulasan
CREATE TABLE IF NOT EXISTS `ratings_reviews` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `document_id` INT NOT NULL,
    `rating` TINYINT NOT NULL CHECK (`rating` BETWEEN 1 AND 5),
    `comment` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_review_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_review_doc` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Tabel Riwayat Akses Dokumen (Access / Reading History)
CREATE TABLE IF NOT EXISTS `document_history` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `document_id` INT NOT NULL,
    `accessed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_history_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_history_doc` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- SEEDER DATA AWAL
-- ============================================================

-- Program Studi FST
INSERT INTO `study_programs` (`id`, `code`, `name_id`, `name_en`, `color`, `icon`) VALUES
(1, 'TI', 'Teknik Informatika', 'Informatics Engineering', 'indigo', 'cpu'),
(2, 'SI', 'Sistem Informasi', 'Information Systems', 'blue', 'database'),
(3, 'MTK', 'Matematika', 'Mathematics', 'emerald', 'calculator'),
(4, 'BIO', 'Biologi', 'Biology', 'green', 'leaf'),
(5, 'KIM', 'Kimia', 'Chemistry', 'purple', 'flask-conical'),
(6, 'AGR', 'Agribisnis', 'Agribusiness', 'amber', 'sprout'),
(7, 'FIS', 'Fisika', 'Physics', 'cyan', 'atom'),
(8, 'TBG', 'Teknik Pertambangan', 'Mining Engineering', 'orange', 'pickaxe')
ON DUPLICATE KEY UPDATE `code`=`code`;

-- Kategori Dokumen Akademik
INSERT INTO `categories` (`id`, `slug`, `name_id`, `name_en`, `description`) VALUES
(1, 'jurnal', 'Jurnal', 'Journal', 'Artikel ilmiah yang dipublikasikan dalam jurnal berkala.'),
(2, 'skripsi', 'Skripsi', 'Undergraduate Thesis', 'Karya ilmiah mahasiswa sarjana untuk menyelesaikan studi S1.'),
(3, 'penelitian', 'Penelitian', 'Research Paper', 'Laporan hasil penelitian dosen dan kelompok riset FST.'),
(4, 'artikel', 'Artikel', 'Scientific Article', 'Artikel ilmiah, prosiding konferensi, dan opini akademis.'),
(5, 'laporan', 'Laporan', 'Project Report', 'Laporan tugas akhir, kerja praktik, dan proyek berbasis industri.')
ON DUPLICATE KEY UPDATE `slug`=`slug`;

-- Akun Pengguna Awal:
-- Password default: "admin123" dan "user123" (menggunakan password_hash BCRYPT standar)
-- hash admin123: $2y$10$w0/e3mE4q6Y4K1Jg1a.5yeqZ/x/aV2rB9R7o1zR0hFj2JmKjYvDSe
-- hash user123: $2y$10$WqT5.jO4yA4m0iQ7eN8l1eB4W1dO4sV0dZ4gN7uM2wR8jK4mP2vTu
INSERT INTO `users` (`id`, `name`, `email`, `username`, `password`, `role`, `study_program_id`) VALUES
(1, 'Administrator FST', 'admin@fst.ac.id', 'admin', '$2y$10$tZz/4B686oX8K09cZ9R9.ecXn/gKx/EshqV63397KkJxYF5OvdF6y', 'admin', 1),
(2, 'Ahmad Fauzi, M.Kom', 'ahmad.fauzi@fst.ac.id', 'ahmad_fauzi', '$2y$10$tZz/4B686oX8K09cZ9R9.ecXn/gKx/EshqV63397KkJxYF5OvdF6y', 'user', 1),
(3, 'Siti Nurhaliza', 'siti.nurhaliza@mhs.fst.ac.id', 'siti_mhs', '$2y$10$tZz/4B686oX8K09cZ9R9.ecXn/gKx/EshqV63397KkJxYF5OvdF6y', 'user', 2)
ON DUPLICATE KEY UPDATE `username`=`username`;

-- Dokumen Akademik Contoh
INSERT INTO `documents` (`id`, `title`, `authors`, `year`, `abstract`, `keywords`, `category_id`, `study_program_id`, `user_id`, `file_path`, `file_size`, `original_filename`, `views_count`, `downloads_count`) VALUES
(1, 'Implementasi Deep Learning untuk Deteksi Penyakit Daun Padi Menggunakan Arsitektur MobileNetV2', 'Ahmad Fauzi, Rizky Pratama', 2024, 'Penelitian ini bertujuan untuk mengklasifikasi jenis penyakit pada daun tanaman padi secara otomatis dengan memanfaatkan model Convolutional Neural Network (CNN) berbasis arsitektur MobileNetV2. Model dilatih dengan 3.500 citra daun padi dan berhasil mencapai akurasi pengujian sebesar 96.4%. Sistem ini dapat diintegrasikan pada aplikasi mobile untuk membantu petani mendeteksi penyakit secara dini.', 'Deep Learning, CNN, MobileNetV2, Deteksi Penyakit Padi, FST', 1, 1, 2, 'uploads/documents/sample_ti_jurnal.pdf', 524288, 'Jurnal_TI_Deep_Learning_Padi.pdf', 142, 38),

(2, 'Perancangan Sistem Informasi Manajemen Rantai Pasok Hasil Pertanian Berbasis Web di Wilayah FST Agro', 'Siti Nurhaliza, Budi Santoso', 2023, 'Skripsi ini membahas perancangan arsitektur sistem informasi manajemen rantai pasok (Supply Chain Management) komoditas hortikultura berbasis web. Metodologi yang digunakan adalah Agile Scrum dengan pemodelan UML. Sistem memfasilitasi pelacakan distribusi dari petani lokal ke distributor dengan transparansi harga dan ketersediaan stok.', 'Sistem Informasi, Supply Chain Management, Web, Pertanian, UML', 2, 2, 3, 'uploads/documents/sample_si_skripsi.pdf', 1048576, 'Skripsi_SI_Supply_Chain.pdf', 95, 21),

(3, 'Pemodelan Matematika Penyebaran Polutan Udara di Kawasan Industri Menggunakan Persamaan Diferensial Parsial', 'Dr. Hendra Wijaya, Dian Lestari', 2024, 'Makalah penelitian ini mengembangkan model matematika dua dimensi difusi-adveksi untuk menganalisis laju dispersi partikel polutan PM2.5 di sekitar kawasan industri. Solusi numerik diselesaikan dengan metode beda hingga (finite difference method) dan divalidasi dengan data pemantauan sensor udara lapangan.', 'Pemodelan Matematika, Adveksi-Difusi, Polutan Udara, Metode Beda Hingga', 3, 3, 1, 'uploads/documents/sample_mtk_penelitian.pdf', 786432, 'Penelitian_MTK_Dispersi_Polutan.pdf', 64, 15),

(4, 'Analisis Keanekaragaman Mikroorganisme Endofit pada Tanaman Mangrove Kawasan Pesisir', 'Nurul Hidayah, Prof. Bambang Sutrisno', 2023, 'Artikel ilmiah ini mengkaji isolasi dan karakterisasi bakteri serta jamur endofit dari jaringan akar dan daun mangrove Avicennia marina. Pengujian dilakukan untuk mengetahui potensi isolat dalam menghasilkan senyawa antibakteri terhadap Staphylococcus aureus dan Escherichia coli.', 'Biologi Pesisir, Endofit, Mangrove, Avicennia marina, Antibakteri', 4, 4, 1, 'uploads/documents/sample_bio_artikel.pdf', 614400, 'Artikel_BIO_Endofit_Mangrove.pdf', 83, 19),

(5, 'Sintesis dan Karakterisasi Nanopartikel Perak Menggunakan Bioreduktor Ekstrak Daun Kelor (Moringa oleifera)', 'Dr. Rina Kusuma, Wahyu Nugroho', 2024, 'Laporan penelitian ini menyajikan sintesis hijau (green synthesis) nanopartikel perak (AgNPs) dengan memanfaatkan ekstrak daun kelor sebagai agen pereduksi ramah lingkungan. Pembentukan AgNPs dikonfirmasi melalui spektrofotometri UV-Vis pada puncak serapan 420 nm dan analisis FTIR.', 'Sintesis Hijau, Nanopartikel Perak, Moringa oleifera, Nanoteknologi Kimia', 5, 5, 1, 'uploads/documents/sample_kimia_laporan.pdf', 458752, 'Laporan_KIMIA_Nanopartikel_Kelor.pdf', 52, 12),

(6, 'Optimasi Stabilitas Lereng Tambang Terbuka Batubara Menggunakan Metode Keseimbangan Batas Bishop', 'Ir. Dedi Kurniawan, ST., MT.', 2023, 'Laporan kajian geoteknik ini mengevaluasi faktor keamanan lereng tunggal dan lereng keseluruhan pada pit tambang batubara dengan pendekatan limit equilibrium Bishop. Hasil simulasi memberikan rekomendasi geometri lereng yang aman terhadap risiko longsoran selama musim penghujan.', 'Teknik Pertambangan, Kestabilan Lereng, Bishop Method, Geoteknik, Batubara', 5, 8, 1, 'uploads/documents/sample_tambang_laporan.pdf', 921600, 'Laporan_Geoteknik_Tambang_Batubara.pdf', 110, 45)
ON DUPLICATE KEY UPDATE `title`=`title`;

-- Bookmark Contoh
INSERT INTO `bookmarks` (`user_id`, `document_id`) VALUES
(2, 1),
(2, 2),
(3, 1)
ON DUPLICATE KEY UPDATE `user_id`=`user_id`;

-- Rating dan Review Contoh
INSERT INTO `ratings_reviews` (`user_id`, `document_id`, `rating`, `comment`) VALUES
(2, 1, 5, 'Penelitian yang sangat komprehensif! Penjelasan arsitektur MobileNetV2 dan preprocessing dataset sangat jelas.'),
(3, 1, 5, 'Sangat bermanfaat sebagai referensi tugas akhir saya di bidang pengolahan citra.'),
(2, 2, 4, 'Desain sistem rantai pasok yang bagus, sangat aplikatif untuk petani lokal.'),
(1, 6, 5, 'Kajian geoteknik yang detail dengan analisis faktor keamanan yang presisi.')
ON DUPLICATE KEY UPDATE `rating`=`rating`;
