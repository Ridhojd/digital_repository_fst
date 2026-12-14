<?php
/**
 * Riwayat Dokumen yang Pernah Diakses Pengguna
 * Fitur Tambahan 4.b.f
 * Kompatibel dengan PHP 5.3, PHP 7.x, dan PHP 8.x
 */

$pageTitle = 'Riwayat Akses';
require_once dirname(__FILE__) . '/includes/header.php';

require_login();
$currentUser = current_user();
$db = getDB();

$stmt = $db->prepare("
    SELECT d.*, c.name_id AS category_name, sp.code AS prodi_code, h.accessed_at
    FROM document_history h
    JOIN documents d ON h.document_id = d.id
    JOIN categories c ON d.category_id = c.id
    JOIN study_programs sp ON d.study_program_id = sp.id
    WHERE h.user_id = ?
    ORDER BY h.accessed_at DESC
");
$stmt->execute(array($currentUser['id']));
$historyDocs = $stmt->fetchAll();
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    
    <div class="flex items-center space-x-3 mb-6">
        <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
            <i data-lucide="clock" class="w-5 h-5"></i>
        </div>
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight"><?php echo __('nav_history'); ?></h1>
            <p class="text-xs text-slate-500">Log riwayat dokumen ilmiah yang pernah Anda baca atau akses</p>
        </div>
    </div>

    <?php if (empty($historyDocs)): ?>
        <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center max-w-md mx-auto my-12">
            <i data-lucide="history" class="w-12 h-12 text-slate-300 mx-auto mb-3"></i>
            <h3 class="text-sm font-bold text-slate-800">Belum Ada Riwayat Bacaan</h3>
            <p class="text-xs text-slate-400 mt-1 mb-4">Setiap dokumen yang Anda buka akan otomatis tercatat pada halaman riwayat ini.</p>
            <a href="<?php echo url('browse.php'); ?>" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold inline-flex items-center space-x-1">
                <span>Mulai Membaca</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
        </div>
    <?php else: ?>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-slate-700 font-bold uppercase tracking-wider text-[11px] border-b border-slate-100">
                        <tr>
                            <th class="px-6 py-3.5">Judul Dokumen</th>
                            <th class="px-6 py-3.5">Penulis</th>
                            <th class="px-6 py-3.5">Kategori / Prodi</th>
                            <th class="px-6 py-3.5 text-center">Waktu Diakses</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($historyDocs as $h): ?>
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 max-w-md">
                                    <a href="<?php echo url('document-detail.php?id=' . $h['id']); ?>" class="font-bold text-slate-900 hover:text-blue-600 text-sm line-clamp-1">
                                        <?php echo htmlspecialchars($h['title']); ?>
                                    </a>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-slate-500">
                                    <?php echo htmlspecialchars($h['authors']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-blue-50 text-blue-700">
                                        <?php echo htmlspecialchars($h['category_name']); ?>
                                    </span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600 ml-1">
                                        <?php echo htmlspecialchars($h['prodi_code']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center whitespace-nowrap text-slate-500">
                                    <?php echo date('d M Y, H:i', strtotime($h['accessed_at'])); ?>
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap space-x-1">
                                    <button onclick="openPdfModal('<?php echo url($h['file_path']); ?>', '<?php echo htmlspecialchars(addslashes($h['title'])); ?>')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold inline-flex items-center space-x-1">
                                        <i data-lucide="book-open" class="w-3 h-3 text-blue-600"></i>
                                        <span>Baca</span>
                                    </button>
                                    <a href="<?php echo url('document-detail.php?id=' . $h['id']); ?>" class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold inline-flex items-center space-x-1">
                                        <span>Detail</span>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

</div>

<?php require_once dirname(__FILE__) . '/includes/footer.php'; ?>
