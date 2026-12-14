<?php
/**
 * Panel Manajemen Seluruh Dokumen (Khusus Admin)
 * Fitur Utama 4.a.h
 * Kompatibel dengan PHP 5.3, PHP 7.x, dan PHP 8.x
 */

$pageTitle = 'Kelola Dokumen - Admin';
require_once dirname(__FILE__) . '/includes/header.php';

require_admin();
$db = getDB();

$q = isset($_GET['q']) ? sanitize($_GET['q']) : '';
$params = array();
$where = "1=1";

if ($q !== '') {
    $where = "(d.title LIKE ? OR d.authors LIKE ? OR u.name LIKE ?)";
    $like = "%" . $q . "%";
    $params = array($like, $like, $like);
}

$stmt = $db->prepare("
    SELECT d.*, c.name_id AS category_name, sp.code AS prodi_code, u.name AS uploader_name
    FROM documents d
    JOIN categories c ON d.category_id = c.id
    JOIN study_programs sp ON d.study_program_id = sp.id
    JOIN users u ON d.user_id = u.id
    WHERE {$where}
    ORDER BY d.id DESC
");
$stmt->execute($params);
$docs = $stmt->fetchAll();
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center space-x-2 text-xs font-bold uppercase tracking-wider text-blue-600 mb-1">
                <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                <span>Administrator Central</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Manajemen Seluruh Dokumen</h1>
            <p class="text-xs text-slate-500">Kelola, moderasi, edit, atau hapus seluruh berkas karya ilmiah pada repositori</p>
        </div>
        <div class="flex items-center space-x-2">
            <a href="<?php echo url('upload.php'); ?>" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-sm transition flex items-center space-x-1">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Unggah Dokumen Baru</span>
            </a>
            <a href="<?php echo url('admin-users.php'); ?>" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold transition flex items-center space-x-1">
                <i data-lucide="users" class="w-4 h-4"></i>
                <span>Kelola User</span>
            </a>
        </div>
    </div>

    <!-- Search Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200 mb-6 shadow-sm">
        <form action="<?php echo url('admin-docs.php'); ?>" method="GET" class="flex gap-2">
            <div class="relative flex-grow">
                <i data-lucide="search" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="text" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Cari berdasarkan judul, penulis, atau nama uploader..." class="w-full pl-10 pr-4 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-blue-500">
            </div>
            <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl transition">
                Cari
            </button>
            <?php if ($q): ?>
                <a href="<?php echo url('admin-docs.php'); ?>" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-medium rounded-xl transition flex items-center">
                    Reset
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Master Documents Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-700 font-bold uppercase tracking-wider text-[11px] border-b border-slate-100">
                    <tr>
                        <th class="px-6 py-3.5">ID</th>
                        <th class="px-6 py-3.5">Judul Dokumen & Penulis</th>
                        <th class="px-6 py-3.5">Kategori / Prodi</th>
                        <th class="px-6 py-3.5">Pengunggah</th>
                        <th class="px-6 py-3.5 text-center">Tahun</th>
                        <th class="px-6 py-3.5 text-center">Ukuran</th>
                        <th class="px-6 py-3.5 text-center">Reads / DL</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($docs)): ?>
                        <tr>
                            <td colspan="8" class="px-6 py-8 text-center text-slate-400 italic">Tidak ada dokumen yang ditemukan.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($docs as $d): ?>
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 font-mono font-bold text-slate-400">#<?php echo $d['id']; ?></td>
                                <td class="px-6 py-4 max-w-xs">
                                    <a href="<?php echo url('document-detail.php?id=' . $d['id']); ?>" class="font-bold text-slate-900 hover:text-blue-600 text-xs line-clamp-2">
                                        <?php echo htmlspecialchars($d['title']); ?>
                                    </a>
                                    <div class="text-[11px] text-slate-500 mt-0.5 truncate"><?php echo htmlspecialchars($d['authors']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-blue-50 text-blue-700">
                                        <?php echo htmlspecialchars($d['category_name']); ?>
                                    </span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600 ml-1">
                                        <?php echo htmlspecialchars($d['prodi_code']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-slate-700 font-medium">
                                    <?php echo htmlspecialchars($d['uploader_name']); ?>
                                </td>
                                <td class="px-6 py-4 text-center whitespace-nowrap font-bold text-slate-700">
                                    <?php echo $d['year']; ?>
                                </td>
                                <td class="px-6 py-4 text-center whitespace-nowrap text-slate-500">
                                    <?php echo format_bytes($d['file_size'], 2); ?>
                                </td>
                                <td class="px-6 py-4 text-center whitespace-nowrap text-slate-500">
                                    <?php echo $d['views_count']; ?> / <?php echo $d['downloads_count']; ?>
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap space-x-1">
                                    <a href="<?php echo url('document-detail.php?id=' . $d['id']); ?>" class="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 inline-block" title="Lihat">
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                    </a>
                                    <a href="<?php echo url('edit-document.php?id=' . $d['id']); ?>" class="p-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-700 inline-block" title="Edit">
                                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                    </a>
                                    <a href="<?php echo url('delete-document.php?id=' . $d['id']); ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus dokumen ini secara permanen?')" class="p-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 inline-block" title="Hapus">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php require_once dirname(__FILE__) . '/includes/footer.php'; ?>
