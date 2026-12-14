<?php
/**
 * Delete Dokumen Akademik (Delete)
 * Fitur Utama 4.a.c
 * Kompatibel dengan PHP 5.3, PHP 7.x, dan PHP 8.x
 */

require_once dirname(__FILE__) . '/config/config.php';
require_once dirname(__FILE__) . '/config/database.php';
require_once dirname(__FILE__) . '/includes/auth.php';

require_login();
$currentUser = current_user();
$docId = (int)(isset($_GET['id']) ? $_GET['id'] : 0);

if ($docId <= 0) {
    redirect('browse.php');
}

$db = getDB();
$stmt = $db->prepare("SELECT * FROM documents WHERE id = ?");
$stmt->execute(array($docId));
$doc = $stmt->fetch();

if (!$doc) {
    set_flash('error', 'Dokumen tidak ditemukan.');
    redirect('browse.php');
}

// Authorization check: Admin or Document owner
if (!is_admin() && $currentUser['id'] != $doc['user_id']) {
    set_flash('error', __('alert_permission_denied'));
    redirect('document-detail.php?id=' . $docId);
}

// Delete physical PDF file
$physicalPath = ROOT_PATH . '/' . $doc['file_path'];
if (file_exists($physicalPath) && is_file($physicalPath)) {
    @unlink($physicalPath);
}

// Delete record (cascading deletes bookmarks, ratings, history)
$deleteStmt = $db->prepare("DELETE FROM documents WHERE id = ?");
$deleteStmt->execute(array($docId));

set_flash('success', __('alert_delete_success'));
redirect('browse.php');
