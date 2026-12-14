<?php
/**
 * Panel Manajemen Pengguna & Hak Akses (Admin & Pengguna)
 * Fitur Utama 4.a.h
 * Kompatibel dengan PHP 5.3, PHP 7.x, dan PHP 8.x
 */

require_once dirname(__FILE__) . '/config/config.php';
require_once dirname(__FILE__) . '/config/database.php';
require_once dirname(__FILE__) . '/config/lang.php';
require_once dirname(__FILE__) . '/includes/auth.php';

require_admin();
$db = getDB();
$currentUser = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_role') {
    $targetUserId = (int)$_POST['user_id'];
    $newRole = sanitize($_POST['role']);

    if ($targetUserId === (int)$currentUser['id']) {
        set_flash('error', 'Anda tidak dapat mengubah role akun admin Anda sendiri.');
    } elseif (in_array($newRole, array('admin', 'user'))) {
        $updateStmt = $db->prepare("UPDATE users SET role = ? WHERE id = ?");
        $updateStmt->execute(array($newRole, $targetUserId));
        set_flash('success', 'Hak akses pengguna berhasil diperbarui!');
    }
    redirect('admin-users.php');
}

$pageTitle = 'Kelola Pengguna - Admin';
require_once dirname(__FILE__) . '/includes/header.php';

$usersStmt = $db->query("
    SELECT u.*, sp.code AS prodi_code, sp.name_id AS prodi_name,
           (SELECT COUNT(*) FROM documents WHERE user_id = u.id) AS total_uploads
    FROM users u
    LEFT JOIN study_programs sp ON u.study_program_id = sp.id
    ORDER BY u.id ASC
");
$users = $usersStmt->fetchAll();
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center space-x-2 text-xs font-bold uppercase tracking-wider text-blue-600 mb-1">
                <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                <span>Administrator Central</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Manajemen Hak Akses Pengguna</h1>
            <p class="text-xs text-slate-500">Kelola akun terdaftar, otorisasi peran (Admin / Pengguna), dan riwayat sivitas</p>
        </div>
        <div class="flex items-center space-x-2">
            <a href="<?php echo url('admin-docs.php'); ?>" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold transition flex items-center space-x-1">
                <i data-lucide="files" class="w-4 h-4"></i>
                <span>Kelola Dokumen</span>
            </a>
        </div>
    </div>

    <!-- Users Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-700 font-bold uppercase tracking-wider text-[11px] border-b border-slate-100">
                    <tr>
                        <th class="px-6 py-3.5">ID</th>
                        <th class="px-6 py-3.5">Pengguna</th>
                        <th class="px-6 py-3.5">Email Kampus</th>
                        <th class="px-6 py-3.5">Program Studi</th>
                        <th class="px-6 py-3.5 text-center">Total Dokumen</th>
                        <th class="px-6 py-3.5 text-center">Peran / Hak Akses</th>
                        <th class="px-6 py-3.5 text-right">Ubah Hak Akses</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($users as $u): ?>
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-6 py-4 font-mono font-bold text-slate-400">#<?php echo $u['id']; ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center space-x-3">
                                    <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-blue-600 to-indigo-600 text-white font-bold text-xs flex items-center justify-center">
                                        <?php echo strtoupper(substr($u['name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-900"><?php echo htmlspecialchars($u['name']); ?></div>
                                        <div class="text-[11px] text-slate-400">@<?php echo htmlspecialchars($u['username']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-slate-600 font-mono text-[11px]">
                                <?php echo htmlspecialchars($u['email']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ($u['prodi_code']): ?>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700">
                                        <?php echo htmlspecialchars($u['prodi_code']); ?> - <?php echo htmlspecialchars($u['prodi_name']); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-slate-400 italic">Pusat / FST</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap font-bold text-slate-700">
                                <?php echo $u['total_uploads']; ?> berkas
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider <?php echo $u['role'] === 'admin' ? 'bg-purple-100 text-purple-700 border border-purple-200' : 'bg-slate-100 text-slate-600'; ?>">
                                    <?php echo htmlspecialchars($u['role']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <?php if ($u['id'] != $currentUser['id']): ?>
                                    <form action="<?php echo url('admin-users.php'); ?>" method="POST" class="inline-flex items-center space-x-1">
                                        <input type="hidden" name="action" value="toggle_role">
                                        <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                        <select name="role" onchange="this.form.submit()" class="text-[11px] rounded-lg border border-slate-200 py-1 px-2 bg-white text-slate-700 cursor-pointer focus:outline-none focus:border-blue-500">
                                            <option value="user" <?php echo $u['role'] === 'user' ? 'selected' : ''; ?>>Pengguna (User)</option>
                                            <option value="admin" <?php echo $u['role'] === 'admin' ? 'selected' : ''; ?>>Administrator</option>
                                        </select>
                                    </form>
                                <?php else: ?>
                                    <span class="text-[10px] text-slate-400 italic">Akun Anda</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php require_once dirname(__FILE__) . '/includes/footer.php'; ?>
