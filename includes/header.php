<?php
/**
 * Header Component
 * Kompatibel dengan PHP 5.3, PHP 7.x, dan PHP 8.x
 */
require_once dirname(dirname(__FILE__)) . '/config/config.php';
require_once dirname(dirname(__FILE__)) . '/config/database.php';
require_once dirname(dirname(__FILE__)) . '/config/lang.php';
require_once dirname(dirname(__FILE__)) . '/includes/auth.php';

$currentUser = current_user();
$flash = get_flash();
$currentLang = current_lang();

// Get categories & study programs for navigation dropdowns
$db = getDB();
$navCategories = $db->query("SELECT * FROM categories ORDER BY id ASC")->fetchAll();
$navProdis = $db->query("SELECT * FROM study_programs ORDER BY id ASC")->fetchAll();
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$isDashboardActive = in_array($currentPage, ['dashboard.php', 'admin-docs.php', 'admin-users.php'], true);
?>
<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>" class="h-full bg-slate-50 text-slate-800 antialiased">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - ' : ''; ?><?php echo __('app_name'); ?> | <?php echo __('faculty_name'); ?></title>
    
    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS (CDN) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                    },
                    colors: {
                        primary: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            200: '#bfdbfe',
                            300: '#93c5fd',
                            400: '#60a5fa',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                        }
                    }
                }
            }
        }
    </script>
    
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <!-- Chart.js for Dashboard -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        .glass-header {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }
        .hero-gradient {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 50%, #0369a1 100%);
        }
        .nav-dropdown-panel {
            opacity: 0;
            visibility: hidden;
            transform: translateY(6px);
            transition: opacity 0.16s ease, transform 0.16s ease, visibility 0.16s ease;
        }
        .nav-dropdown:hover .nav-dropdown-panel,
        .nav-dropdown.is-open .nav-dropdown-panel {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
    </style>
</head>
<body class="flex flex-col min-h-full selection:bg-blue-600 selection:text-white">

    <!-- Main Navigation Header -->
    <header class="glass-header sticky top-0 z-40 border-b border-slate-200/80 shadow-[0_1px_12px_rgba(15,23,42,0.06)] transition-all duration-200">
        <!-- Subtle Top Faculty Accent Line -->
        <div class="h-[3px] w-full bg-gradient-to-r from-amber-400 via-blue-600 to-indigo-700"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-[68px] gap-4">
                
                <!-- Brand & FST Logo -->
                <a href="<?php echo url('index.php'); ?>" class="flex items-center gap-3 group flex-shrink-0">
                    <div class="relative flex-shrink-0">
                        <img
                            src="<?php echo url('assets/images/logo-fst.jpg'); ?>"
                            alt="Logo Fakultas Sains dan Teknologi UIN Jakarta"
                            class="w-11 h-11 rounded-full object-cover bg-white p-0.5 ring-2 ring-amber-400/70 shadow-sm group-hover:scale-105 group-hover:ring-blue-500 transition-all duration-200"
                        >
                    </div>
                    <div class="leading-tight">
                        <div class="flex items-center gap-1.5">
                            <span class="font-extrabold text-lg tracking-tight text-slate-900">
                                <span class="text-blue-700">REPO</span>-FST
                            </span>
                            <span class="hidden xl:inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200/80">
                                UIN JKT
                            </span>
                        </div>
                        <div class="text-[11px] font-medium text-slate-500 tracking-wide mt-0.5 hidden sm:block">
                            <?php echo __('faculty_name'); ?>
                        </div>
                    </div>
                </a>

                <!-- Desktop Pill Navigation -->
                <nav class="hidden lg:flex items-center bg-slate-100/85 border border-slate-200/70 p-1 rounded-2xl gap-0.5">
                    <a href="<?php echo url('index.php'); ?>" class="px-3.5 py-1.5 rounded-xl text-[13px] font-semibold transition flex items-center gap-1.5 <?php echo $currentPage === 'index.php' ? 'bg-white text-blue-700 shadow-sm ring-1 ring-slate-200/70' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60'; ?>">
                        <i data-lucide="home" class="w-3.5 h-3.5"></i>
                        <span><?php echo __('nav_home'); ?></span>
                    </a>

                    <a href="<?php echo url('browse.php'); ?>" class="px-3.5 py-1.5 rounded-xl text-[13px] font-semibold transition flex items-center gap-1.5 <?php echo $currentPage === 'browse.php' ? 'bg-white text-blue-700 shadow-sm ring-1 ring-slate-200/70' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60'; ?>">
                        <i data-lucide="compass" class="w-3.5 h-3.5"></i>
                        <span><?php echo $currentLang === 'en' ? 'Repository' : 'Katalog'; ?></span>
                    </a>

                    <!-- Dropdown Kategori -->
                    <div class="relative nav-dropdown">
                        <button type="button" onclick="toggleNavDropdown(this)" class="px-3.5 py-1.5 rounded-xl text-[13px] font-semibold text-slate-600 hover:text-slate-900 hover:bg-white/60 transition inline-flex items-center gap-1">
                            <span><?php echo __('nav_categories'); ?></span>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-150"></i>
                        </button>
                        <div class="nav-dropdown-panel absolute left-0 top-full pt-2 w-60 z-50">
                            <div class="bg-white rounded-2xl shadow-xl shadow-slate-900/10 border border-slate-200/80 p-2">
                                <div class="px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                    <?php echo __('nav_categories'); ?>
                                </div>
                                <?php foreach ($navCategories as $cat): ?>
                                    <a href="<?php echo url('browse.php?category=' . $cat['id']); ?>" class="flex items-center justify-between px-3 py-2 rounded-xl text-[13px] font-medium text-slate-700 hover:bg-blue-50 hover:text-blue-700 transition group/item">
                                        <span><?php echo htmlspecialchars($currentLang === 'en' ? $cat['name_en'] : $cat['name_id']); ?></span>
                                        <i data-lucide="arrow-up-right" class="w-3.5 h-3.5 text-slate-300 group-hover/item:text-blue-600 transition"></i>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Dropdown Program Studi FST (2-Kolom Rapi) -->
                    <div class="relative nav-dropdown">
                        <button type="button" onclick="toggleNavDropdown(this)" class="px-3.5 py-1.5 rounded-xl text-[13px] font-semibold text-slate-600 hover:text-slate-900 hover:bg-white/60 transition inline-flex items-center gap-1">
                            <span><?php echo __('nav_prodi'); ?></span>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-150"></i>
                        </button>
                        <div class="nav-dropdown-panel absolute left-1/2 -translate-x-1/2 top-full pt-2 w-[430px] z-50">
                            <div class="bg-white rounded-2xl shadow-xl shadow-slate-900/10 border border-slate-200/80 p-3">
                                <div class="px-2 pb-2 mb-1 border-b border-slate-100 flex items-center justify-between">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">8 Program Studi FST</span>
                                    <a href="<?php echo url('browse.php'); ?>" class="text-[11px] font-semibold text-blue-600 hover:underline">Lihat Semua</a>
                                </div>
                                <div class="grid grid-cols-2 gap-1">
                                    <?php foreach ($navProdis as $prodi): ?>
                                        <a href="<?php echo url('browse.php?prodi=' . $prodi['id']); ?>" class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium text-slate-700 hover:bg-blue-50 hover:text-blue-700 transition">
                                            <span class="px-1.5 py-1 min-w-[44px] text-center rounded-lg bg-slate-100 text-slate-700 text-[10px] font-extrabold tracking-tight">
                                                <?php echo htmlspecialchars($prodi['code']); ?>
                                            </span>
                                            <span class="truncate"><?php echo htmlspecialchars($currentLang === 'en' ? $prodi['name_en'] : $prodi['name_id']); ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Dashboard Link (Role-aware) -->
                    <a href="<?php echo url('dashboard.php'); ?>" class="px-3.5 py-1.5 rounded-xl text-[13px] font-semibold transition flex items-center gap-1.5 <?php echo $isDashboardActive ? 'bg-white text-blue-700 shadow-sm ring-1 ring-slate-200/70' : 'text-slate-600 hover:text-slate-900 hover:bg-white/60'; ?>">
                        <i data-lucide="<?php echo is_admin() ? 'shield-check' : 'layout-dashboard'; ?>" class="w-3.5 h-3.5 <?php echo is_admin() ? 'text-amber-600' : ''; ?>"></i>
                        <span><?php echo is_admin() ? 'Admin Hub' : __('nav_dashboard'); ?></span>
                    </a>
                </nav>

                <!-- Right Side Utilities & User Actions -->
                <div class="flex items-center gap-2 sm:gap-2.5 flex-shrink-0">

                    <!-- Language Switcher Compact -->
                    <div class="hidden sm:flex items-center bg-slate-100 border border-slate-200/80 rounded-xl p-0.5">
                        <a href="<?php echo url('lang_switch.php?lang=id'); ?>" class="px-2 py-1 rounded-lg text-[11px] font-bold transition <?php echo $currentLang === 'id' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-500 hover:text-slate-800'; ?>">
                            ID
                        </a>
                        <a href="<?php echo url('lang_switch.php?lang=en'); ?>" class="px-2 py-1 rounded-lg text-[11px] font-bold transition <?php echo $currentLang === 'en' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-500 hover:text-slate-800'; ?>">
                            EN
                        </a>
                    </div>
                    
                    <!-- Tombol Unggah Dokumen -->
                    <a href="<?php echo url('upload.php'); ?>" class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-gradient-to-r from-blue-600 to-indigo-600 text-white shadow-sm shadow-blue-600/20 hover:from-blue-700 hover:to-indigo-700 hover:shadow-md transition active:scale-95">
                        <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                        <span><?php echo $currentLang === 'en' ? 'Upload' : 'Unggah'; ?></span>
                    </a>

                    <?php if ($currentUser): ?>
                        <!-- User Profile Dropdown -->
                        <div class="relative nav-dropdown">
                            <button type="button" onclick="toggleNavDropdown(this)" class="flex items-center gap-2.5 pl-1.5 pr-2.5 py-1 rounded-xl border border-slate-200/80 bg-white hover:bg-slate-50 hover:border-slate-300 transition shadow-xs">
                                <div class="w-8 h-8 rounded-lg <?php echo is_admin() ? 'bg-gradient-to-tr from-slate-900 to-indigo-800 ring-2 ring-amber-400/60' : 'bg-gradient-to-tr from-blue-600 to-cyan-500'; ?> text-white flex items-center justify-center font-bold text-xs shadow-sm">
                                    <?php echo strtoupper(substr($currentUser['name'], 0, 1)); ?>
                                </div>
                                <div class="hidden md:block text-left leading-tight">
                                    <div class="text-xs font-bold text-slate-800 truncate max-w-[110px]">
                                        <?php echo htmlspecialchars($currentUser['name']); ?>
                                    </div>
                                    <div class="text-[10px] font-semibold <?php echo is_admin() ? 'text-amber-600' : 'text-emerald-600'; ?> uppercase tracking-wide">
                                        <?php echo is_admin() ? 'Administrator' : 'Member FST'; ?>
                                    </div>
                                </div>
                                <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400"></i>
                            </button>

                            <!-- Dropdown Menu -->
                            <div class="nav-dropdown-panel absolute right-0 top-full pt-2 w-60 z-50">
                                <div class="bg-white rounded-2xl shadow-xl shadow-slate-900/10 border border-slate-200/80 py-2">
                                    <div class="px-4 py-2.5 border-b border-slate-100">
                                        <div class="flex items-center justify-between gap-2">
                                            <p class="text-xs font-bold text-slate-900 truncate"><?php echo htmlspecialchars($currentUser['name']); ?></p>
                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase <?php echo is_admin() ? 'bg-amber-100 text-amber-800' : 'bg-blue-50 text-blue-700'; ?>">
                                                <?php echo htmlspecialchars($currentUser['role']); ?>
                                            </span>
                                        </div>
                                        <p class="text-[11px] text-slate-400 truncate mt-0.5"><?php echo htmlspecialchars($currentUser['email']); ?></p>
                                    </div>
                                    
                                    <div class="p-1.5 space-y-0.5">
                                        <a href="<?php echo url('dashboard.php'); ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 hover:bg-blue-50 hover:text-blue-700 transition">
                                            <i data-lucide="layout-dashboard" class="w-4 h-4 text-slate-400"></i>
                                            <span><?php echo is_admin() ? 'Dashboard Admin' : 'Dashboard Saya'; ?></span>
                                        </a>

                                        <a href="<?php echo url('bookmarks.php'); ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 hover:bg-blue-50 hover:text-blue-700 transition">
                                            <i data-lucide="bookmark" class="w-4 h-4 text-slate-400"></i>
                                            <span><?php echo __('nav_bookmarks'); ?></span>
                                        </a>

                                        <a href="<?php echo url('history.php'); ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 hover:bg-blue-50 hover:text-blue-700 transition">
                                            <i data-lucide="clock" class="w-4 h-4 text-slate-400"></i>
                                            <span><?php echo __('nav_history'); ?></span>
                                        </a>

                                        <?php if (is_admin()): ?>
                                            <div class="my-1.5 border-t border-slate-100"></div>
                                            <div class="px-3 py-1 text-[10px] font-extrabold uppercase tracking-wider text-amber-600">Panel Administrator</div>
                                            <a href="<?php echo url('admin-docs.php'); ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 hover:bg-amber-50 hover:text-amber-800 transition">
                                                <i data-lucide="file-cog" class="w-4 h-4 text-amber-500"></i>
                                                <span><?php echo __('nav_manage_docs'); ?></span>
                                            </a>
                                            <a href="<?php echo url('admin-users.php'); ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 hover:bg-amber-50 hover:text-amber-800 transition">
                                                <i data-lucide="users" class="w-4 h-4 text-amber-500"></i>
                                                <span><?php echo __('nav_manage_users'); ?></span>
                                            </a>
                                        <?php endif; ?>

                                        <div class="my-1.5 border-t border-slate-100"></div>
                                        <a href="<?php echo url('logout.php'); ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-rose-600 hover:bg-rose-50 transition">
                                            <i data-lucide="log-out" class="w-4 h-4 text-rose-500"></i>
                                            <span><?php echo __('nav_logout'); ?></span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Login & Register Links -->
                        <div class="hidden sm:flex items-center gap-1.5">
                            <a href="<?php echo url('login.php'); ?>" class="px-3.5 py-2 text-xs font-bold text-slate-700 hover:text-blue-700 hover:bg-slate-100 rounded-xl transition">
                                <?php echo __('nav_login'); ?>
                            </a>
                            <a href="<?php echo url('register.php'); ?>" class="px-3.5 py-2 text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 rounded-xl shadow-sm transition">
                                <?php echo __('nav_register'); ?>
                            </a>
                        </div>
                    <?php endif; ?>

                    <!-- Mobile Menu Button -->
                    <button id="mobileMenuBtn" type="button" class="lg:hidden p-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-100 transition">
                        <i data-lucide="menu" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Menu Drawer -->
        <div id="mobileMenu" class="hidden lg:hidden border-t border-slate-200 bg-white px-4 pt-3 pb-6 space-y-2 shadow-lg">
            <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Navigasi Menu</span>
                <div class="flex items-center bg-slate-100 rounded-lg p-0.5">
                    <a href="<?php echo url('lang_switch.php?lang=id'); ?>" class="px-2.5 py-1 rounded-md text-[11px] font-bold <?php echo $currentLang === 'id' ? 'bg-white text-blue-700 shadow-xs' : 'text-slate-500'; ?>">ID</a>
                    <a href="<?php echo url('lang_switch.php?lang=en'); ?>" class="px-2.5 py-1 rounded-md text-[11px] font-bold <?php echo $currentLang === 'en' ? 'bg-white text-blue-700 shadow-xs' : 'text-slate-500'; ?>">EN</a>
                </div>
            </div>

            <a href="<?php echo url('index.php'); ?>" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-sm font-semibold <?php echo $currentPage === 'index.php' ? 'bg-blue-50 text-blue-700' : 'text-slate-700 hover:bg-slate-100'; ?>">
                <i data-lucide="home" class="w-4 h-4"></i>
                <span><?php echo __('nav_home'); ?></span>
            </a>
            <a href="<?php echo url('browse.php'); ?>" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-sm font-semibold <?php echo $currentPage === 'browse.php' ? 'bg-blue-50 text-blue-700' : 'text-slate-700 hover:bg-slate-100'; ?>">
                <i data-lucide="compass" class="w-4 h-4"></i>
                <span><?php echo __('nav_browse'); ?></span>
            </a>
            <a href="<?php echo url('dashboard.php'); ?>" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-sm font-semibold <?php echo $isDashboardActive ? 'bg-blue-50 text-blue-700' : 'text-slate-700 hover:bg-slate-100'; ?>">
                <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                <span><?php echo is_admin() ? 'Dashboard Admin' : __('nav_dashboard'); ?></span>
            </a>
            <a href="<?php echo url('upload.php'); ?>" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-blue-600 to-indigo-600">
                <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                <span><?php echo __('nav_upload'); ?></span>
            </a>

            <?php if ($currentUser): ?>
                <a href="<?php echo url('bookmarks.php'); ?>" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-100">
                    <i data-lucide="bookmark" class="w-4 h-4"></i>
                    <span><?php echo __('nav_bookmarks'); ?></span>
                </a>
                <a href="<?php echo url('history.php'); ?>" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-100">
                    <i data-lucide="clock" class="w-4 h-4"></i>
                    <span><?php echo __('nav_history'); ?></span>
                </a>
                <?php if (is_admin()): ?>
                    <div class="pt-1 border-t border-slate-100">
                        <div class="px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-amber-600">Admin Control</div>
                        <a href="<?php echo url('admin-docs.php'); ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-sm font-semibold text-slate-700 hover:bg-amber-50">
                            <i data-lucide="file-cog" class="w-4 h-4 text-amber-500"></i>
                            <span><?php echo __('nav_manage_docs'); ?></span>
                        </a>
                        <a href="<?php echo url('admin-users.php'); ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-sm font-semibold text-slate-700 hover:bg-amber-50">
                            <i data-lucide="users" class="w-4 h-4 text-amber-500"></i>
                            <span><?php echo __('nav_manage_users'); ?></span>
                        </a>
                    </div>
                <?php endif; ?>
                <a href="<?php echo url('logout.php'); ?>" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-sm font-semibold text-rose-600 hover:bg-rose-50">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                    <span><?php echo __('nav_logout'); ?></span>
                </a>
            <?php else: ?>
                <div class="pt-2 border-t border-slate-100 flex gap-2">
                    <a href="<?php echo url('login.php'); ?>" class="flex-1 text-center py-2.5 text-sm font-bold text-slate-700 bg-slate-100 rounded-xl">
                        <?php echo __('nav_login'); ?>
                    </a>
                    <a href="<?php echo url('register.php'); ?>" class="flex-1 text-center py-2.5 text-sm font-bold text-white bg-blue-600 rounded-xl">
                        <?php echo __('nav_register'); ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <!-- Flash Notifications Container -->
    <?php if ($flash): ?>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
            <?php 
                $alertBg = 'bg-blue-50 border-blue-200 text-blue-800';
                $iconName = 'info';
                if ($flash['type'] === 'success') {
                    $alertBg = 'bg-emerald-50 border-emerald-200 text-emerald-800';
                    $iconName = 'check-circle-2';
                } elseif ($flash['type'] === 'error') {
                    $alertBg = 'bg-rose-50 border-rose-200 text-rose-800';
                    $iconName = 'alert-triangle';
                } elseif ($flash['type'] === 'warning') {
                    $alertBg = 'bg-amber-50 border-amber-200 text-amber-800';
                    $iconName = 'alert-circle';
                }
            ?>
            <div class="flex items-center justify-between p-4 rounded-xl border <?php echo $alertBg; ?> shadow-sm animate-fade-in" id="flashAlert">
                <div class="flex items-center space-x-3">
                    <i data-lucide="<?php echo $iconName; ?>" class="w-5 h-5 flex-shrink-0"></i>
                    <p class="text-sm font-medium"><?php echo htmlspecialchars($flash['message']); ?></p>
                </div>
                <button onclick="document.getElementById('flashAlert').remove()" class="text-slate-400 hover:text-slate-600 transition">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        </div>
    <?php endif; ?>

    <main class="flex-grow">
