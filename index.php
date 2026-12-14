<?php
/**
 * Beranda / Home Page
 * Digital Repository Fakultas Sains dan Teknologi (FST)
 * Kompatibel dengan PHP 5.3, PHP 7.x, dan PHP 8.x
 */

$pageTitle = 'Beranda';
require_once dirname(__FILE__) . '/includes/header.php';

$db = getDB();

// Fetch summary metrics
$totalDocs = $db->query("SELECT COUNT(*) FROM documents")->fetchColumn();
$viewsCol = $db->query("SELECT SUM(views_count) FROM documents")->fetchColumn();
$totalViews = $viewsCol ? $viewsCol : 0;
$dlCol = $db->query("SELECT SUM(downloads_count) FROM documents")->fetchColumn();
$totalDownloads = $dlCol ? $dlCol : 0;
$totalProdis = $db->query("SELECT COUNT(*) FROM study_programs")->fetchColumn();

// Fetch 8 FST Study Programs with document counts
$prodiStatsQuery = $db->query("
    SELECT sp.*, COUNT(d.id) AS doc_count 
    FROM study_programs sp
    LEFT JOIN documents d ON sp.id = d.study_program_id
    GROUP BY sp.id
    ORDER BY sp.id ASC
");
$prodiStats = $prodiStatsQuery->fetchAll();

// Fetch 5 Categories with document counts
$categoryStatsQuery = $db->query("
    SELECT c.*, COUNT(d.id) AS doc_count 
    FROM categories c
    LEFT JOIN documents d ON c.id = d.category_id
    GROUP BY c.id
    ORDER BY c.id ASC
");
$categoryStats = $categoryStatsQuery->fetchAll();

// Fetch Latest 6 Documents
$latestDocsQuery = $db->query("
    SELECT d.*, c.name_id AS category_name_id, c.name_en AS category_name_en,
           sp.code AS prodi_code, sp.name_id AS prodi_name_id, sp.name_en AS prodi_name_en,
           (SELECT AVG(rating) FROM ratings_reviews WHERE document_id = d.id) AS avg_rating,
           (SELECT COUNT(*) FROM ratings_reviews WHERE document_id = d.id) AS total_reviews
    FROM documents d
    JOIN categories c ON d.category_id = c.id
    JOIN study_programs sp ON d.study_program_id = sp.id
    ORDER BY d.id DESC
    LIMIT 6
");
$latestDocs = $latestDocsQuery->fetchAll();

// Check user bookmarks if logged in
$userBookmarks = array();
if ($currentUser) {
    $bmStmt = $db->prepare("SELECT document_id FROM bookmarks WHERE user_id = ?");
    $bmStmt->execute(array($currentUser['id']));
    $userBookmarks = $bmStmt->fetchAll(PDO::FETCH_COLUMN);
}
?>

<!-- Hero Section with Advanced Search -->
<section class="hero-gradient text-white py-16 md:py-24 relative overflow-hidden">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 text-center">
        
        <!-- Faculty Pill -->
        <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-blue-500/20 border border-blue-400/30 text-blue-200 text-xs font-semibold uppercase tracking-wider mb-6">
            <i data-lucide="sparkles" class="w-3.5 h-3.5 text-blue-300"></i>
            <span>Portal Repositori Akademik FST</span>
        </div>

        <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight leading-tight text-white mb-4">
            Akses Publikasi Ilmiah & Dokumen Akademik
        </h1>
        <p class="text-base sm:text-lg text-slate-300 max-w-2xl mx-auto mb-8 font-light">
            <?php echo __('app_tagline'); ?>. Temukan ribuan jurnal, skripsi, tesis, dan laporan penelitian terkini.
        </p>

        <!-- Big Search Form -->
        <form action="<?php echo url('browse.php'); ?>" method="GET" class="max-w-3xl mx-auto">
            <div class="bg-white p-2 rounded-2xl shadow-2xl flex flex-col sm:flex-row items-center gap-2 border border-slate-100">
                <div class="flex items-center flex-grow w-full px-3 text-slate-500">
                    <i data-lucide="search" class="w-5 h-5 text-slate-400 mr-2 flex-shrink-0"></i>
                    <input type="text" name="q" placeholder="<?php echo __('search_placeholder'); ?>" class="w-full py-2.5 text-sm sm:text-base text-slate-800 placeholder-slate-400 focus:outline-none">
                </div>
                
                <div class="w-full sm:w-44 border-t sm:border-t-0 sm:border-l border-slate-200 px-2 py-1">
                    <select name="category" class="w-full text-xs sm:text-sm text-slate-600 bg-transparent focus:outline-none cursor-pointer">
                        <option value=""><?php echo __('filter_all'); ?> <?php echo __('nav_categories'); ?></option>
                        <?php foreach ($categoryStats as $c): ?>
                            <option value="<?php echo $c['id']; ?>">
                                <?php echo htmlspecialchars($currentLang === 'en' ? $c['name_en'] : $c['name_id']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="w-full sm:w-auto px-6 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm shadow-md hover:shadow-lg transition flex items-center justify-center space-x-2 flex-shrink-0">
                    <i data-lucide="search" class="w-4 h-4"></i>
                    <span><?php echo __('search_btn'); ?></span>
                </button>
            </div>
        </form>

        <!-- Quick Tags -->
        <div class="mt-4 flex flex-wrap items-center justify-center gap-2 text-xs text-slate-300">
            <span class="text-slate-400">Kata kunci populer:</span>
            <a href="<?php echo url('browse.php?q=Deep+Learning'); ?>" class="hover:text-white underline decoration-dotted">Deep Learning</a>
            <span>•</span>
            <a href="<?php echo url('browse.php?q=Sistem+Informasi'); ?>" class="hover:text-white underline decoration-dotted">Sistem Informasi</a>
            <span>•</span>
            <a href="<?php echo url('browse.php?q=Geoteknik'); ?>" class="hover:text-white underline decoration-dotted">Geoteknik Tambang</a>
            <span>•</span>
            <a href="<?php echo url('browse.php?q=Nanopartikel'); ?>" class="hover:text-white underline decoration-dotted">Nanopartikel</a>
        </div>
    </div>
</section>

<!-- Stats Metrics Ribbon -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 relative z-20">
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 bg-white rounded-2xl p-6 shadow-xl border border-slate-100">
        
        <div class="flex items-center space-x-4 p-2">
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                <i data-lucide="files" class="w-6 h-6"></i>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-900"><?php echo number_format($totalDocs); ?></div>
                <div class="text-xs font-medium text-slate-500"><?php echo __('stats_total_docs'); ?></div>
            </div>
        </div>

        <div class="flex items-center space-x-4 p-2">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i data-lucide="eye" class="w-6 h-6"></i>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-900"><?php echo number_format($totalViews); ?></div>
                <div class="text-xs font-medium text-slate-500"><?php echo __('stats_total_views'); ?></div>
            </div>
        </div>

        <div class="flex items-center space-x-4 p-2">
            <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0">
                <i data-lucide="download" class="w-6 h-6"></i>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-900"><?php echo number_format($totalDownloads); ?></div>
                <div class="text-xs font-medium text-slate-500"><?php echo __('stats_total_downloads'); ?></div>
            </div>
        </div>

        <div class="flex items-center space-x-4 p-2">
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                <i data-lucide="graduation-cap" class="w-6 h-6"></i>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-900"><?php echo number_format($totalProdis); ?></div>
                <div class="text-xs font-medium text-slate-500">Program Studi FST</div>
            </div>
        </div>

    </div>
</section>

<!-- Program Studi FST Section -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 pb-8">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-8">
        <div>
            <h2 class="text-2xl font-black text-slate-900 tracking-tight">Dokumen Berdasarkan Program Studi FST</h2>
            <p class="text-sm text-slate-500 mt-1">Eksplorasi karya ilmiah dari 8 departemen & program studi sains teknologi</p>
        </div>
        <a href="<?php echo url('browse.php'); ?>" class="mt-3 sm:mt-0 inline-flex items-center space-x-1 text-sm font-bold text-blue-600 hover:text-blue-700 transition">
            <span><?php echo __('nav_browse'); ?></span>
            <i data-lucide="arrow-right" class="w-4 h-4"></i>
        </a>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
        <?php foreach ($prodiStats as $p): ?>
            <a href="<?php echo url('browse.php?prodi=' . $p['id']); ?>" class="group p-5 bg-white rounded-2xl border border-slate-200/80 hover:border-blue-500 hover:shadow-lg transition-all duration-200 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="px-2.5 py-1 text-xs font-bold rounded-lg bg-blue-50 text-blue-700 group-hover:bg-blue-600 group-hover:text-white transition">
                            <?php echo htmlspecialchars($p['code']); ?>
                        </span>
                        <i data-lucide="arrow-up-right" class="w-4 h-4 text-slate-300 group-hover:text-blue-600 transition"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-sm leading-snug group-hover:text-blue-600 transition">
                        <?php echo htmlspecialchars($currentLang === 'en' ? $p['name_en'] : $p['name_id']); ?>
                    </h3>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-400">
                    <span>Arsip Dokumen</span>
                    <span class="font-bold text-slate-700"><?php echo number_format($p['doc_count']); ?> berkas</span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- Categories Section -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-6">
        <h2 class="text-2xl font-black text-slate-900 tracking-tight">Kategori Dokumen Akademik</h2>
        <p class="text-sm text-slate-500 mt-1">Klasifikasi standar publikasi ilmiah perguruan tinggi</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-5 gap-4">
        <?php 
            $catIcons = array(
                'jurnal' => 'book-open',
                'skripsi' => 'award',
                'penelitian' => 'microscope',
                'artikel' => 'newspaper',
                'laporan' => 'file-check'
            );
            foreach ($categoryStats as $c): 
                $icon = isset($catIcons[$c['slug']]) ? $catIcons[$c['slug']] : 'file-text';
        ?>
            <a href="<?php echo url('browse.php?category=' . $c['id']); ?>" class="group p-5 bg-gradient-to-b from-white to-slate-50/50 rounded-2xl border border-slate-200 hover:border-indigo-400 hover:shadow-md transition text-center">
                <div class="w-12 h-12 mx-auto rounded-2xl bg-indigo-50 text-indigo-600 group-hover:bg-indigo-600 group-hover:text-white transition flex items-center justify-center mb-3">
                    <i data-lucide="<?php echo $icon; ?>" class="w-6 h-6"></i>
                </div>
                <h4 class="font-bold text-slate-800 text-sm group-hover:text-indigo-600 transition">
                    <?php echo htmlspecialchars($currentLang === 'en' ? $c['name_en'] : $c['name_id']); ?>
                </h4>
                <p class="text-xs text-slate-400 mt-1"><?php echo number_format($c['doc_count']); ?> <?php echo __('documents'); ?></p>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- Latest Documents Showcase -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-8">
        <div>
            <h2 class="text-2xl font-black text-slate-900 tracking-tight"><?php echo __('recent_uploads'); ?></h2>
            <p class="text-sm text-slate-500 mt-1">Publikasi terbaru yang baru ditambahkan ke dalam repositori</p>
        </div>
        <a href="<?php echo url('browse.php'); ?>" class="mt-3 sm:mt-0 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-bold rounded-xl transition inline-flex items-center space-x-1">
            <span>Lihat Semua Dokumen</span>
            <i data-lucide="chevron-right" class="w-4 h-4"></i>
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($latestDocs as $doc): 
            $isBookmarked = in_array($doc['id'], $userBookmarks);
            $avgRating = $doc['avg_rating'] ? round($doc['avg_rating'], 1) : null;
        ?>
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col justify-between overflow-hidden group">
                <div class="p-6">
                    <!-- Badges Row -->
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700">
                            <?php echo htmlspecialchars($currentLang === 'en' ? $doc['category_name_en'] : $doc['category_name_id']); ?>
                        </span>
                        <div class="flex items-center space-x-1">
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-slate-100 text-slate-600">
                                <?php echo htmlspecialchars($doc['prodi_code']); ?>
                            </span>
                            <span class="text-xs text-slate-400 font-medium">
                                <?php echo htmlspecialchars($doc['year']); ?>
                            </span>
                        </div>
                    </div>

                    <!-- Title -->
                    <h3 class="font-bold text-slate-900 text-base leading-snug group-hover:text-blue-600 transition mb-2">
                        <a href="<?php echo url('document-detail.php?id=' . $doc['id']); ?>">
                            <?php echo htmlspecialchars($doc['title']); ?>
                        </a>
                    </h3>

                    <!-- Authors -->
                    <p class="text-xs font-medium text-slate-500 flex items-center mb-3">
                        <i data-lucide="user" class="w-3.5 h-3.5 mr-1 text-slate-400 flex-shrink-0"></i>
                        <span class="truncate"><?php echo htmlspecialchars($doc['authors']); ?></span>
                    </p>

                    <!-- Abstract preview -->
                    <p class="text-xs text-slate-600 line-clamp-3 leading-relaxed mb-4">
                        <?php echo htmlspecialchars($doc['abstract']); ?>
                    </p>

                    <!-- Rating and Stats -->
                    <div class="flex items-center justify-between text-xs text-slate-400 pt-2 border-t border-slate-100">
                        <div class="flex items-center space-x-1">
                            <i data-lucide="star" class="w-3.5 h-3.5 <?php echo $avgRating ? 'text-amber-400 fill-amber-400' : 'text-slate-300'; ?>"></i>
                            <span class="font-bold text-slate-700"><?php echo $avgRating ? $avgRating : 'Baru'; ?></span>
                            <?php if ($doc['total_reviews'] > 0): ?>
                                <span class="text-[10px] text-slate-400">(<?php echo $doc['total_reviews']; ?>)</span>
                            <?php endif; ?>
                        </div>
                        <div class="flex items-center space-x-3">
                            <span title="Dilihat"><i data-lucide="eye" class="w-3 h-3 inline mr-0.5"></i><?php echo $doc['views_count']; ?></span>
                            <span title="Diunduh"><i data-lucide="download" class="w-3 h-3 inline mr-0.5"></i><?php echo $doc['downloads_count']; ?></span>
                        </div>
                    </div>
                </div>

                <!-- Card Actions Bottom -->
                <div class="px-6 py-3 bg-slate-50/80 border-t border-slate-100 flex items-center justify-between">
                    <div class="flex items-center space-x-1">
                        <button onclick="openPdfModal('<?php echo url($doc['file_path']); ?>', '<?php echo htmlspecialchars(addslashes($doc['title'])); ?>')" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:text-blue-600 hover:border-blue-400 shadow-sm transition inline-flex items-center space-x-1" title="Baca PDF Langsung">
                            <i data-lucide="book-open" class="w-3.5 h-3.5 text-blue-600"></i>
                            <span>Baca</span>
                        </button>

                        <a href="<?php echo url('download.php?id=' . $doc['id']); ?>" class="p-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:text-emerald-600 hover:border-emerald-400 shadow-sm transition inline-flex items-center" title="Unduh File PDF">
                            <i data-lucide="download" class="w-3.5 h-3.5"></i>
                        </a>

                        <button onclick="toggleBookmark(<?php echo $doc['id']; ?>, this)" class="p-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 <?php echo $isBookmarked ? 'text-amber-500 fill-amber-500' : 'text-slate-400'; ?> hover:border-amber-400 shadow-sm transition" title="Simpan ke Favorit">
                            <i data-lucide="bookmark" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>

                    <a href="<?php echo url('document-detail.php?id=' . $doc['id']); ?>" class="text-xs font-bold text-blue-600 hover:text-blue-800 transition inline-flex items-center space-x-0.5">
                        <span>Detail</span>
                        <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Call to Action Banner -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="bg-gradient-to-r from-blue-700 to-indigo-800 rounded-3xl p-8 sm:p-12 text-white shadow-xl flex flex-col md:flex-row items-center justify-between gap-6">
        <div class="space-y-2 text-center md:text-left">
            <h3 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Apakah Anda Civitas Akademika FST?</h3>
            <p class="text-blue-100 text-sm sm:text-base max-w-xl">
                Unggah hasil riset, skripsi, artikel jurnal, atau laporan proyek akhir Anda sekarang untuk memperluas akses referensi ilmiah kampus.
            </p>
        </div>
        <div class="flex flex-wrap items-center justify-center gap-3">
            <a href="<?php echo url('upload.php'); ?>" class="px-6 py-3 rounded-xl bg-white text-blue-700 hover:bg-blue-50 font-bold text-sm shadow-md transition">
                <?php echo __('nav_upload'); ?>
            </a>
            <a href="<?php echo url('browse.php'); ?>" class="px-6 py-3 rounded-xl bg-blue-600/40 hover:bg-blue-600/60 border border-blue-400/40 text-white font-bold text-sm transition">
                <?php echo __('nav_browse'); ?>
            </a>
        </div>
    </div>
</section>

<?php require_once dirname(__FILE__) . '/includes/footer.php'; ?>
