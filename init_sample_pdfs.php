<?php
/**
 * CLI Tool to generate initial sample PDF documents
 * Kompatibel dengan PHP 5.3, PHP 7.x, dan PHP 8.x
 */

require_once dirname(__FILE__) . '/config/config.php';
require_once dirname(__FILE__) . '/includes/pdf_helper.php';

$sampleDocs = array(
    'uploads/documents/sample_ti_jurnal.pdf' => array(
        'title' => 'Implementasi Deep Learning untuk Deteksi Penyakit Daun Padi Menggunakan Arsitektur MobileNetV2',
        'authors' => 'Ahmad Fauzi, Rizky Pratama',
        'category' => 'Jurnal Ilmiah Komputer & Informatika'
    ),
    'uploads/documents/sample_si_skripsi.pdf' => array(
        'title' => 'Perancangan Sistem Informasi Manajemen Rantai Pasok Hasil Pertanian Berbasis Web',
        'authors' => 'Siti Nurhaliza, Budi Santoso',
        'category' => 'Skripsi Sarjana Sistem Informasi'
    ),
    'uploads/documents/sample_mtk_penelitian.pdf' => array(
        'title' => 'Pemodelan Matematika Penyebaran Polutan Udara di Kawasan Industri',
        'authors' => 'Dr. Hendra Wijaya, Dian Lestari',
        'category' => 'Laporan Penelitian Matematika Terapan'
    ),
    'uploads/documents/sample_bio_artikel.pdf' => array(
        'title' => 'Analisis Keanekaragaman Mikroorganisme Endofit pada Tanaman Mangrove',
        'authors' => 'Nurul Hidayah, Prof. Bambang Sutrisno',
        'category' => 'Artikel Ilmiah Biologi Konservasi'
    ),
    'uploads/documents/sample_kimia_laporan.pdf' => array(
        'title' => 'Sintesis dan Karakterisasi Nanopartikel Perak Menggunakan Bioreduktor Ekstrak Daun Kelor',
        'authors' => 'Dr. Rina Kusuma, Wahyu Nugroho',
        'category' => 'Laporan Riset Nanoteknologi Kimia'
    ),
    'uploads/documents/sample_tambang_laporan.pdf' => array(
        'title' => 'Optimasi Stabilitas Lereng Tambang Terbuka Batubara Menggunakan Metode Bishop',
        'authors' => 'Ir. Dedi Kurniawan, ST., MT.',
        'category' => 'Laporan Kajian Geoteknik Pertambangan'
    )
);

foreach ($sampleDocs as $relPath => $info) {
    $fullPath = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
    $dir = dirname($fullPath);
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    $pdf = generate_minimal_pdf($info['title'], $info['authors'], $info['category']);
    file_put_contents($fullPath, $pdf);
    echo "Generated: " . $relPath . "\n";
}

echo "All sample PDF documents successfully generated!\n";
