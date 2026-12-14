<?php
/**
 * Lightweight Pure PHP PDF Generator for Sample Documents
 */

function generate_minimal_pdf($title, $author = 'Civitas Akademika FST', $category = 'Karya Ilmiah') {
    $title = htmlspecialchars_decode($title, ENT_QUOTES);
    $author = htmlspecialchars_decode($author, ENT_QUOTES);
    
    // PDF content stream
    $stream = "BT /F1 18 Tf 50 750 Td (" . addcslashes("DIGITAL REPOSITORY FAKULTAS SAINS DAN TEKNOLOGI", "()") . ") Tj ET\n";
    $stream .= "BT /F1 14 Tf 50 710 Td (" . addcslashes("Kategori: " . $category, "()") . ") Tj ET\n";
    $stream .= "BT /F1 12 Tf 50 670 Td (" . addcslashes("Judul: " . substr($title, 0, 70), "()") . ") Tj ET\n";
    if (strlen($title) > 70) {
        $stream .= "BT /F1 12 Tf 50 650 Td (" . addcslashes(substr($title, 70, 70), "()") . ") Tj ET\n";
    }
    $stream .= "BT /F1 11 Tf 50 610 Td (" . addcslashes("Penulis: " . $author, "()") . ") Tj ET\n";
    $stream .= "BT /F1 10 Tf 50 550 Td (Dokumen ini merupakan publikasi ilmiah resmi terdaftar pada Digital Repository FST.) Tj ET\n";
    $stream .= "BT /F1 10 Tf 50 530 Td (Format berkas: Portable Document Format (PDF) - Terverifikasi oleh Fakultas Sains dan Teknologi.) Tj ET\n";
    $stream .= "BT /F1 9 Tf 50 100 Td (Hak Cipta (c) Fakultas Sains dan Teknologi. Dilindungi Undang-Undang.) Tj ET\n";
    
    $len = strlen($stream);

    $pdf = "%PDF-1.4\n";
    $pdf .= "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n";
    $pdf .= "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n";
    $pdf .= "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n";
    $pdf .= "4 0 obj << /Length {$len} >> stream\n{$stream}\nendstream\nendobj\n";
    $pdf .= "5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n";
    $pdf .= "xref\n0 6\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n0000000244 00000 n \n0000000" . sprintf("%03d", 300 + $len) . " 00000 n \n";
    $pdf .= "trailer << /Size 6 /Root 1 0 R >>\nstartxref\n" . (380 + $len) . "\n%%EOF";

    return $pdf;
}

function ensure_sample_pdf($filePath, $title = 'Dokumen Akademik FST') {
    $dir = dirname($filePath);
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    if (!file_exists($filePath)) {
        $pdfContent = generate_minimal_pdf($title);
        file_put_contents($filePath, $pdfContent);
    }
}
