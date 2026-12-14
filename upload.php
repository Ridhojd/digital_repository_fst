<?php
/**
 * Upload Dokumen Akademik Baru (Create)
 * Fitur Utama 4.a.b & 4.a.c
 * Kompatibel dengan PHP 5.3, PHP 7.x, dan PHP 8.x
 */

require_once dirname(__FILE__) . '/config/config.php';
require_once dirname(__FILE__) . '/config/database.php';
require_once dirname(__FILE__) . '/config/lang.php';
require_once dirname(__FILE__) . '/includes/auth.php';
require_once dirname(__FILE__) . '/includes/pdf_helper.php';

require_login();
$currentUser = current_user();
$db = getDB();

$categories = $db->query("SELECT * FROM categories ORDER BY id ASC")->fetchAll();
$prodis = $db->query("SELECT * FROM study_programs ORDER BY id ASC")->fetchAll();

$errors = array();
$formData = array(
    'title' => '',
    'authors' => isset($currentUser['name']) ? $currentUser['name'] : '',
    'year' => date('Y'),
    'category_id' => '',
    'study_program_id' => isset($currentUser['study_program_id']) ? $currentUser['study_program_id'] : '',
    'abstract' => '',
    'keywords' => ''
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

    if (!isset($_FILES['pdf_file']) || $_FILES['pdf_file']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'File dokumen PDF wajib diunggah.';
    } else {
        $file = $_FILES['pdf_file'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if ($ext !== 'pdf') {
            $errors[] = 'Berkas yang diunggah harus berformat PDF (.pdf).';
        }
        if ($file['size'] > MAX_FILE_SIZE) {
            $errors[] = 'Ukuran file melebihi batas maksimal 25 MB.';
        }
    }

    if (empty($errors)) {
        $originalName = $file['name'];
        $newFilename = 'doc_' . time() . '_' . substr(md5(uniqid(mt_rand(), true)), 0, 8) . '.pdf';
        $destPath = UPLOAD_DIR . $newFilename;
        $relPath = 'uploads/documents/' . $newFilename;

        if (move_uploaded_file($file['tmp_name'], $destPath)) {
            $fileSize = filesize($destPath);

            $insertSql = "
                INSERT INTO documents 
                (title, authors, year, abstract, keywords, category_id, study_program_id, user_id, file_path, file_size, original_filename) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ";
            $stmt = $db->prepare($insertSql);
            $stmt->execute(array(
                $formData['title'],
                $formData['authors'],
                $formData['year'],
                $formData['abstract'],
                $formData['keywords'],
                $formData['category_id'],
                $formData['study_program_id'],
                $currentUser['id'],
                $relPath,
                $fileSize,
                $originalName
            ));

            $newDocId = $db->lastInsertId();
            set_flash('success', __('alert_upload_success'));
            redirect('document-detail.php?id=' . $newDocId);
        } else {
            $errors[] = 'Gagal menyimpan file ke server. Periksa hak akses folder uploads.';
        }
    }
}

$pageTitle = 'Unggah Dokumen';
require_once dirname(__FILE__) . '/includes/header.php';
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    
    <nav class="flex items-center space-x-2 text-xs text-slate-500 mb-6">
        <a href="<?php echo url('index.php'); ?>" class="hover:text-blue-600 transition flex items-center">
            <i data-lucide="home" class="w-3.5 h-3.5 mr-1"></i>
            <span><?php echo __('nav_home'); ?></span>
        </a>
        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-400"></i>
        <span class="text-slate-800 font-semibold"><?php echo __('nav_upload'); ?></span>
    </nav>

    <div class="bg-gradient-to-r from-blue-700 to-indigo-800 rounded-3xl p-6 sm:p-8 text-white shadow-lg mb-8">
        <div class="flex items-center space-x-3 mb-2">
            <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center text-white backdrop-blur-md">
                <i data-lucide="file-up" class="w-5 h-5 text-blue-200"></i>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight"><?php echo __('nav_upload'); ?></h1>
        </div>
        <p class="text-xs sm:text-sm text-blue-100 max-w-2xl font-light">
            Publikasikan karya ilmiah, jurnal, skripsi, atau laporan hasil penelitian Anda ke dalam repositori resmi Fakultas Sains dan Teknologi.
        </p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="p-4 mb-6 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 space-y-1">
            <div class="flex items-center space-x-2 font-bold text-sm">
                <i data-lucide="alert-circle" class="w-4 h-4"></i>
                <span>Terdapat kesalahan pada input formulir:</span>
            </div>
            <ul class="list-disc list-inside text-xs space-y-0.5 ml-2">
                <?php foreach ($errors as $err): ?>
                    <li><?php echo htmlspecialchars($err); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-10 shadow-sm">
        <form action="<?php echo url('upload.php'); ?>" method="POST" enctype="multipart/form-data" class="space-y-6">
            
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    <?php echo __('form_title'); ?> <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="title" value="<?php echo htmlspecialchars($formData['title']); ?>" placeholder="Contoh: Implementasi Artificial Intelligence untuk Prediksi..." class="w-full text-sm p-3 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition" required>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        <?php echo __('form_authors'); ?> <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="authors" value="<?php echo htmlspecialchars($formData['authors']); ?>" placeholder="Contoh: Dr. Budi Santoso, Ahmad Fauzi" class="w-full text-sm p-3 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition" required>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        <?php echo __('form_year'); ?> <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" name="year" min="1990" max="<?php echo date('Y') + 1; ?>" value="<?php echo htmlspecialchars($formData['year']); ?>" class="w-full text-sm p-3 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition" required>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        <?php echo __('form_category'); ?> <span class="text-rose-500">*</span>
                    </label>
                    <select name="category_id" class="w-full text-sm p-3 rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-blue-500 transition" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo $formData['category_id'] == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name_id']); ?> (<?php echo htmlspecialchars($cat['name_en']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        <?php echo __('form_prodi'); ?> <span class="text-rose-500">*</span>
                    </label>
                    <select name="study_program_id" class="w-full text-sm p-3 rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-blue-500 transition" required>
                        <option value="">-- Pilih Program Studi FST --</option>
                        <?php foreach ($prodis as $p): ?>
                            <option value="<?php echo $p['id']; ?>" <?php echo $formData['study_program_id'] == $p['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($p['code']); ?> - <?php echo htmlspecialchars($p['name_id']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    <?php echo __('form_abstract'); ?> <span class="text-rose-500">*</span>
                </label>
                <textarea name="abstract" rows="5" placeholder="Tuliskan intisari atau abstrak lengkap dari dokumen karya ilmiah..." class="w-full text-sm p-3 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition leading-relaxed" required><?php echo htmlspecialchars($formData['abstract']); ?></textarea>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    <?php echo __('form_keywords'); ?>
                </label>
                <input type="text" name="keywords" value="<?php echo htmlspecialchars($formData['keywords']); ?>" placeholder="Contoh: Machine Learning, Neural Networks, IoT, Cloud Computing" class="w-full text-sm p-3 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
            </div>

            <div class="pt-2">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    <?php echo __('form_pdf_file'); ?> <span class="text-rose-500">*</span>
                </label>
                <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-slate-300 border-dashed rounded-2xl hover:border-blue-500 transition bg-slate-50/50">
                    <div class="space-y-2 text-center">
                        <i data-lucide="file-text" class="mx-auto h-12 w-12 text-slate-400"></i>
                        <div class="flex text-sm text-slate-600 justify-center">
                            <label for="pdf_file" class="relative cursor-pointer bg-white rounded-md font-bold text-blue-600 hover:text-blue-500 focus-within:outline-none">
                                <span>Pilih berkas dokumen PDF</span>
                                <input id="pdf_file" name="pdf_file" type="file" accept="application/pdf" class="sr-only" required onchange="showFileName(this)">
                            </label>
                        </div>
                        <p class="text-xs text-slate-500" id="fileChosenText">Maksimal ukuran file 25 MB. Hanya menerima ekstensi .pdf</p>
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end space-x-3">
                <a href="<?php echo url('browse.php'); ?>" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-50 text-sm font-semibold transition">
                    <?php echo __('btn_cancel'); ?>
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-md hover:shadow-lg transition flex items-center space-x-1.5">
                    <i data-lucide="cloud-upload" class="w-4 h-4"></i>
                    <span><?php echo __('btn_save'); ?></span>
                </button>
            </div>

        </form>
    </div>

</div>

<script>
    function showFileName(input) {
        var textElement = document.getElementById('fileChosenText');
        if (input.files && input.files[0]) {
            textElement.innerHTML = '<span class="font-bold text-emerald-600">File dipilih: ' + input.files[0].name + ' (' + (input.files[0].size / 1024 / 1024).toFixed(2) + ' MB)</span>';
        }
    }
</script>

<?php require_once dirname(__FILE__) . '/includes/footer.php'; ?>
