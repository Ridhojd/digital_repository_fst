<?php
/**
 * Halaman Registrasi Pengguna Baru
 * Fitur Utama 4.a.a
 * Modern PHP 8.x Architecture
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/lang.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$db = getDB();
$prodis = $db->query("SELECT * FROM study_programs ORDER BY id ASC")->fetchAll();

$errors = [];
$formData = [
    'name' => '',
    'email' => '',
    'username' => '',
    'study_program_id' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['name'] = sanitize($_POST['name'] ?? '');
    $formData['email'] = sanitize($_POST['email'] ?? '');
    $formData['username'] = sanitize($_POST['username'] ?? '');
    $formData['study_program_id'] = (int)($_POST['study_program_id'] ?? 0);
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if (empty($formData['name'])) $errors[] = 'Nama lengkap wajib diisi.';
    if (empty($formData['email']) || !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Alamat email tidak valid.';
    if (empty($formData['username'])) $errors[] = 'Username wajib diisi.';
    if (strlen($formData['username']) < 3) $errors[] = 'Username minimal 3 karakter.';
    if (strlen($password) < 6) $errors[] = 'Kata sandi minimal 6 karakter.';
    if ($password !== $passwordConfirm) $errors[] = 'Konfirmasi kata sandi tidak cocok.';
    if ($formData['study_program_id'] <= 0) $errors[] = 'Silakan pilih program studi FST Anda.';

    if (empty($errors)) {
        $check = $db->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
        $check->execute([$formData['email'], $formData['username']]);
        if ($check->fetch()) {
            $errors[] = 'Email atau username tersebut sudah terdaftar di sistem.';
        }
    }

    if (empty($errors)) {
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $insert = $db->prepare("
            INSERT INTO users (name, email, username, password, role, study_program_id)
            VALUES (?, ?, ?, ?, 'user', ?)
        ");
        $insert->execute([
            $formData['name'],
            $formData['email'],
            $formData['username'],
            $hashed,
            $formData['study_program_id']
        ]);

        set_flash('success', __('alert_register_success'));
        redirect('login.php');
    }
}

$pageTitle = 'Daftar Akun Baru';
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-lg mx-auto px-4 py-12">
    <div class="bg-white rounded-3xl border border-slate-200 shadow-xl p-8 sm:p-10">
        
        <div class="text-center mb-8">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-blue-700 to-indigo-600 text-white flex items-center justify-center mx-auto mb-3 shadow-md">
                <i data-lucide="user-plus" class="w-6 h-6"></i>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight"><?= __('auth_register_title') ?></h1>
            <p class="text-xs text-slate-500 mt-1"><?= __('auth_register_sub') ?></p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="p-4 mb-6 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 space-y-1">
                <div class="flex items-center space-x-2 font-bold text-xs">
                    <i data-lucide="alert-circle" class="w-4 h-4"></i>
                    <span>Pendaftaran gagal:</span>
                </div>
                <ul class="list-disc list-inside text-xs ml-2">
                    <?php foreach ($errors as $e): ?>
                        <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="<?= url('register.php') ?>" method="POST" class="space-y-4">
            
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5"><?= __('auth_fullname') ?></label>
                <input type="text" name="name" value="<?= htmlspecialchars($formData['name']) ?>" placeholder="Nama Lengkap & Gelar (jika ada)" class="w-full text-sm p-3 rounded-xl border border-slate-200 focus:outline-none focus:border-blue-500" required>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5"><?= __('auth_username') ?></label>
                    <input type="text" name="username" value="<?= htmlspecialchars($formData['username']) ?>" placeholder="contoh: budi_fst" class="w-full text-sm p-3 rounded-xl border border-slate-200 focus:outline-none focus:border-blue-500" required>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5"><?= __('auth_email') ?></label>
                    <input type="email" name="email" value="<?= htmlspecialchars($formData['email']) ?>" placeholder="budi@fst.ac.id" class="w-full text-sm p-3 rounded-xl border border-slate-200 focus:outline-none focus:border-blue-500" required>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5"><?= __('auth_prodi_select') ?></label>
                <select name="study_program_id" class="w-full text-sm p-3 rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-blue-500" required>
                    <option value="">-- Pilih Program Studi FST --</option>
                    <?php foreach ($prodis as $p): ?>
                        <option value="<?= $p['id'] ?>" <?= $formData['study_program_id'] == $p['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($p['code']) ?> - <?= htmlspecialchars($p['name_id']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5"><?= __('auth_password') ?></label>
                    <input type="password" name="password" placeholder="Min. 6 karakter" class="w-full text-sm p-3 rounded-xl border border-slate-200 focus:outline-none focus:border-blue-500" required>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5"><?= __('auth_confirm_password') ?></label>
                    <input type="password" name="password_confirm" placeholder="Ulangi kata sandi" class="w-full text-sm p-3 rounded-xl border border-slate-200 focus:outline-none focus:border-blue-500" required>
                </div>
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm shadow-md hover:shadow-lg transition flex items-center justify-center space-x-2 mt-2">
                <i data-lucide="check-circle" class="w-4 h-4"></i>
                <span><?= __('nav_register') ?></span>
            </button>
        </form>

        <div class="mt-6 text-center text-xs text-slate-500">
            <?= __('auth_have_account') ?> 
            <a href="<?= url('login.php') ?>" class="font-bold text-blue-600 hover:text-blue-700 underline"><?= __('auth_login_now') ?></a>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
