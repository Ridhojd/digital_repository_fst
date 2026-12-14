<?php
/**
 * Dashboard Terpisah: Admin Control Center vs Researcher/User Workspace
 * Kompatibel dengan PHP 7.x dan PHP 8.x
 */

require_once dirname(__FILE__) . '/includes/auth.php';
require_login();

$currentUser = current_user();
$isAdmin = is_admin();
$db = getDB();

$pageTitle = $isAdmin ? 'Dashboard Administrator' : 'Dashboard Saya';
require_once dirname(__FILE__) . '/includes/header.php';

if ($isAdmin) {
    // =========================================================================
    // DATA UNTUK DASHBOARD ADMINISTRATOR (Monitoring Global Sistem)
    // =========================================================================
    $totalDocs = (int)$db->query("SELECT COUNT(*) FROM documents")->fetchColumn();
    $totalViews = (int)($db->query("SELECT COALESCE(SUM(views_count), 0) FROM documents")->fetchColumn());
    $totalDownloads = (int)($db->query("SELECT COALESCE(SUM(downloads_count), 0) FROM documents")->fetchColumn());
    $totalUsers = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $totalReviews = (int)$db->query("SELECT COUNT(*) FROM ratings_reviews")->fetchColumn();

    // Grafik 1: Distribusi Kategori Global
    $catData = $db->query("
        SELECT c.name_id, COUNT(d.id) AS count
        FROM categories c
        LEFT JOIN documents d ON c.id = d.category_id
        GROUP BY c.id
        ORDER BY c.id ASC
    ")->fetchAll();
    $catLabels = array();
    $catCounts = array();
    foreach ($catData as $cd) {
        $catLabels[] = $cd['name_id'];
        $catCounts[] = (int)$cd['count'];
    }

    // Grafik 2: Distribusi 8 Prodi FST Global
    $prodiData = $db->query("
        SELECT sp.code, sp.name_id, COUNT(d.id) AS count
        FROM study_programs sp
        LEFT JOIN documents d ON sp.id = d.study_program_id
        GROUP BY sp.id
        ORDER BY sp.id ASC
    ")->fetchAll();
    $prodiLabels = array();
    $prodiCounts = array();
    foreach ($prodiData as $pd) {
        $prodiLabels[] = $pd['code'];
        $prodiCounts[] = (int)$pd['count'];
    }

    // 6 Dokumen Terbaru dari Seluruh Pengunggah
    $recentGlobalDocs = $db->query("
        SELECT d.*, c.name_id AS category_name, sp.code AS prodi_code, u.name AS uploader_name
        FROM documents d
        JOIN categories c ON d.category_id = c.id
        JOIN study_programs sp ON d.study_program_id = sp.id
        JOIN users u ON d.user_id = u.id
        ORDER BY d.id DESC
        LIMIT 6
    ")->fetchAll();

    // 5 Pengguna Terbaru Terdaftar
    $recentUsers = $db->query("
        SELECT u.id, u.name, u.username, u.email, u.role, u.created_at, sp.code AS prodi_code
        FROM users u
        LEFT JOIN study_programs sp ON u.study_program_id = sp.id
        ORDER BY u.id DESC
        LIMIT 5
    ")->fetchAll();
} else {
    // =========================================================================
    // DATA UNTUK DASHBOARD USER (Workspace & Statistik Pribadi)
    // =========================================================================
    $uid = (int)$currentUser['id'];

    // Ambil nama program studi user (jika ada)
    $userProdiName = 'Fakultas Sains dan Teknologi';
    if (!empty($currentUser['study_program_id'])) {
        $prodiStmt = $db->prepare("SELECT code, name_id FROM study_programs WHERE id = ?");
        $prodiStmt->execute(array($currentUser['study_program_id']));
        $userProdi = $prodiStmt->fetch();
        if ($userProdi) {
            $userProdiName = $userProdi['name_id'] . ' (' . $userProdi['code'] . ')';
        }
    }

    // Statistik Pribadi User
    $myStatsStmt = $db->prepare("
        SELECT
            COUNT(*) AS total_uploads,
            COALESCE(SUM(views_count), 0) AS total_views,
            COALESCE(SUM(downloads_count), 0) AS total_downloads
        FROM documents
        WHERE user_id = ?
    ");
    $myStatsStmt->execute(array($uid));
    $myStats = $myStatsStmt->fetch();

    $myUploadsCount = (int)$myStats['total_uploads'];
    $myViewsCount = (int)$myStats['total_views'];
    $myDownloadsCount = (int)$myStats['total_downloads'];

    $myBookmarkStmt = $db->prepare("SELECT COUNT(*) FROM bookmarks WHERE user_id = ?");
    $myBookmarkStmt->execute(array($uid));
    $myBookmarksCount = (int)$myBookmarkStmt->fetchColumn();

    $myHistoryStmt = $db->prepare("SELECT COUNT(*) FROM document_history WHERE user_id = ?");
    $myHistoryStmt->execute(array($uid));
    $myHistoryCount = (int)$myHistoryStmt->fetchColumn();

    // Grafik Kontribusi User per Kategori
    $myCatStmt = $db->prepare("
        SELECT c.name_id, COUNT(d.id) AS count
        FROM categories c
        LEFT JOIN documents d ON c.id = d.category_id AND d.user_id = ?
        GROUP BY c.id
        ORDER BY c.id ASC
    ");
    $myCatStmt->execute(array($uid));
    $myCatData = $myCatStmt->fetchAll();
    $myCatLabels = array();
    $myCatCounts = array();
    foreach ($myCatData as $mcd) {
        $myCatLabels[] = $mcd['name_id'];
        $myCatCounts[] = (int)$mcd['count'];
    }

    // Daftar Dokumen Unggahan Saya
    $myDocsStmt = $db->prepare("
        SELECT d.*, c.name_id AS category_name, sp.code AS prodi_code
        FROM documents d
        JOIN categories c ON d.category_id = c.id
        JOIN study_programs sp ON d.study_program_id = sp.id
        WHERE d.user_id = ?
        ORDER BY d.id DESC
    ");
    $myDocsStmt->execute(array($uid));
    $myDocs = $myDocsStmt->fetchAll();

    // 4 Bookmark Terbaru User
    $recentBookmarksStmt = $db->prepare("
        SELECT d.id, d.title, d.authors, d.year, c.name_id AS category_name, sp.code AS prodi_code
        FROM bookmarks b
        JOIN documents d ON b.document_id = d.id
        JOIN categories c ON d.category_id = c.id
        JOIN study_programs sp ON d.study_program_id = sp.id
        WHERE b.user_id = ?
        ORDER BY b.id DESC
        LIMIT 4
    ");
    $recentBookmarksStmt->execute(array($uid));
    $recentBookmarks = $recentBookmarksStmt->fetchAll();

    // 4 Riwayat Akses Terakhir User
    $recentHistoryStmt = $db->prepare("
        SELECT d.id, d.title, d.year, sp.code AS prodi_code, h.accessed_at
        FROM document_history h
        JOIN documents d ON h.document_id = d.id
        JOIN study_programs sp ON d.study_program_id = sp.id
        WHERE h.user_id = ?
        ORDER BY h.accessed_at DESC
        LIMIT 4
    ");
    $recentHistoryStmt->execute(array($uid));
    $recentHistory = $recentHistoryStmt->fetchAll();
}
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

<?php if ($isAdmin): ?>
    <!-- ===================================================================== -->
    <!-- TAMPILAN KHUSUS ADMINISTRATOR                                         -->
    <!-- ===================================================================== -->

    <!-- Admin Control Banner -->
    <div class="relative overflow-hidden bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 rounded-3xl p-6 sm:p-8 text-white shadow-xl mb-8 border border-slate-800">
        <div class="absolute -right-12 -top-12 w-56 h-56 rounded-full bg-amber-500/10 blur-2xl pointer-events-none"></div>
        <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-500/15 border border-amber-400/30 text-amber-300 text-[11px] font-bold uppercase tracking-wider mb-3">
                    <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                    <span>Admin Control Center • REPO-FST</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                    Dashboard Administrator
                </h1>
                <p class="text-xs sm:text-sm text-slate-300 mt-1.5 max-w-2xl leading-relaxed">
                    Selamat datang, <strong class="text-white"><?php echo htmlspecialchars($currentUser['name']); ?></strong>. Pantau seluruh statistik repositori, moderasi karya ilmiah masuk, dan kelola akun civitas akademika FST.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="<?php echo url('admin-docs.php'); ?>" class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold text-xs shadow-md transition flex items-center gap-1.5">
                    <i data-lucide="file-cog" class="w-4 h-4"></i>
                    <span>Kelola Semua Dokumen</span>
                </a>
                <a href="<?php echo url('admin-users.php'); ?>" class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white font-semibold text-xs border border-white/15 transition flex items-center gap-1.5">
                    <i data-lucide="users" class="w-4 h-4 text-blue-300"></i>
                    <span>Kelola Pengguna</span>
                </a>
                <a href="<?php echo url('upload.php'); ?>" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs shadow-md transition flex items-center gap-1.5">
                    <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                    <span>Unggah Dokumen</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Global Stat Cards (Admin) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <a href="<?php echo url('admin-docs.php'); ?>" class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-sm hover:border-blue-300 hover:shadow-md transition flex items-center gap-4 group">
            <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0 group-hover:scale-105 transition">
                <i data-lucide="files" class="w-6 h-6"></i>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-900"><?php echo number_format($totalDocs); ?></div>
                <div class="text-xs font-semibold text-slate-500">Total Dokumen Sistem</div>
            </div>
        </a>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i data-lucide="eye" class="w-6 h-6"></i>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-900"><?php echo number_format($totalViews); ?></div>
                <div class="text-xs font-semibold text-slate-500">Total Pembaca Global</div>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0">
                <i data-lucide="download" class="w-6 h-6"></i>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-900"><?php echo number_format($totalDownloads); ?></div>
                <div class="text-xs font-semibold text-slate-500">Total Unduhan Global</div>
            </div>
        </div>

        <a href="<?php echo url('admin-users.php'); ?>" class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-sm hover:border-amber-300 hover:shadow-md transition flex items-center gap-4 group">
            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0 group-hover:scale-105 transition">
                <i data-lucide="users" class="w-6 h-6"></i>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-900"><?php echo number_format($totalUsers); ?></div>
                <div class="text-xs font-semibold text-slate-500">Pengguna Terdaftar • <?php echo $totalReviews; ?> Ulasan</div>
            </div>
        </a>
    </div>

    <!-- Global Analytics Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm"><?php echo __('chart_by_category'); ?></h3>
                    <p class="text-xs text-slate-400">Statistik seluruh kategori dokumen di repositori</p>
                </div>
                <div class="p-2 rounded-lg bg-blue-50 text-blue-600">
                    <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="relative h-64">
                <canvas id="adminCategoryChart"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm"><?php echo __('chart_by_prodi'); ?></h3>
                    <p class="text-xs text-slate-400">Sebaran kontribusi 8 Program Studi FST</p>
                </div>
                <div class="p-2 rounded-lg bg-emerald-50 text-emerald-600">
                    <i data-lucide="pie-chart" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="relative h-64 flex items-center justify-center">
                <canvas id="adminProdiChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Admin Monitoring Panels: Global Recent Documents & Recent Users -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        
        <!-- Left (7 cols): Terbaru di Repositori (Semua User) -->
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">Dokumen Terbaru Masuk (Semua Pengunggah)</h3>
                    <p class="text-xs text-slate-500">Pantau unggahan terbaru dari mahasiswa dan dosen</p>
                </div>
                <a href="<?php echo url('admin-docs.php'); ?>" class="text-xs font-bold text-blue-600 hover:text-blue-700 flex items-center gap-1">
                    <span>Kelola Semua</span>
                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-slate-700 font-bold uppercase tracking-wider text-[10px] border-b border-slate-100">
                        <tr>
                            <th class="px-5 py-3">Dokumen & Pengunggah</th>
                            <th class="px-4 py-3">Prodi</th>
                            <th class="px-4 py-3 text-center">Views/DL</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($recentGlobalDocs as $d): ?>
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-5 py-3.5 max-w-xs">
                                    <a href="<?php echo url('document-detail.php?id=' . $d['id']); ?>" class="font-bold text-slate-900 hover:text-blue-600 line-clamp-1">
                                        <?php echo htmlspecialchars($d['title']); ?>
                                    </a>
                                    <div class="text-[11px] text-slate-500 mt-0.5 flex items-center gap-1.5">
                                        <span>Oleh: <strong class="text-slate-700"><?php echo htmlspecialchars($d['uploader_name']); ?></strong></span>
                                        <span>•</span>
                                        <span class="text-blue-600 font-semibold"><?php echo htmlspecialchars($d['category_name']); ?></span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700">
                                        <?php echo htmlspecialchars($d['prodi_code']); ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap text-slate-500">
                                    <span title="Views"><i data-lucide="eye" class="w-3 h-3 inline mr-0.5"></i><?php echo $d['views_count']; ?></span>
                                    <span class="ml-2" title="Downloads"><i data-lucide="download" class="w-3 h-3 inline mr-0.5"></i><?php echo $d['downloads_count']; ?></span>
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1">
                                    <a href="<?php echo url('edit-document.php?id=' . $d['id']); ?>" class="p-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-700 inline-block" title="Edit">
                                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                    </a>
                                    <a href="<?php echo url('delete-document.php?id=' . $d['id']); ?>" onclick="return confirm('Hapus dokumen ini secara permanen?')" class="p-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 inline-block" title="Hapus">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right (5 cols): Pengguna Terbaru Terdaftar -->
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">Pengguna Terbaru</h3>
                    <p class="text-xs text-slate-500">Akun civitas akademika yang terdaftar</p>
                </div>
                <a href="<?php echo url('admin-users.php'); ?>" class="text-xs font-bold text-blue-600 hover:text-blue-700 flex items-center gap-1">
                    <span>Kelola User</span>
                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                </a>
            </div>

            <div class="divide-y divide-slate-100 flex-grow">
                <?php foreach ($recentUsers as $u): ?>
                    <div class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/70 transition">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-xl <?php echo $u['role'] === 'admin' ? 'bg-amber-100 text-amber-800' : 'bg-blue-50 text-blue-700'; ?> font-extrabold text-xs flex items-center justify-center flex-shrink-0">
                                <?php echo strtoupper(substr($u['name'], 0, 1)); ?>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-900 truncate"><?php echo htmlspecialchars($u['name']); ?></div>
                                <div class="text-[11px] text-slate-400 truncate">@<?php echo htmlspecialchars($u['username']); ?> • <?php echo htmlspecialchars($u['prodi_code'] ?: 'FST'); ?></div>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase flex-shrink-0 <?php echo $u['role'] === 'admin' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600'; ?>">
                            <?php echo htmlspecialchars($u['role']); ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="p-4 bg-slate-50 border-t border-slate-100 grid grid-cols-2 gap-2">
                <a href="<?php echo url('admin-docs.php'); ?>" class="px-3 py-2 rounded-xl bg-white border border-slate-200 hover:border-blue-300 text-xs font-bold text-slate-700 text-center transition">
                    Moderasi Dokumen
                </a>
                <a href="<?php echo url('admin-users.php'); ?>" class="px-3 py-2 rounded-xl bg-white border border-slate-200 hover:border-amber-300 text-xs font-bold text-slate-700 text-center transition">
                    Atur Role User
                </a>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- ===================================================================== -->
    <!-- TAMPILAN KHUSUS USER (MAHASISWA / DOSEN / MEMBER FST)                 -->
    <!-- ===================================================================== -->

    <!-- User Workspace Banner -->
    <div class="relative overflow-hidden bg-gradient-to-r from-blue-700 via-indigo-700 to-cyan-700 rounded-3xl p-6 sm:p-8 text-white shadow-xl mb-8">
        <div class="absolute -right-10 -bottom-10 w-52 h-52 rounded-full bg-white/10 blur-2xl pointer-events-none"></div>
        <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 border border-white/20 text-blue-100 text-[11px] font-bold uppercase tracking-wider mb-3">
                    <i data-lucide="graduation-cap" class="w-3.5 h-3.5 text-amber-300"></i>
                    <span>Workspace Akademik • <?php echo htmlspecialchars($userProdiName); ?></span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                    Halo, <?php echo htmlspecialchars($currentUser['name']); ?>!
                </h1>
                <p class="text-xs sm:text-sm text-blue-100/90 mt-1.5 max-w-xl leading-relaxed">
                    Kelola karya ilmiah yang Anda publikasikan, pantau jumlah pembaca & unduhan karya Anda, serta akses dokumen favorit dan riwayat bacaan pribadi.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="<?php echo url('upload.php'); ?>" class="px-5 py-2.5 rounded-xl bg-white text-blue-700 hover:bg-blue-50 font-extrabold text-xs shadow-md transition flex items-center gap-1.5">
                    <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                    <span>Unggah Karya Baru</span>
                </a>
                <a href="<?php echo url('bookmarks.php'); ?>" class="px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 text-white font-semibold text-xs border border-white/20 transition flex items-center gap-1.5">
                    <i data-lucide="bookmark" class="w-4 h-4 text-amber-300"></i>
                    <span>Favorit (<?php echo $myBookmarksCount; ?>)</span>
                </a>
                <a href="<?php echo url('history.php'); ?>" class="px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 text-white font-semibold text-xs border border-white/20 transition flex items-center gap-1.5">
                    <i data-lucide="clock" class="w-4 h-4 text-cyan-200"></i>
                    <span>Riwayat</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Personal Stat Metric Cards (Khusus Milik User Ini) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                <i data-lucide="file-text" class="w-6 h-6"></i>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-900"><?php echo number_format($myUploadsCount); ?></div>
                <div class="text-xs font-semibold text-slate-500">Karya Saya Diunggah</div>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i data-lucide="eye" class="w-6 h-6"></i>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-900"><?php echo number_format($myViewsCount); ?></div>
                <div class="text-xs font-semibold text-slate-500">Pembaca Karya Saya</div>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                <i data-lucide="download" class="w-6 h-6"></i>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-900"><?php echo number_format($myDownloadsCount); ?></div>
                <div class="text-xs font-semibold text-slate-500">Unduhan Karya Saya</div>
            </div>
        </div>

        <a href="<?php echo url('bookmarks.php'); ?>" class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-sm hover:border-amber-300 hover:shadow-md transition flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                <i data-lucide="bookmark" class="w-6 h-6"></i>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-900"><?php echo number_format($myBookmarksCount); ?></div>
                <div class="text-xs font-semibold text-slate-500">Favorit • <?php echo $myHistoryCount; ?> Riwayat</div>
            </div>
        </a>
    </div>

    <!-- Personal Chart + Quick Bookmarks & History -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-8">
        
        <!-- Left (7 cols): Grafik Kontribusi Pribadi per Kategori -->
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">Kontribusi Karya Saya per Kategori</h3>
                    <p class="text-xs text-slate-400">Ringkasan jenis karya ilmiah yang telah Anda unggah</p>
                </div>
                <div class="p-2 rounded-lg bg-blue-50 text-blue-600">
                    <i data-lucide="bar-chart-2" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="relative h-60">
                <canvas id="userCategoryChart"></canvas>
            </div>
        </div>

        <!-- Right (5 cols): Favorit & Riwayat Bacaan Terakhir -->
        <div class="lg:col-span-5 space-y-6">
            <!-- Favorit Terbaru -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i data-lucide="bookmark" class="w-4 h-4 text-amber-500"></i>
                        <h3 class="font-bold text-slate-900 text-sm">Favorit Terbaru</h3>
                    </div>
                    <a href="<?php echo url('bookmarks.php'); ?>" class="text-xs font-bold text-blue-600 hover:underline">Semua</a>
                </div>
                <?php if (empty($recentBookmarks)): ?>
                    <div class="p-5 text-center text-xs text-slate-400">
                        Belum ada dokumen favorit. <a href="<?php echo url('browse.php'); ?>" class="text-blue-600 font-semibold hover:underline">Jelajahi katalog</a>
                    </div>
                <?php else: ?>
                    <div class="divide-y divide-slate-100">
                        <?php foreach ($recentBookmarks as $bm): ?>
                            <a href="<?php echo url('document-detail.php?id=' . $bm['id']); ?>" class="block px-5 py-3 hover:bg-slate-50 transition">
                                <div class="text-xs font-bold text-slate-800 line-clamp-1"><?php echo htmlspecialchars($bm['title']); ?></div>
                                <div class="text-[11px] text-slate-400 mt-0.5"><?php echo htmlspecialchars($bm['category_name']); ?> • <?php echo htmlspecialchars($bm['prodi_code']); ?> • <?php echo htmlspecialchars($bm['year']); ?></div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Riwayat Terakhir -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i data-lucide="clock" class="w-4 h-4 text-cyan-600"></i>
                        <h3 class="font-bold text-slate-900 text-sm">Terakhir Dibaca</h3>
                    </div>
                    <a href="<?php echo url('history.php'); ?>" class="text-xs font-bold text-blue-600 hover:underline">Semua</a>
                </div>
                <?php if (empty($recentHistory)): ?>
                    <div class="p-5 text-center text-xs text-slate-400">
                        Belum ada riwayat akses dokumen.
                    </div>
                <?php else: ?>
                    <div class="divide-y divide-slate-100">
                        <?php foreach ($recentHistory as $rh): ?>
                            <a href="<?php echo url('document-detail.php?id=' . $rh['id']); ?>" class="block px-5 py-3 hover:bg-slate-50 transition">
                                <div class="text-xs font-bold text-slate-800 line-clamp-1"><?php echo htmlspecialchars($rh['title']); ?></div>
                                <div class="text-[11px] text-slate-400 mt-0.5"><?php echo htmlspecialchars($rh['prodi_code']); ?> • <?php echo date('d M Y, H:i', strtotime($rh['accessed_at'])); ?></div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- My Uploaded Documents Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-8">
        <div class="p-6 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="font-bold text-slate-900 text-base"><?php echo __('my_uploads'); ?></h3>
                <p class="text-xs text-slate-500">Daftar karya ilmiah yang Anda unggah ke repositori FST</p>
            </div>
            <a href="<?php echo url('upload.php'); ?>" class="px-4 py-2 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold transition flex items-center gap-1">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                <span>Unggah Baru</span>
            </a>
        </div>

        <?php if (empty($myDocs)): ?>
            <div class="p-12 text-center">
                <i data-lucide="folder-open" class="w-12 h-12 text-slate-300 mx-auto mb-3"></i>
                <p class="text-sm font-semibold text-slate-700">Anda belum mengunggah dokumen akademik.</p>
                <p class="text-xs text-slate-400 mt-1 mb-4">Mulai publikasikan skripsi, jurnal, atau laporan proyek akhir Anda sekarang.</p>
                <a href="<?php echo url('upload.php'); ?>" class="px-4 py-2 bg-blue-600 text-white rounded-xl text-xs font-bold inline-flex items-center gap-1">
                    <i data-lucide="upload-cloud" class="w-3.5 h-3.5"></i>
                    <span>Unggah Dokumen Pertama</span>
                </a>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-slate-700 font-bold uppercase tracking-wider text-[11px] border-b border-slate-100">
                        <tr>
                            <th class="px-6 py-3.5">Judul & Penulis</th>
                            <th class="px-6 py-3.5">Kategori / Prodi</th>
                            <th class="px-6 py-3.5 text-center">Tahun</th>
                            <th class="px-6 py-3.5 text-center">Statistik</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($myDocs as $d): ?>
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 max-w-md">
                                    <a href="<?php echo url('document-detail.php?id=' . $d['id']); ?>" class="font-bold text-slate-900 hover:text-blue-600 text-sm line-clamp-1">
                                        <?php echo htmlspecialchars($d['title']); ?>
                                    </a>
                                    <div class="text-[11px] text-slate-500 mt-0.5 truncate">
                                        <?php echo htmlspecialchars($d['authors']); ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-blue-50 text-blue-700">
                                        <?php echo htmlspecialchars($d['category_name']); ?>
                                    </span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600 ml-1">
                                        <?php echo htmlspecialchars($d['prodi_code']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center whitespace-nowrap font-semibold text-slate-700">
                                    <?php echo htmlspecialchars($d['year']); ?>
                                </td>
                                <td class="px-6 py-4 text-center whitespace-nowrap text-slate-500">
                                    <span title="Dilihat"><i data-lucide="eye" class="w-3 h-3 inline mr-0.5"></i><?php echo $d['views_count']; ?></span>
                                    <span class="ml-2" title="Diunduh"><i data-lucide="download" class="w-3 h-3 inline mr-0.5"></i><?php echo $d['downloads_count']; ?></span>
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap space-x-2">
                                    <a href="<?php echo url('document-detail.php?id=' . $d['id']); ?>" class="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 inline-block" title="Lihat">
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                    </a>
                                    <a href="<?php echo url('edit-document.php?id=' . $d['id']); ?>" class="p-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-700 inline-block" title="Edit">
                                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                    </a>
                                    <a href="<?php echo url('delete-document.php?id=' . $d['id']); ?>" onclick="return confirm('Hapus dokumen ini?')" class="p-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 inline-block" title="Hapus">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

</div>

<!-- Initialize Chart.js Scripts (Role-Specific) -->
<script>
    document.addEventListener("DOMContentLoaded", function () {
        <?php if ($isAdmin): ?>
            var ctxCat = document.getElementById('adminCategoryChart').getContext('2d');
            new Chart(ctxCat, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($catLabels); ?>,
                    datasets: [{
                        label: 'Jumlah Dokumen',
                        data: <?php echo json_encode($catCounts); ?>,
                        backgroundColor: [
                            'rgba(59, 130, 246, 0.85)',
                            'rgba(99, 102, 241, 0.85)',
                            'rgba(16, 185, 129, 0.85)',
                            'rgba(245, 158, 11, 0.85)',
                            'rgba(236, 72, 153, 0.85)'
                        ],
                        borderRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0 } } }
                }
            });

            var ctxProdi = document.getElementById('adminProdiChart').getContext('2d');
            new Chart(ctxProdi, {
                type: 'doughnut',
                data: {
                    labels: <?php echo json_encode($prodiLabels); ?>,
                    datasets: [{
                        data: <?php echo json_encode($prodiCounts); ?>,
                        backgroundColor: [
                            '#3b82f6', '#6366f1', '#10b981', '#14b8a6',
                            '#8b5cf6', '#f59e0b', '#06b6d4', '#ea580c'
                        ],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { boxWidth: 12, font: { size: 10 } }
                        }
                    }
                }
            });
        <?php else: ?>
            var ctxUserCat = document.getElementById('userCategoryChart').getContext('2d');
            new Chart(ctxUserCat, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($myCatLabels); ?>,
                    datasets: [{
                        label: 'Karya Saya',
                        data: <?php echo json_encode($myCatCounts); ?>,
                        backgroundColor: 'rgba(37, 99, 235, 0.85)',
                        borderRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0 } } }
                }
            });
        <?php endif; ?>
    });
</script>

<?php require_once dirname(__FILE__) . '/includes/footer.php'; ?>
