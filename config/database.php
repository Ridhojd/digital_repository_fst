<?php
/**
 * Database Connection & Initialization
 * Mendukung MySQL (XAMPP Default) dengan fallback otomatis ke SQLite.
 * Modern PHP 8.x Architecture
 */

require_once __DIR__ . '/config.php';

class Database {
    private static $instance = null;
    private $pdo;
    private $driver = 'mysql';

    private function __construct() {
        $mysqlHost = '127.0.0.1';
        $mysqlPort = '3306';
        $mysqlDb   = 'repository_fst';
        $mysqlUser = 'root';
        $mysqlPass = ''; // Default XAMPP

        try {
            $dsn = "mysql:host={$mysqlHost};port={$mysqlPort};charset=utf8mb4";
            $opt = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_TIMEOUT            => 2,
            ];
            $conn = new PDO($dsn, $mysqlUser, $mysqlPass, $opt);

            $conn->exec("CREATE DATABASE IF NOT EXISTS `{$mysqlDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $conn->exec("USE `{$mysqlDb}`");
            $this->pdo = $conn;
            $this->driver = 'mysql';

            $check = $this->pdo->query("SHOW TABLES LIKE 'documents'");
            if ($check->rowCount() == 0) {
                $this->initMySQLSchema();
            }

        } catch (Exception $e) {
            $sqlitePath = ROOT_PATH . '/database/repository.sqlite';
            $isNew = !file_exists($sqlitePath);
            
            $this->pdo = new PDO("sqlite:" . $sqlitePath, null, null, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            $this->driver = 'sqlite';

            if ($isNew || filesize($sqlitePath) == 0) {
                $this->initSQLiteSchema();
            }
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->pdo;
    }

    public function getDriver() {
        return $this->driver;
    }

    private function initMySQLSchema() {
        $schemaFile = ROOT_PATH . '/database/schema.sql';
        if (file_exists($schemaFile)) {
            $sql = file_get_contents($schemaFile);
            $this->pdo->exec($sql);
        }
    }

    private function initSQLiteSchema() {
        $sql = "
        CREATE TABLE IF NOT EXISTS study_programs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            code TEXT NOT NULL UNIQUE,
            name_id TEXT NOT NULL,
            name_en TEXT NOT NULL,
            color TEXT DEFAULT 'blue',
            icon TEXT DEFAULT 'book',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            slug TEXT NOT NULL UNIQUE,
            name_id TEXT NOT NULL,
            name_en TEXT NOT NULL,
            description TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            username TEXT NOT NULL UNIQUE,
            password TEXT NOT NULL,
            role TEXT DEFAULT 'user',
            study_program_id INTEGER,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (study_program_id) REFERENCES study_programs(id) ON DELETE SET NULL
        );

        CREATE TABLE IF NOT EXISTS documents (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            authors TEXT NOT NULL,
            year INTEGER NOT NULL,
            abstract TEXT NOT NULL,
            keywords TEXT DEFAULT '',
            category_id INTEGER NOT NULL,
            study_program_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            file_path TEXT NOT NULL,
            file_size INTEGER DEFAULT 0,
            original_filename TEXT NOT NULL,
            views_count INTEGER DEFAULT 0,
            downloads_count INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
            FOREIGN KEY (study_program_id) REFERENCES study_programs(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS bookmarks (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            document_id INTEGER NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(user_id, document_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS ratings_reviews (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            document_id INTEGER NOT NULL,
            rating INTEGER NOT NULL,
            comment TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS document_history (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            document_id INTEGER NOT NULL,
            accessed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE
        );
        ";
        $this->pdo->exec($sql);

        $seeders = "
        INSERT OR IGNORE INTO study_programs (id, code, name_id, name_en, color, icon) VALUES
        (1, 'TI', 'Teknik Informatika', 'Informatics Engineering', 'indigo', 'cpu'),
        (2, 'SI', 'Sistem Informasi', 'Information Systems', 'blue', 'database'),
        (3, 'MTK', 'Matematika', 'Mathematics', 'emerald', 'calculator'),
        (4, 'BIO', 'Biologi', 'Biology', 'green', 'leaf'),
        (5, 'KIM', 'Kimia', 'Chemistry', 'purple', 'flask-conical'),
        (6, 'AGR', 'Agribisnis', 'Agribusiness', 'amber', 'sprout'),
        (7, 'FIS', 'Fisika', 'Physics', 'cyan', 'atom'),
        (8, 'TBG', 'Teknik Pertambangan', 'Mining Engineering', 'orange', 'pickaxe');

        INSERT OR IGNORE INTO categories (id, slug, name_id, name_en, description) VALUES
        (1, 'jurnal', 'Jurnal', 'Journal', 'Artikel ilmiah yang dipublikasikan dalam jurnal berkala.'),
        (2, 'skripsi', 'Skripsi', 'Undergraduate Thesis', 'Karya ilmiah mahasiswa sarjana untuk menyelesaikan studi S1.'),
        (3, 'penelitian', 'Penelitian', 'Research Paper', 'Laporan hasil penelitian dosen dan kelompok riset FST.'),
        (4, 'artikel', 'Artikel', 'Scientific Article', 'Artikel ilmiah, prosiding konferensi, dan opini akademis.'),
        (5, 'laporan', 'Laporan', 'Project Report', 'Laporan tugas akhir, kerja praktik, dan proyek berbasis industri.');

        INSERT OR IGNORE INTO users (id, name, email, username, password, role, study_program_id) VALUES
        (1, 'Administrator FST', 'admin@fst.ac.id', 'admin', '$2y$10$tZz/4B686oX8K09cZ9R9.ecXn/gKx/EshqV63397KkJxYF5OvdF6y', 'admin', 1),
        (2, 'Ahmad Fauzi, M.Kom', 'ahmad.fauzi@fst.ac.id', 'ahmad_fauzi', '$2y$10$tZz/4B686oX8K09cZ9R9.ecXn/gKx/EshqV63397KkJxYF5OvdF6y', 'user', 1),
        (3, 'Siti Nurhaliza', 'siti.nurhaliza@mhs.fst.ac.id', 'siti_mhs', '$2y$10$tZz/4B686oX8K09cZ9R9.ecXn/gKx/EshqV63397KkJxYF5OvdF6y', 'user', 2);

        INSERT OR IGNORE INTO documents (id, title, authors, year, abstract, keywords, category_id, study_program_id, user_id, file_path, file_size, original_filename, views_count, downloads_count) VALUES
        (1, 'Implementasi Deep Learning untuk Deteksi Penyakit Daun Padi Menggunakan Arsitektur MobileNetV2', 'Ahmad Fauzi, Rizky Pratama', 2024, 'Penelitian ini bertujuan untuk mengklasifikasi jenis penyakit pada daun tanaman padi secara otomatis dengan memanfaatkan model Convolutional Neural Network (CNN) berbasis arsitektur MobileNetV2. Model dilatih dengan 3.500 citra daun padi dan berhasil mencapai akurasi pengujian sebesar 96.4%. Sistem ini dapat diintegrasikan pada aplikasi mobile untuk membantu petani mendeteksi penyakit secara dini.', 'Deep Learning, CNN, MobileNetV2, Deteksi Penyakit Padi, FST', 1, 1, 2, 'uploads/documents/sample_ti_jurnal.pdf', 524288, 'Jurnal_TI_Deep_Learning_Padi.pdf', 142, 38),
        (2, 'Perancangan Sistem Informasi Manajemen Rantai Pasok Hasil Pertanian Berbasis Web di Wilayah FST Agro', 'Siti Nurhaliza, Budi Santoso', 2023, 'Skripsi ini membahas perancangan arsitektur sistem informasi manajemen rantai pasok (Supply Chain Management) komoditas hortikultura berbasis web. Metodologi yang digunakan adalah Agile Scrum dengan pemodelan UML. Sistem memfasilitasi pelacakan distribusi dari petani lokal ke distributor dengan transparansi harga dan ketersediaan stok.', 'Sistem Informasi, Supply Chain Management, Web, Pertanian, UML', 2, 2, 3, 'uploads/documents/sample_si_skripsi.pdf', 1048576, 'Skripsi_SI_Supply_Chain.pdf', 95, 21),
        (3, 'Pemodelan Matematika Penyebaran Polutan Udara di Kawasan Industri Menggunakan Persamaan Diferensial Parsial', 'Dr. Hendra Wijaya, Dian Lestari', 2024, 'Makalah penelitian ini mengembangkan model matematika dua dimensi difusi-adveksi untuk menganalisis laju dispersi partikel polutan PM2.5 di sekitar kawasan industri. Solusi numerik diselesaikan dengan metode beda hingga (finite difference method) dan divalidasi dengan data pemantauan sensor udara lapangan.', 'Pemodelan Matematika, Adveksi-Difusi, Polutan Udara, Metode Beda Hingga', 3, 3, 1, 'uploads/documents/sample_mtk_penelitian.pdf', 786432, 'Penelitian_MTK_Dispersi_Polutan.pdf', 64, 15),
        (4, 'Analisis Keanekaragaman Mikroorganisme Endofit pada Tanaman Mangrove Kawasan Pesisir', 'Nurul Hidayah, Prof. Bambang Sutrisno', 2023, 'Artikel ilmiah ini mengkaji isolasi dan karakterisasi bakteri serta jamur endofit dari jaringan akar dan daun mangrove Avicennia marina. Pengujian dilakukan untuk mengetahui potensi isolat dalam menghasilkan senyawa antibakteri terhadap Staphylococcus aureus dan Escherichia coli.', 'Biologi Pesisir, Endofit, Mangrove, Avicennia marina, Antibakteri', 4, 4, 1, 'uploads/documents/sample_bio_artikel.pdf', 614400, 'Artikel_BIO_Endofit_Mangrove.pdf', 83, 19),
        (5, 'Sintesis dan Karakterisasi Nanopartikel Perak Menggunakan Bioreduktor Ekstrak Daun Kelor (Moringa oleifera)', 'Dr. Rina Kusuma, Wahyu Nugroho', 2024, 'Laporan penelitian ini menyajikan sintesis hijau (green synthesis) nanopartikel perak (AgNPs) dengan memanfaatkan ekstrak daun kelor sebagai agen pereduksi ramah lingkungan. Pembentukan AgNPs dikonfirmasi melalui spektrofotometri UV-Vis pada puncak serapan 420 nm dan analisis FTIR.', 'Sintesis Hijau, Nanopartikel Perak, Moringa oleifera, Nanoteknologi Kimia', 5, 5, 1, 'uploads/documents/sample_kimia_laporan.pdf', 458752, 'Laporan_KIMIA_Nanopartikel_Kelor.pdf', 52, 12),
        (6, 'Optimasi Stabilitas Lereng Tambang Terbuka Batubara Menggunakan Metode Keseimbangan Batas Bishop', 'Ir. Dedi Kurniawan, ST., MT.', 2023, 'Laporan kajian geoteknik ini mengevaluasi faktor keamanan lereng tunggal dan lereng keseluruhan pada pit tambang batubara dengan pendekatan limit equilibrium Bishop. Hasil simulasi memberikan rekomendasi geometri lereng yang aman terhadap risiko longsoran selama musim penghujan.', 'Teknik Pertambangan, Kestabilan Lereng, Bishop Method, Geoteknik, Batubara', 5, 8, 1, 'uploads/documents/sample_tambang_laporan.pdf', 921600, 'Laporan_Geoteknik_Tambang_Batubara.pdf', 110, 45);

        INSERT OR IGNORE INTO bookmarks (user_id, document_id) VALUES (2, 1), (2, 2), (3, 1);

        INSERT OR IGNORE INTO ratings_reviews (user_id, document_id, rating, comment) VALUES
        (2, 1, 5, 'Penelitian yang sangat komprehensif! Penjelasan arsitektur MobileNetV2 dan preprocessing dataset sangat jelas.'),
        (3, 1, 5, 'Sangat bermanfaat sebagai referensi tugas akhir saya di bidang pengolahan citra.'),
        (2, 2, 4, 'Desain sistem rantai pasok yang bagus, sangat aplikatif untuk petani lokal.'),
        (1, 6, 5, 'Kajian geoteknik yang detail dengan analisis faktor keamanan yang presisi.');
        ";
        $this->pdo->exec($seeders);
    }
}

function getDB() {
    return Database::getInstance()->getConnection();
}
