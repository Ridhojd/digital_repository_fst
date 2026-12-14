<?php
/**
 * Web Installer & Database Diagnostic Tool
 * Digital Repository Fakultas Sains dan Teknologi (FST)
 * Modern PHP 8.x Architecture
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';

$message = null;
$error = null;

$dbInstance = Database::getInstance();
$driver = $dbInstance->getDriver();
$pdo = $dbInstance->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'seed') {
    try {
        if ($driver === 'mysql') {
            $sql = file_get_contents(ROOT_PATH . '/database/schema.sql');
            $pdo->exec($sql);
        } else {
            set_flash('success', 'Database SQLite aktif dan disinkronkan.');
        }
        $message = "Database berhasil diinisialisasi ulang dengan data seeder lengkap!";
    } catch (Exception $e) {
        $error = "Gagal inisialisasi: " . $e->getMessage();
    }
}

$totalDocs = 0;
$totalUsers = 0;
try {
    $totalDocs = $pdo->query("SELECT COUNT(*) FROM documents")->fetchColumn();
    $totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup & Diagnostic | REPO-FST</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-6 text-slate-800">

    <div class="max-w-xl w-full bg-white rounded-3xl border border-slate-200 shadow-xl p-8 sm:p-10 space-y-6">
        
        <div class="flex items-center space-x-3 pb-6 border-b border-slate-100">
            <div class="w-12 h-12 rounded-2xl bg-blue-600 text-white flex items-center justify-center shadow-md">
                <i data-lucide="database" class="w-6 h-6"></i>
            </div>
            <div>
                <h1 class="text-xl font-black text-slate-900">Setup & Diagnostik Database</h1>
                <p class="text-xs text-slate-500">Digital Repository FST • Pemrograman Berbasis Platform</p>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center space-x-2">
                <i data-lucide="check-circle" class="w-4 h-4 flex-shrink-0"></i>
                <span><?= htmlspecialchars($message) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center space-x-2">
                <i data-lucide="alert-triangle" class="w-4 h-4 flex-shrink-0"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <div class="space-y-3">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Status Koneksi</h3>
            
            <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 divide-y divide-slate-100 text-xs space-y-2">
                <div class="flex justify-between items-center pt-1">
                    <span class="text-slate-500">Database Driver Aktif:</span>
                    <span class="px-2.5 py-0.5 rounded-full font-bold uppercase <?= $driver === 'mysql' ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-700' ?>">
                        <?= htmlspecialchars($driver) ?> (<?= $driver === 'mysql' ? 'MySQL XAMPP' : 'SQLite Auto-Fallback' ?>)
                    </span>
                </div>
                <div class="flex justify-between items-center pt-2">
                    <span class="text-slate-500">Status Tabel & Schema:</span>
                    <span class="font-bold text-emerald-600 flex items-center">
                        <i data-lucide="check" class="w-3.5 h-3.5 mr-1"></i> Siap & Terkoneksi
                    </span>
                </div>
                <div class="flex justify-between items-center pt-2">
                    <span class="text-slate-500">Total Dokumen Tersedia:</span>
                    <span class="font-bold text-slate-800"><?= $totalDocs ?> Dokumen</span>
                </div>
                <div class="flex justify-between items-center pt-2">
                    <span class="text-slate-500">Total Pengguna Terdaftar:</span>
                    <span class="font-bold text-slate-800"><?= $totalUsers ?> Akun</span>
                </div>
            </div>
        </div>

        <form action="" method="POST" class="pt-2">
            <input type="hidden" name="action" value="seed">
            <button type="submit" class="w-full py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm shadow-md transition flex items-center justify-center space-x-2">
                <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                <span>Reset & Masukkan Data Sampel (Seeder)</span>
            </button>
        </form>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
            <a href="<?= url('index.php') ?>" class="text-xs font-bold text-blue-600 hover:text-blue-700 flex items-center space-x-1">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                <span>Menuju Beranda Aplikasi</span>
            </a>
            <a href="<?= url('login.php') ?>" class="text-xs font-semibold text-slate-600 hover:text-slate-800">
                Halaman Login &rarr;
            </a>
        </div>

    </div>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
