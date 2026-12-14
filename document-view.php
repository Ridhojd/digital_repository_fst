<?php
/**
 * Fullscreen In-Browser PDF Reader
 * Digital Repository Fakultas Sains dan Teknologi (FST)
 * Kompatibel dengan PHP 5.3, PHP 7.x, dan PHP 8.x
 */

require_once dirname(__FILE__) . '/config/config.php';
require_once dirname(__FILE__) . '/config/database.php';
require_once dirname(__FILE__) . '/config/lang.php';
require_once dirname(__FILE__) . '/includes/auth.php';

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

// Log history & increment views if accessed
$db->prepare("UPDATE documents SET views_count = views_count + 1 WHERE id = ?")->execute(array($docId));
$user = current_user();
if ($user) {
    $histCheck = $db->prepare("SELECT id FROM document_history WHERE user_id = ? AND document_id = ?");
    $histCheck->execute(array($user['id'], $docId));
    $h = $histCheck->fetch();
    if ($h) {
        $db->prepare("UPDATE document_history SET accessed_at = CURRENT_TIMESTAMP WHERE id = ?")->execute(array($h['id']));
    } else {
        $db->prepare("INSERT INTO document_history (user_id, document_id) VALUES (?, ?)")->execute(array($user['id'], $docId));
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-900">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($doc['title']); ?> - PDF Reader | REPO-FST</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="h-full flex flex-col overflow-hidden text-slate-100">

    <header class="h-14 bg-slate-950 border-b border-slate-800 px-4 flex items-center justify-between flex-shrink-0 z-20">
        <div class="flex items-center space-x-3 overflow-hidden">
            <a href="<?php echo url('document-detail.php?id=' . $doc['id']); ?>" class="p-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white transition flex items-center space-x-1 text-xs">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span class="hidden sm:inline">Kembali</span>
            </a>
            <div class="truncate">
                <h1 class="text-xs sm:text-sm font-bold text-white truncate"><?php echo htmlspecialchars($doc['title']); ?></h1>
                <p class="text-[10px] text-slate-400 truncate"><?php echo htmlspecialchars($doc['authors']); ?> (<?php echo $doc['year']; ?>)</p>
            </div>
        </div>

        <div class="flex items-center space-x-2 flex-shrink-0">
            <a href="<?php echo url('download.php?id=' . $doc['id']); ?>" class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition inline-flex items-center space-x-1">
                <i data-lucide="download" class="w-3.5 h-3.5"></i>
                <span class="hidden sm:inline">Unduh PDF</span>
            </a>
            <button onclick="window.close()" class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition" title="Tutup">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
    </header>

    <main class="flex-grow bg-slate-900 relative">
        <iframe src="<?php echo url($doc['file_path']); ?>#toolbar=1" class="w-full h-full border-0">
            <div class="p-8 text-center text-white">
                <p>Browser tidak mendukung pemutar PDF langsung.</p>
                <a href="<?php echo url('download.php?id=' . $doc['id']); ?>" class="text-blue-400 underline">Unduh Dokumen di sini</a>
            </div>
        </iframe>
    </main>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
