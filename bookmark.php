<?php
/**
 * Bookmark Toggle Endpoint (AJAX / POST)
 * Fitur Tambahan 4.b.c
 * Kompatibel dengan PHP 5.3, PHP 7.x, dan PHP 8.x
 */

require_once dirname(__FILE__) . '/config/config.php';
require_once dirname(__FILE__) . '/config/database.php';
require_once dirname(__FILE__) . '/includes/auth.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(array('status' => 'unauthorized', 'message' => 'Silakan masuk terlebih dahulu.'));
    exit;
}

$user = current_user();
$docId = (int)(isset($_POST['document_id']) ? $_POST['document_id'] : 0);

if ($docId <= 0) {
    echo json_encode(array('status' => 'error', 'message' => 'ID dokumen tidak valid.'));
    exit;
}

$db = getDB();

// Check if already bookmarked
$check = $db->prepare("SELECT id FROM bookmarks WHERE user_id = ? AND document_id = ?");
$check->execute(array($user['id'], $docId));
$existing = $check->fetch();

if ($existing) {
    // Remove bookmark
    $db->prepare("DELETE FROM bookmarks WHERE id = ?")->execute(array($existing['id']));
    echo json_encode(array('status' => 'success', 'bookmarked' => false, 'message' => 'Dokumen dihapus dari favorit.'));
} else {
    // Add bookmark
    $db->prepare("INSERT INTO bookmarks (user_id, document_id) VALUES (?, ?)")->execute(array($user['id'], $docId));
    echo json_encode(array('status' => 'success', 'bookmarked' => true, 'message' => 'Dokumen berhasil disimpan ke favorit!'));
}
exit;
