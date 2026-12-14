<?php
/**
 * Detail Dokumen Akademik, PDF In-Browser Preview & Interaksi Pengguna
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
$currentUser = current_user();

// Fetch document details
$stmt = $db->prepare("
    SELECT d.*, c.name_id AS category_name_id, c.name_en AS category_name_en, c.slug AS category_slug,
           sp.code AS prodi_code, sp.name_id AS prodi_name_id, sp.name_en AS prodi_name_en,
           u.name AS uploader_name, u.email AS uploader_email, u.role AS uploader_role
    FROM documents d
    JOIN categories c ON d.category_id = c.id
    JOIN study_programs sp ON d.study_program_id = sp.id
    JOIN users u ON d.user_id = u.id
    WHERE d.id = ?
");
$stmt->execute(array($docId));
$doc = $stmt->fetch();

if (!$doc) {
    set_flash('error', 'Dokumen akademik tidak ditemukan.');
    redirect('browse.php');
}

$pageTitle = $doc['title'];
require_once dirname(__FILE__) . '/includes/header.php';

// Increment View Count & Log Reading History (Bonus Feature: Riwayat Akses)
$db->prepare("UPDATE documents SET views_count = views_count + 1 WHERE id = ?")->execute(array($docId));
if ($currentUser) {
    $histCheck = $db->prepare("SELECT id FROM document_history WHERE user_id = ? AND document_id = ?");
    $histCheck->execute(array($currentUser['id'], $docId));
    $histRow = $histCheck->fetch();
    if ($histRow) {
        $db->prepare("UPDATE document_history SET accessed_at = CURRENT_TIMESTAMP WHERE id = ?")->execute(array($histRow['id']));
    } else {
        $db->prepare("INSERT INTO document_history (user_id, document_id) VALUES (?, ?)")->execute(array($currentUser['id'], $docId));
    }
}

// Fetch Reviews & Ratings (Bonus Feature)
$reviewsStmt = $db->prepare("
    SELECT r.*, u.name AS user_name, u.role AS user_role 
    FROM ratings_reviews r
    JOIN users u ON r.user_id = u.id
    WHERE r.document_id = ?
    ORDER BY r.id DESC
");
$reviewsStmt->execute(array($docId));
$reviews = $reviewsStmt->fetchAll();

$avgRating = 0;
$totalReviews = count($reviews);
if ($totalReviews > 0) {
    $sum = 0;
    foreach ($reviews as $rev) {
        $sum += $rev['rating'];
    }
    $avgRating = round($sum / $totalReviews, 1);
}

// Check if current user already submitted a review
$userReview = null;
if ($currentUser) {
    $myRevStmt = $db->prepare("SELECT * FROM ratings_reviews WHERE user_id = ? AND document_id = ?");
    $myRevStmt->execute(array($currentUser['id'], $docId));
    $userReview = $myRevStmt->fetch();
}

// Check if bookmarked
$isBookmarked = false;
if ($currentUser) {
    $bmStmt = $db->prepare("SELECT id FROM bookmarks WHERE user_id = ? AND document_id = ?");
    $bmStmt->execute(array($currentUser['id'], $docId));
    $isBookmarked = (bool)$bmStmt->fetch();
}

// Fetch 3 Related Documents from same prodi
$relatedStmt = $db->prepare("
    SELECT d.id, d.title, d.year, d.authors, c.name_id AS cat_name
    FROM documents d
    JOIN categories c ON d.category_id = c.id
    WHERE d.study_program_id = ? AND d.id != ?
    ORDER BY d.id DESC
    LIMIT 3
");
$relatedStmt->execute(array($doc['study_program_id'], $docId));
$relatedDocs = $relatedStmt->fetchAll();

// Rights to edit/delete: Admin OR Document Uploader
$canManage = $currentUser && ($currentUser['role'] === 'admin' || $currentUser['id'] == $doc['user_id']);
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    
    <!-- Breadcrumb -->
    <nav class="flex items-center space-x-2 text-xs text-slate-500 mb-6">
        <a href="<?php echo url('index.php'); ?>" class="hover:text-blue-600 transition flex items-center">
            <i data-lucide="home" class="w-3.5 h-3.5 mr-1"></i>
            <span><?php echo __('nav_home'); ?></span>
        </a>
        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-400"></i>
        <a href="<?php echo url('browse.php'); ?>" class="hover:text-blue-600 transition"><?php echo __('nav_browse'); ?></a>
        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-400"></i>
        <a href="<?php echo url('browse.php?category=' . $doc['category_id']); ?>" class="hover:text-blue-600 transition">
            <?php echo htmlspecialchars($currentLang === 'en' ? $doc['category_name_en'] : $doc['category_name_id']); ?>
        </a>
        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-400"></i>
        <span class="text-slate-800 font-semibold truncate max-w-xs"><?php echo htmlspecialchars($doc['title']); ?></span>
    </nav>

    <!-- Main Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Left 2 Cols: Main Content & PDF Preview -->
        <div class="lg:col-span-2 space-y-8">
            
            <!-- Document Header Box -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
                <div class="flex flex-wrap items-center gap-2 mb-4">
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700">
                        <?php echo htmlspecialchars($currentLang === 'en' ? $doc['category_name_en'] : $doc['category_name_id']); ?>
                    </span>
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700">
                        Prodi: <?php echo htmlspecialchars($doc['prodi_code']); ?> - <?php echo htmlspecialchars($currentLang === 'en' ? $doc['prodi_name_en'] : $doc['prodi_name_id']); ?>
                    </span>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 flex items-center">
                        <i data-lucide="calendar" class="w-3.5 h-3.5 mr-1"></i>
                        <?php echo htmlspecialchars($doc['year']); ?>
                    </span>
                </div>

                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-snug mb-4">
                    <?php echo htmlspecialchars($doc['title']); ?>
                </h1>

                <div class="flex flex-wrap items-center gap-y-2 gap-x-6 text-xs text-slate-500 pb-6 border-b border-slate-100">
                    <div class="flex items-center text-slate-800 font-semibold">
                        <i data-lucide="users" class="w-4 h-4 mr-1.5 text-blue-600"></i>
                        <span><?php echo htmlspecialchars($doc['authors']); ?></span>
                    </div>
                    <div class="flex items-center">
                        <i data-lucide="upload" class="w-3.5 h-3.5 mr-1 text-slate-400"></i>
                        <span>Diunggah oleh <?php echo htmlspecialchars($doc['uploader_name']); ?></span>
                    </div>
                    <div class="flex items-center">
                        <i data-lucide="clock" class="w-3.5 h-3.5 mr-1 text-slate-400"></i>
                        <span><?php echo date('d M Y', strtotime($doc['created_at'])); ?></span>
                    </div>
                </div>

                <div class="pt-6 space-y-2">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400"><?php echo __('doc_abstract'); ?></h3>
                    <div class="text-sm text-slate-700 leading-relaxed text-justify space-y-3 font-normal">
                        <?php echo nl2br(htmlspecialchars($doc['abstract'])); ?>
                    </div>
                </div>

                <?php if (!empty($doc['keywords'])): ?>
                    <div class="pt-6 border-t border-slate-100 mt-6">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2"><?php echo __('doc_keywords'); ?></h4>
                        <div class="flex flex-wrap gap-1.5">
                            <?php foreach (explode(',', $doc['keywords']) as $kw): ?>
                                <a href="<?php echo url('browse.php?q=' . urlencode(trim($kw))); ?>" class="px-3 py-1 rounded-lg bg-slate-50 hover:bg-blue-50 text-xs font-medium text-slate-600 hover:text-blue-700 border border-slate-200 transition">
                                    #<?php echo htmlspecialchars(trim($kw)); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- IN-BROWSER PDF PREVIEW SECTION -->
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
                <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <i data-lucide="file-text" class="w-5 h-5 text-rose-400"></i>
                        <span class="font-bold text-sm">Pembaca Dokumen PDF Terintegrasi</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <a href="<?php echo url('document-view.php?id=' . $doc['id']); ?>" target="_blank" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-slate-200 transition inline-flex items-center space-x-1">
                            <i data-lucide="maximize" class="w-3.5 h-3.5"></i>
                            <span><?php echo __('fullscreen'); ?></span>
                        </a>
                        <a href="<?php echo url('download.php?id=' . $doc['id']); ?>" class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-xs font-semibold text-white transition inline-flex items-center space-x-1">
                            <i data-lucide="download" class="w-3.5 h-3.5"></i>
                            <span>Unduh PDF</span>
                        </a>
                    </div>
                </div>

                <div class="w-full bg-slate-800 relative" style="height: 650px;">
                    <iframe src="<?php echo url($doc['file_path']); ?>#toolbar=1&navpanes=0" class="w-full h-full border-0" title="<?php echo htmlspecialchars($doc['title']); ?>">
                        <div class="p-8 text-center text-white">
                            <p class="mb-4">Browser Anda tidak mendukung preview PDF langsung.</p>
                            <a href="<?php echo url('download.php?id=' . $doc['id']); ?>" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm">Unduh File PDF</a>
                        </div>
                    </iframe>
                </div>
                
                <div class="p-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-xs text-slate-500">
                    <div class="flex items-center space-x-1">
                        <i data-lucide="info" class="w-4 h-4 text-slate-400"></i>
                        <span>File Name: <strong class="text-slate-700"><?php echo htmlspecialchars($doc['original_filename']); ?></strong> (<?php echo format_bytes($doc['file_size'], 2); ?>)</span>
                    </div>
                    <span>Dukungan PDF Reader Browser v1.0</span>
                </div>
            </div>

            <!-- RATING & REVIEW SECTION -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm space-y-6">
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900"><?php echo __('reviews_title'); ?></h3>
                        <p class="text-xs text-slate-500">Tanggapan dan ulasan dari pembaca dokumen ini</p>
                    </div>
                    <div class="flex items-center space-x-3 bg-amber-50 px-4 py-2 rounded-xl border border-amber-200">
                        <div class="text-2xl font-black text-amber-700"><?php echo $avgRating > 0 ? $avgRating : '-'; ?></div>
                        <div>
                            <div class="flex text-amber-500 text-xs">
                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                    <i data-lucide="star" class="w-3.5 h-3.5 <?php echo $s <= round($avgRating) ? 'fill-amber-400 text-amber-400' : 'text-slate-300'; ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="text-[10px] text-amber-800 font-semibold"><?php echo $totalReviews; ?> ulasan</span>
                        </div>
                    </div>
                </div>

                <?php if ($currentUser): ?>
                    <form action="<?php echo url('rating.php'); ?>" method="POST" class="bg-slate-50 p-5 rounded-2xl border border-slate-200 space-y-4">
                        <input type="hidden" name="document_id" value="<?php echo $doc['id']; ?>">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700"><?php echo $userReview ? 'Ubah Ulasan Anda' : __('write_review'); ?></h4>
                        
                        <div>
                            <label class="block text-xs text-slate-600 mb-1 font-medium"><?php echo __('rate_doc'); ?></label>
                            <div class="flex items-center space-x-4">
                                <?php for ($r = 5; $r >= 1; $r--): ?>
                                    <label class="flex items-center space-x-1 cursor-pointer">
                                        <input type="radio" name="rating" value="<?php echo $r; ?>" <?php echo ($userReview && $userReview['rating'] == $r) || (!$userReview && $r == 5) ? 'checked' : ''; ?> class="text-blue-600 focus:ring-blue-500">
                                        <span class="text-xs font-bold text-slate-700 flex items-center">
                                            <?php echo $r; ?> <i data-lucide="star" class="w-3.5 h-3.5 text-amber-400 fill-amber-400 inline ml-0.5"></i>
                                        </span>
                                    </label>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs text-slate-600 mb-1 font-medium">Komentar / Ulasan</label>
                            <textarea name="comment" rows="3" placeholder="<?php echo __('comment_placeholder'); ?>" class="w-full text-xs sm:text-sm p-3 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition"><?php echo htmlspecialchars(isset($userReview['comment']) ? $userReview['comment'] : ''); ?></textarea>
                        </div>

                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs shadow-sm transition">
                            <?php echo __('btn_submit_review'); ?>
                        </button>
                    </form>
                <?php else: ?>
                    <div class="p-4 rounded-xl bg-blue-50 border border-blue-100 flex items-center justify-between text-xs text-blue-900">
                        <span>Ingin memberikan rating atau komentar pada dokumen ini?</span>
                        <?php $req = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : ''; ?>
                        <a href="<?php echo url('login.php?redirect=' . urlencode($req)); ?>" class="font-bold underline">
                            Masuk untuk Mengulas
                        </a>
                    </div>
                <?php endif; ?>

                <!-- Review Items List -->
                <div class="space-y-4 pt-2">
                    <?php if (empty($reviews)): ?>
                        <p class="text-xs text-slate-400 italic text-center py-4"><?php echo __('no_reviews_yet'); ?></p>
                    <?php else: ?>
                        <?php foreach ($reviews as $rev): ?>
                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-100 flex items-start space-x-3">
                                <div class="w-8 h-8 rounded-full bg-slate-200 text-slate-700 font-bold text-xs flex items-center justify-center flex-shrink-0">
                                    <?php echo strtoupper(substr($rev['user_name'], 0, 1)); ?>
                                </div>
                                <div class="flex-grow">
                                    <div class="flex items-center justify-between mb-1">
                                        <div class="flex items-center space-x-2">
                                            <span class="text-xs font-bold text-slate-800"><?php echo htmlspecialchars($rev['user_name']); ?></span>
                                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-slate-200 text-slate-600 uppercase font-bold"><?php echo htmlspecialchars($rev['user_role']); ?></span>
                                        </div>
                                        <div class="flex text-amber-400 text-xs">
                                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                                <i data-lucide="star" class="w-3 h-3 <?php echo $s <= $rev['rating'] ? 'fill-amber-400 text-amber-400' : 'text-slate-300'; ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <p class="text-xs text-slate-600 leading-relaxed"><?php echo nl2br(htmlspecialchars($rev['comment'])); ?></p>
                                    <div class="text-[10px] text-slate-400 mt-2"><?php echo date('d M Y, H:i', strtotime($rev['created_at'])); ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

            </div>

        </div>

        <!-- Right 1 Col: Metadata Card, Download, Citation, Management -->
        <div class="space-y-6">
            
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-3">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Aksi Dokumen</h3>

                <a href="<?php echo url('download.php?id=' . $doc['id']); ?>" class="w-full py-3 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm shadow-md hover:shadow-lg transition flex items-center justify-center space-x-2">
                    <i data-lucide="download" class="w-4 h-4"></i>
                    <span><?php echo __('btn_download_pdf'); ?></span>
                </a>

                <button onclick="toggleBookmark(<?php echo $doc['id']; ?>, this)" class="w-full py-2.5 px-4 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 <?php echo $isBookmarked ? 'text-amber-600 fill-amber-500 font-bold border-amber-300' : 'text-slate-700 font-medium'; ?> text-sm shadow-sm transition flex items-center justify-center space-x-2">
                    <i data-lucide="bookmark" class="w-4 h-4 <?php echo $isBookmarked ? 'fill-amber-500 text-amber-500' : ''; ?>"></i>
                    <span><?php echo $isBookmarked ? __('btn_bookmarked') : __('btn_bookmark'); ?></span>
                </button>

                <button onclick="showCitationModal('<?php echo htmlspecialchars(addslashes($doc['title'])); ?>', '<?php echo htmlspecialchars(addslashes($doc['authors'])); ?>', <?php echo $doc['year']; ?>, '<?php echo htmlspecialchars(addslashes($doc['category_name_id'])); ?>', '<?php echo url('document-detail.php?id=' . $doc['id']); ?>')" class="w-full py-2.5 px-4 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-medium text-sm shadow-sm transition flex items-center justify-center space-x-2">
                    <i data-lucide="quote" class="w-4 h-4 text-blue-600"></i>
                    <span><?php echo __('btn_cite'); ?></span>
                </button>

                <?php if ($canManage): ?>
                    <div class="pt-3 border-t border-slate-100 flex items-center gap-2">
                        <a href="<?php echo url('edit-document.php?id=' . $doc['id']); ?>" class="flex-1 py-2 px-3 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-bold text-center transition flex items-center justify-center space-x-1">
                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                            <span><?php echo __('btn_edit'); ?></span>
                        </a>
                        <a href="<?php echo url('delete-document.php?id=' . $doc['id']); ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus dokumen ini secara permanen dari repositori?')" class="flex-1 py-2 px-3 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-800 text-xs font-bold text-center transition flex items-center justify-center space-x-1">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            <span><?php echo __('btn_delete'); ?></span>
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Metadata Details Table -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Informasi Berkas</h3>
                
                <div class="divide-y divide-slate-100 text-xs">
                    <div class="py-2.5 flex justify-between">
                        <span class="text-slate-500"><?php echo __('doc_category'); ?></span>
                        <span class="font-bold text-slate-800"><?php echo htmlspecialchars($currentLang === 'en' ? $doc['category_name_en'] : $doc['category_name_id']); ?></span>
                    </div>
                    <div class="py-2.5 flex justify-between">
                        <span class="text-slate-500">Program Studi</span>
                        <span class="font-bold text-slate-800"><?php echo htmlspecialchars($doc['prodi_code']); ?></span>
                    </div>
                    <div class="py-2.5 flex justify-between">
                        <span class="text-slate-500"><?php echo __('doc_year'); ?></span>
                        <span class="font-bold text-slate-800"><?php echo htmlspecialchars($doc['year']); ?></span>
                    </div>
                    <div class="py-2.5 flex justify-between">
                        <span class="text-slate-500"><?php echo __('doc_file_size'); ?></span>
                        <span class="font-bold text-slate-800"><?php echo format_bytes($doc['file_size'], 2); ?></span>
                    </div>
                    <div class="py-2.5 flex justify-between">
                        <span class="text-slate-500">Total Dibaca</span>
                        <span class="font-bold text-emerald-700"><?php echo number_format($doc['views_count']); ?> kali</span>
                    </div>
                    <div class="py-2.5 flex justify-between">
                        <span class="text-slate-500">Total Diunduh</span>
                        <span class="font-bold text-blue-700"><?php echo number_format($doc['downloads_count']); ?> kali</span>
                    </div>
                    <div class="py-2.5 flex justify-between">
                        <span class="text-slate-500">Format Dokumen</span>
                        <span class="font-bold text-rose-600">PDF Document</span>
                    </div>
                </div>
            </div>

            <!-- Related Documents Card -->
            <?php if (!empty($relatedDocs)): ?>
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Dokumen Terkait Prodi</h3>
                    <div class="space-y-3">
                        <?php foreach ($relatedDocs as $rel): ?>
                            <a href="<?php echo url('document-detail.php?id=' . $rel['id']); ?>" class="block p-3 rounded-xl bg-slate-50 hover:bg-blue-50 border border-slate-100 transition group">
                                <span class="text-[10px] font-bold text-blue-600 uppercase"><?php echo htmlspecialchars($rel['cat_name']); ?> • <?php echo $rel['year']; ?></span>
                                <h4 class="text-xs font-bold text-slate-800 group-hover:text-blue-700 line-clamp-2 mt-0.5 leading-snug">
                                    <?php echo htmlspecialchars($rel['title']); ?>
                                </h4>
                                <p class="text-[11px] text-slate-500 truncate mt-1"><?php echo htmlspecialchars($rel['authors']); ?></p>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>

    </div>

</div>

<?php require_once dirname(__FILE__) . '/includes/footer.php'; ?>
