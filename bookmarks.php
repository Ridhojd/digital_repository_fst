<?php
/**
 * Dokumen Favorit / Bookmarks Pengguna
 * Fitur Tambahan 4.b.c
 * Kompatibel dengan PHP 5.3, PHP 7.x, dan PHP 8.x
 */

$pageTitle = 'Favorit Saya';
require_once dirname(__FILE__) . '/includes/header.php';

require_login();
$currentUser = current_user();
$db = getDB();

$stmt = $db->prepare("
    SELECT d.*, c.name_id AS category_name, sp.code AS prodi_code, b.created_at AS bookmarked_at
    FROM bookmarks b
    JOIN documents d ON b.document_id = d.id
    JOIN categories c ON d.category_id = c.id
    JOIN study_programs sp ON d.study_program_id = sp.id
    WHERE b.user_id = ?
    ORDER BY b.id DESC
");
$stmt->execute(array($currentUser['id']));
$bookmarkedDocs = $stmt->fetchAll();
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    
    <div class="flex items-center space-x-3 mb-6">
        <div class="w-10 h-10 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center">
            <i data-lucide="bookmark" class="w-5 h-5 fill-amber-500"></i>
        </div>
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight"><?php echo __('nav_bookmarks'); ?></h1>
            <p class="text-xs text-slate-500">Daftar karya ilmiah dan dokumen yang Anda simpan sebagai referensi favorit</p>
        </div>
    </div>

    <?php if (empty($bookmarkedDocs)): ?>
        <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center max-w-md mx-auto my-12">
            <i data-lucide="bookmark-x" class="w-12 h-12 text-slate-300 mx-auto mb-3"></i>
            <h3 class="text-sm font-bold text-slate-800">Belum Ada Dokumen Favorit</h3>
            <p class="text-xs text-slate-400 mt-1 mb-4">Anda dapat menandai dokumen akademik saat menjelajahi repositori dengan menekan tombol simpan favorit.</p>
            <a href="<?php echo url('browse.php'); ?>" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold inline-flex items-center space-x-1">
                <span>Jelajahi Repositori</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($bookmarkedDocs as $doc): ?>
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col justify-between group">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700">
                                <?php echo htmlspecialchars($doc['category_name']); ?>
                            </span>
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-slate-100 text-slate-700">
                                <?php echo htmlspecialchars($doc['prodi_code']); ?> • <?php echo $doc['year']; ?>
                            </span>
                        </div>

                        <h3 class="font-bold text-slate-900 text-base group-hover:text-blue-600 transition mb-2">
                            <a href="<?php echo url('document-detail.php?id=' . $doc['id']); ?>">
                                <?php echo htmlspecialchars($doc['title']); ?>
                            </a>
                        </h3>
                        <p class="text-xs text-slate-500 mb-3 truncate"><?php echo htmlspecialchars($doc['authors']); ?></p>
                        <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed mb-4"><?php echo htmlspecialchars($doc['abstract']); ?></p>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-[10px] text-slate-400">Disimpan <?php echo date('d M Y', strtotime($doc['bookmarked_at'])); ?></span>
                        <div class="flex items-center space-x-2">
                            <button onclick="toggleBookmark(<?php echo $doc['id']; ?>, this); location.reload();" class="text-xs text-rose-600 hover:text-rose-800 font-semibold" title="Hapus dari favorit">
                                Hapus
                            </button>
                            <a href="<?php echo url('document-detail.php?id=' . $doc['id']); ?>" class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold transition">
                                Buka
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<?php require_once dirname(__FILE__) . '/includes/footer.php'; ?>
