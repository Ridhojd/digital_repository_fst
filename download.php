<?php
/**
 * Secure PDF File Downloader with Counter
 * Kompatibel dengan PHP 5.3, PHP 7.x, dan PHP 8.x
 */

require_once dirname(__FILE__) . '/config/config.php';
require_once dirname(__FILE__) . '/config/database.php';

$docId = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
if ($docId <= 0) {
    redirect('browse.php');
}

$db = getDB();
$stmt = $db->prepare("SELECT * FROM documents WHERE id = ?");
$stmt->execute(array($docId));
$doc = $stmt->fetch();

if (!$doc) {
    die("Dokumen tidak ditemukan.");
}

$filePath = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $doc['file_path']);

if (!file_exists($filePath)) {
    require_once dirname(__FILE__) . '/includes/pdf_helper.php';
    ensure_sample_pdf($filePath, $doc['title']);
}

// Increment downloads counter
$db->prepare("UPDATE documents SET downloads_count = downloads_count + 1 WHERE id = ?")->execute(array($docId));

// Send headers to download file
header('Content-Description: File Transfer');
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . basename($doc['original_filename']) . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($filePath));
readfile($filePath);
exit;
