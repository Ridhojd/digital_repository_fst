<?php
/**
 * Edit Dokumen Akademik (Update)
 * Fitur Utama 4.a.c
 * Kompatibel dengan PHP 5.3, PHP 7.x, dan PHP 8.x
 */

require_once dirname(__FILE__) . '/config/config.php';
require_once dirname(__FILE__) . '/config/database.php';
require_once dirname(__FILE__) . '/config/lang.php';
require_once dirname(__FILE__) . '/includes/auth.php';
require_once dirname(__FILE__) . '/includes/pdf_helper.php';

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

// Check authorization: Admin or Owner
if (!is_admin() && $currentUser['id'] != $doc['user_id']) {
    set_flash('error', __('alert_permission_denied'));
    redirect('document-detail.php?id=' . $docId);
}

$categories = $db->query("SELECT * FROM categories ORDER BY id ASC")->fetchAll();
$prodis = $db->query("SELECT * FROM study_programs ORDER BY id ASC")->fetchAll();

$errors = array();
$formData = array(
    'title' => $doc['title'],
    'authors' => $doc['authors'],
    'year' => $doc['year'],
    'category_id' => $doc['category_id'],
    'study_program_id' => $doc['study_program_id'],
    'abstract' => $doc['abstract'],
    'keywords' => $doc['keywords']
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['title'] = isset($_POST['title']) ? sanitize($_POST['title']) : '';
    $formData['authors'] = isset($_POST['authors']) ? sanitize($_POST['authors']) : '';
    $formData['year'] = isset($_POST['year']) ? (int)$_POST['year'] : date('Y');
    $formData['category_id'] = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
    $formData['study_program_id'] = isset($_POST['study_program_id']) ? (int)$_POST['study_program_id'] : 0;
    $formData['abstract'] = isset($_POST['abstract']) ? trim($_POST['abstract']) : '';
    $formData['keywords'] = isset($_POST['keywords']) ? sanitize($_POST['keywords']) : '';

    if (empty($formData['title'])) $errors[] = 'Judul dokumen wajib diisi.';
    if (empty($formData['authors'])) $errors[] = 'Nama penulis wajib diisi.';
    if ($formData['year'] < 1990 || $formData['year'] > (int)date('Y') + 1) $errors[] = 'Tahun terbit tidak valid.';
    if ($formData['category_id'] <= 0) $errors[] = 'Silakan pilih kategori dokumen.';
    if ($formData['study_program_id'] <= 0) $errors[] = 'Silakan pilih program studi FST.';
    if (empty($formData['abstract'])) $errors[] = 'Abstrak dokumen wajib diisi.';

    $newFilePath = null;
    $newFileSize = null;
    $newOriginalName = null;

    if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['pdf_file'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            $errors[] = 'Berkas pengganti harus berformat PDF (.pdf).';
        }
        if ($file['size'] > MAX_FILE_SIZE) {
            $errors[] = 'Ukuran file melebihi batas maksimal 25 MB.';
        }

        if (empty($errors)) {
            $newFilename = 'doc_' . time() . '_' . substr(md5(uniqid(mt_rand(), true)), 0, 8) . '.pdf';
            $destPath = UPLOAD_DIR . $newFilename;
            if (move_uploaded_file($file['tmp_name'], $destPath)) {
                $newFilePath = 'uploads/documents/' . $newFilename;
                $newFileSize = filesize($destPath);
                $newOriginalName = $file['name'];

                $oldFile = ROOT_PATH . '/' . $doc['file_path'];
                if (file_exists($oldFile) && is_file($oldFile)) {
                    @unlink($oldFile);
                }
            } else {
                $errors[] = 'Gagal menyimpan file pengganti ke server.';
            }
        }
    }

    if (empty($errors)) {
        if ($newFilePath) {
            $updateSql = "
                UPDATE documents SET 
                title = ?, authors = ?, year = ?, abstract = ?, keywords = ?,
                category_id = ?, study_program_id = ?, file_path = ?, file_size = ?, original_filename = ?
                WHERE id = ?
            ";
            $params = array(
                $formData['title'], $formData['authors'], $formData['year'], $formData['abstract'], $formData['keywords'],
                $formData['category_id'], $formData['study_program_id'], $newFilePath, $newFileSize, $newOriginalName, $docId
            );
        } else {
            $updateSql = "
                UPDATE documents SET 
                title = ?, authors = ?, year = ?, abstract = ?, keywords = ?,
                category_id = ?, study_program_id = ?
                WHERE id = ?
            ";
            $params = array(
                $formData['title'], $formData['authors'], $formData['year'], $formData['abstract'], $formData['keywords'],
                $formData['category_id'], $formData['study_program_id'], $docId
            );
        }

        $stmt = $db->prepare($updateSql);
        $stmt->execute($params);

        set_flash('success', __('alert_update_success'));
        redirect('document-detail.php?id=' . $docId);
    }
}

$pageTitle = 'Edit Dokumen';
require_once dirname(__FILE__) . '/includes/header.php';
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Edit Metadata Dokumen</h1>
        <p class="text-xs text-slate-500 mt-1">Perbarui rincian atau ganti berkas PDF karya ilmiah</p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="p-4 mb-6 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 space-y-1">
            <div class="flex items-center space-x-2 font-bold text-sm">
                <i data-lucide="alert-circle" class="w-4 h-4"></i>
                <span>Terdapat kesalahan:</span>
            </div>
            <ul class="list-disc list-inside text-xs space-y-0.5 ml-2">
                <?php foreach ($errors as $err): ?>
                    <li><?php echo htmlspecialchars($err); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-10 shadow-sm">
        <form action="<?php echo url('edit-document.php?id=' . $docId); ?>" method="POST" enctype="multipart/form-data" class="space-y-6">
            
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5"><?php echo __('form_title'); ?></label>
                <input type="text" name="title" value="<?php echo htmlspecialchars($formData['title']); ?>" class="w-full text-sm p-3 rounded-xl border border-slate-200 focus:outline-none focus:border-blue-500" required>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5"><?php echo __('form_authors'); ?></label>
                    <input type="text" name="authors" value="<?php echo htmlspecialchars($formData['authors']); ?>" class="w-full text-sm p-3 rounded-xl border border-slate-200 focus:outline-none focus:border-blue-500" required>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5"><?php echo __('form_year'); ?></label>
                    <input type="number" name="year" min="1990" max="<?php echo date('Y') + 1; ?>" value="<?php echo htmlspecialchars($formData['year']); ?>" class="w-full text-sm p-3 rounded-xl border border-slate-200 focus:outline-none focus:border-blue-500" required>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5"><?php echo __('form_category'); ?></label>
                    <select name="category_id" class="w-full text-sm p-3 rounded-xl border border-slate-200 bg-white" required>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo $formData['category_id'] == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name_id']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5"><?php echo __('form_prodi'); ?></label>
                    <select name="study_program_id" class="w-full text-sm p-3 rounded-xl border border-slate-200 bg-white" required>
                        <?php foreach ($prodis as $p): ?>
                            <option value="<?php echo $p['id']; ?>" <?php echo $formData['study_program_id'] == $p['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($p['code']); ?> - <?php echo htmlspecialchars($p['name_id']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5"><?php echo __('form_abstract'); ?></label>
                <textarea name="abstract" rows="5" class="w-full text-sm p-3 rounded-xl border border-slate-200 focus:outline-none focus:border-blue-500" required><?php echo htmlspecialchars($formData['abstract']); ?></textarea>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5"><?php echo __('form_keywords'); ?></label>
                <input type="text" name="keywords" value="<?php echo htmlspecialchars($formData['keywords']); ?>" class="w-full text-sm p-3 rounded-xl border border-slate-200 focus:outline-none focus:border-blue-500">
            </div>

            <!-- Optional File Replacement -->
            <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 space-y-2">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Ganti File PDF (Opsional)</label>
                <p class="text-xs text-slate-500">File saat ini: <strong class="text-slate-800"><?php echo htmlspecialchars($doc['original_filename']); ?></strong> (<?php echo format_bytes($doc['file_size'], 2); ?>). Kosongkan jika tidak ingin mengganti file.</p>
                <input type="file" name="pdf_file" accept="application/pdf" class="text-xs text-slate-600">
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end space-x-3">
                <a href="<?php echo url('document-detail.php?id=' . $docId); ?>" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-700 text-sm font-semibold">
                    <?php echo __('btn_cancel'); ?>
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-md transition">
                    <?php echo __('btn_update'); ?>
                </button>
            </div>

        </form>
    </div>
</div>

<?php require_once dirname(__FILE__) . '/includes/footer.php'; ?>
