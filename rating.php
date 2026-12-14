<?php
/**
 * Rating & Review Submission Handler
 * Fitur Tambahan 4.b.d
 * Kompatibel dengan PHP 5.3, PHP 7.x, dan PHP 8.x
 */

require_once dirname(__FILE__) . '/config/config.php';
require_once dirname(__FILE__) . '/config/database.php';
require_once dirname(__FILE__) . '/includes/auth.php';

require_login();

$user = current_user();
$docId = (int)(isset($_POST['document_id']) ? $_POST['document_id'] : 0);
$rating = (int)(isset($_POST['rating']) ? $_POST['rating'] : 5);
$comment = isset($_POST['comment']) ? sanitize($_POST['comment']) : '';

if ($docId <= 0 || $rating < 1 || $rating > 5) {
    set_flash('error', 'Data ulasan tidak valid.');
    redirect('browse.php');
}

$db = getDB();

// Check if review already exists
$check = $db->prepare("SELECT id FROM ratings_reviews WHERE user_id = ? AND document_id = ?");
$check->execute(array($user['id'], $docId));
$existing = $check->fetch();

if ($existing) {
    $update = $db->prepare("UPDATE ratings_reviews SET rating = ?, comment = ?, created_at = CURRENT_TIMESTAMP WHERE id = ?");
    $update->execute(array($rating, $comment, $existing['id']));
    set_flash('success', 'Ulasan dan rating Anda berhasil diperbarui!');
} else {
    $insert = $db->prepare("INSERT INTO ratings_reviews (user_id, document_id, rating, comment) VALUES (?, ?, ?, ?)");
    $insert->execute(array($user['id'], $docId, $rating, $comment));
    set_flash('success', 'Terima kasih atas ulasan dan rating Anda!');
}

redirect('document-detail.php?id=' . $docId);
