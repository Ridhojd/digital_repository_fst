<?php
/**
 * Katalog Repositori & Pencarian Lanjutan (Browse & Filter)
 * Digital Repository Fakultas Sains dan Teknologi (FST)
 * Kompatibel dengan PHP 5.3, PHP 7.x, dan PHP 8.x
 */

$pageTitle = 'Katalog Repositori';
require_once dirname(__FILE__) . '/includes/header.php';

$db = getDB();

// Input parameters
$searchQuery = isset($_GET['q']) ? sanitize($_GET['q']) : '';
$filterCategory = !empty($_GET['category']) ? (int)$_GET['category'] : null;
$filterProdi = !empty($_GET['prodi']) ? (int)$_GET['prodi'] : null;
$filterYear = !empty($_GET['year']) ? (int)$_GET['year'] : null;
$sortBy = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'latest';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 9;
$offset = ($page - 1) * $perPage;

// Build SQL conditions
$whereClauses = array("1=1");
$params = array();

if ($searchQuery !== '') {
    $whereClauses[] = "(d.title LIKE ? OR d.authors LIKE ? OR d.abstract LIKE ? OR d.keywords LIKE ?)";
    $like = "%" . $searchQuery . "%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($filterCategory) {
    $whereClauses[] = "d.category_id = ?";
    $params[] = $filterCategory;
}

if ($filterProdi) {
    $whereClauses[] = "d.study_program_id = ?";
    $params[] = $filterProdi;
}

if ($filterYear) {
    $whereClauses[] = "d.year = ?";
    $params[] = $filterYear;
}

$whereSql = implode(" AND ", $whereClauses);

// Determine ORDER BY
$orderSql = "d.id DESC";
if ($sortBy === 'oldest') {
    $orderSql = "d.id ASC";
} elseif ($sortBy === 'popular') {
    $orderSql = "d.views_count DESC";
} elseif ($sortBy === 'downloads') {
    $orderSql = "d.downloads_count DESC";
} elseif ($sortBy === 'year_desc') {
    $orderSql = "d.year DESC, d.id DESC";
}

// Count total documents for pagination
$countSql = "SELECT COUNT(*) FROM documents d WHERE {$whereSql}";
$countStmt = $db->prepare($countSql);
$countStmt->execute($params);
$totalDocs = (int)$countStmt->fetchColumn();
$totalPages = ceil($totalDocs / $perPage);

// Fetch paginated documents
$dataSql = "
    SELECT d.*, c.name_id AS category_name_id, c.name_en AS category_name_en,
           sp.code AS prodi_code, sp.name_id AS prodi_name_id, sp.name_en AS prodi_name_en,
           (SELECT AVG(rating) FROM ratings_reviews WHERE document_id = d.id) AS avg_rating,
           (SELECT COUNT(*) FROM ratings_reviews WHERE document_id = d.id) AS total_reviews
    FROM documents d
    JOIN categories c ON d.category_id = c.id
    JOIN study_programs sp ON d.study_program_id = sp.id
    WHERE {$whereSql}
    ORDER BY {$orderSql}
    LIMIT {$perPage} OFFSET {$offset}
";
$stmt = $db->prepare($dataSql);
$stmt->execute($params);
$documents = $stmt->fetchAll();

// Get unique years for filter
$years = $db->query("SELECT DISTINCT year FROM documents ORDER BY year DESC")->fetchAll(PDO::FETCH_COLUMN);

// Check user bookmarks if logged in
$userBookmarks = array();
if ($currentUser) {
    $bmStmt = $db->prepare("SELECT document_id FROM bookmarks WHERE user_id = ?");
    $bmStmt->execute(array($currentUser['id']));
    $userBookmarks = $bmStmt->fetchAll(PDO::FETCH_COLUMN);
}

// Function to generate pagination query string
function page_url($targetPage) {
    $queryParams = $_GET;
    $queryParams['page'] = $targetPage;
    return '?' . http_build_query($queryParams);
}
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    
    <!-- Breadcrumb -->
    <nav class="flex items-center space-x-2 text-xs text-slate-500 mb-6">
        <a href="<?php echo url('index.php'); ?>" class="hover:text-blue-600 transition flex items-center">
            <i data-lucide="home" class="w-3.5 h-3.5 mr-1"></i>
            <span><?php echo __('nav_home'); ?></span>
        </a>
        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-400"></i>
        <span class="text-slate-800 font-semibold"><?php echo __('nav_browse'); ?></span>
    </nav>

    <!-- Page Title & Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight"><?php echo __('nav_browse'); ?></h1>
        <p class="text-sm text-slate-500 mt-1">Eksplorasi dan temukan dokumen akademik Fakultas Sains dan Teknologi dengan filter terpadu</p>
    </div>

    <!-- Filter Bar Card -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm mb-8">
        <form action="<?php echo url('browse.php'); ?>" method="GET" class="space-y-4">
            
            <!-- Search Input -->
            <div class="flex items-center gap-3">
                <div class="relative flex-grow">
                    <i data-lucide="search" class="w-5 h-5 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" name="q" value="<?php echo htmlspecialchars($searchQuery); ?>" placeholder="<?php echo __('search_placeholder'); ?>" class="w-full pl-11 pr-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm shadow-sm transition flex items-center space-x-1.5 flex-shrink-0">
                    <i data-lucide="filter" class="w-4 h-4"></i>
                    <span>Terapkan</span>
                </button>
            </div>

            <!-- Filter Controls Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-2 border-t border-slate-100">
                
                <!-- Category Select -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1"><?php echo __('filter_category'); ?></label>
                    <select name="category" onchange="this.form.submit()" class="w-full text-sm rounded-xl border border-slate-200 px-3 py-2 bg-white text-slate-700 focus:outline-none focus:border-blue-500 cursor-pointer">
                        <option value=""><?php echo __('filter_all'); ?> <?php echo __('nav_categories'); ?></option>
                        <?php foreach ($navCategories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo $filterCategory == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($currentLang === 'en' ? $cat['name_en'] : $cat['name_id']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Study Program Select -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1"><?php echo __('filter_prodi'); ?></label>
                    <select name="prodi" onchange="this.form.submit()" class="w-full text-sm rounded-xl border border-slate-200 px-3 py-2 bg-white text-slate-700 focus:outline-none focus:border-blue-500 cursor-pointer">
                        <option value=""><?php echo __('filter_all'); ?> Program Studi</option>
                        <?php foreach ($navProdis as $p): ?>
                            <option value="<?php echo $p['id']; ?>" <?php echo $filterProdi == $p['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($p['code']); ?> - <?php echo htmlspecialchars($currentLang === 'en' ? $p['name_en'] : $p['name_id']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Year Select -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1"><?php echo __('filter_year'); ?></label>
                    <select name="year" onchange="this.form.submit()" class="w-full text-sm rounded-xl border border-slate-200 px-3 py-2 bg-white text-slate-700 focus:outline-none focus:border-blue-500 cursor-pointer">
                        <option value=""><?php echo __('filter_all'); ?> Tahun</option>
                        <?php foreach ($years as $yr): ?>
                            <option value="<?php echo $yr; ?>" <?php echo $filterYear == $yr ? 'selected' : ''; ?>><?php echo $yr; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Sort By Select -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1"><?php echo __('sort_by'); ?></label>
                    <select name="sort" onchange="this.form.submit()" class="w-full text-sm rounded-xl border border-slate-200 px-3 py-2 bg-white text-slate-700 focus:outline-none focus:border-blue-500 cursor-pointer">
                        <option value="latest" <?php echo $sortBy === 'latest' ? 'selected' : ''; ?>><?php echo __('sort_latest'); ?></option>
                        <option value="popular" <?php echo $sortBy === 'popular' ? 'selected' : ''; ?>><?php echo __('sort_popular'); ?></option>
                        <option value="downloads" <?php echo $sortBy === 'downloads' ? 'selected' : ''; ?>><?php echo __('sort_downloads'); ?></option>
                        <option value="year_desc" <?php echo $sortBy === 'year_desc' ? 'selected' : ''; ?>>Tahun (Terbaru)</option>
                        <option value="oldest" <?php echo $sortBy === 'oldest' ? 'selected' : ''; ?>><?php echo __('sort_oldest'); ?></option>
                    </select>
                </div>

            </div>

            <!-- Active Filters and Reset -->
            <?php if ($searchQuery || $filterCategory || $filterProdi || $filterYear): ?>
                <div class="flex items-center justify-between pt-2 text-xs">
                    <div class="flex items-center space-x-2 text-slate-500">
                        <span>Filter aktif:</span>
                        <?php if ($searchQuery): ?>
                            <span class="px-2 py-0.5 rounded-md bg-blue-100 text-blue-700 font-medium">Kata kunci: "<?php echo htmlspecialchars($searchQuery); ?>"</span>
                        <?php endif; ?>
                        <?php if ($filterCategory): ?>
                            <span class="px-2 py-0.5 rounded-md bg-indigo-100 text-indigo-700 font-medium">Kategori #<?php echo $filterCategory; ?></span>
                        <?php endif; ?>
                        <?php if ($filterProdi): ?>
                            <span class="px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-700 font-medium">Prodi #<?php echo $filterProdi; ?></span>
                        <?php endif; ?>
                    </div>
                    <a href="<?php echo url('browse.php'); ?>" class="text-red-600 hover:text-red-700 font-semibold underline decoration-dotted">
                        <?php echo __('reset_filter'); ?>
                    </a>
                </div>
            <?php endif; ?>

        </form>
    </div>

    <!-- Results Status Bar -->
    <div class="flex items-center justify-between text-xs text-slate-500 mb-6">
        <div>
            <?php echo __('showing_results'); ?> <span class="font-bold text-slate-800"><?php echo $totalDocs > 0 ? $offset + 1 : 0; ?></span> - <span class="font-bold text-slate-800"><?php echo min($offset + $perPage, $totalDocs); ?></span> <?php echo __('of'); ?> <span class="font-bold text-slate-800"><?php echo $totalDocs; ?></span> <?php echo __('documents'); ?>
        </div>
    </div>

    <!-- Documents Grid -->
    <?php if (empty($documents)): ?>
        <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center max-w-lg mx-auto my-12">
            <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-4">
                <i data-lucide="file-question" class="w-8 h-8"></i>
            </div>
            <h3 class="text-base font-bold text-slate-800"><?php echo __('no_documents_found'); ?></h3>
            <p class="text-xs text-slate-500 mt-1 mb-6">Coba ubah kata kunci pencarian atau bersihkan filter yang sedang aktif.</p>
            <a href="<?php echo url('browse.php'); ?>" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                <?php echo __('reset_filter'); ?>
            </a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($documents as $doc): 
                $isBookmarked = in_array($doc['id'], $userBookmarks);
                $avgRating = $doc['avg_rating'] ? round($doc['avg_rating'], 1) : null;
            ?>
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col justify-between overflow-hidden group">
                    <div class="p-6">
                        <!-- Badges Row -->
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700">
                                <?php echo htmlspecialchars($currentLang === 'en' ? $doc['category_name_en'] : $doc['category_name_id']); ?>
                            </span>
                            <div class="flex items-center space-x-1.5">
                                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-slate-100 text-slate-700">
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

                        <!-- Abstract snippet -->
                        <p class="text-xs text-slate-600 line-clamp-3 leading-relaxed mb-4">
                            <?php echo htmlspecialchars($doc['abstract']); ?>
                        </p>

                        <!-- Keywords Pills -->
                        <?php if (!empty($doc['keywords'])): ?>
                            <div class="flex flex-wrap gap-1 mb-4">
                                <?php foreach (explode(',', $doc['keywords']) as $kw): ?>
                                    <span class="px-2 py-0.5 rounded-md bg-slate-50 text-[10px] text-slate-500 border border-slate-100">
                                        #<?php echo trim(htmlspecialchars($kw)); ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Stats & Rating Bottom Row -->
                        <div class="flex items-center justify-between text-xs text-slate-400 pt-3 border-t border-slate-100">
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

                    <!-- Card Footer Actions -->
                    <div class="px-6 py-3 bg-slate-50/80 border-t border-slate-100 flex items-center justify-between">
                        <div class="flex items-center space-x-1">
                            <button onclick="openPdfModal('<?php echo url($doc['file_path']); ?>', '<?php echo htmlspecialchars(addslashes($doc['title'])); ?>')" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:text-blue-600 hover:border-blue-400 shadow-sm transition inline-flex items-center space-x-1" title="Baca PDF">
                                <i data-lucide="book-open" class="w-3.5 h-3.5 text-blue-600"></i>
                                <span>Baca</span>
                            </button>

                            <a href="<?php echo url('download.php?id=' . $doc['id']); ?>" class="p-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:text-emerald-600 hover:border-emerald-400 shadow-sm transition" title="Unduh File">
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

        <!-- Pagination Controls -->
        <?php if ($totalPages > 1): ?>
            <div class="mt-12 flex items-center justify-center space-x-2">
                <?php if ($page > 1): ?>
                    <a href="<?php echo page_url($page - 1); ?>" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition inline-flex items-center space-x-1">
                        <i data-lucide="chevron-left" class="w-4 h-4"></i>
                        <span>Sebelumnya</span>
                    </a>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="<?php echo page_url($i); ?>" class="w-9 h-9 rounded-xl text-xs font-bold flex items-center justify-center transition <?php echo $i === $page ? 'bg-blue-600 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50'; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="<?php echo page_url($page + 1); ?>" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition inline-flex items-center space-x-1">
                        <span>Selanjutnya</span>
                        <i data-lucide="chevron-right" class="w-4 h-4"></i>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    <?php endif; ?>

</div>

<?php require_once dirname(__FILE__) . '/includes/footer.php'; ?>
