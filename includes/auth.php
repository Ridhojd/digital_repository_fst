<?php
/**
 * Authentication Helpers & Access Control
 * Modern PHP 8.x Architecture
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/lang.php';

function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function current_user() {
    if (!is_logged_in()) {
        return null;
    }
    return [
        'id' => $_SESSION['user_id'],
        'name' => $_SESSION['user_name'] ?? 'User',
        'username' => $_SESSION['username'] ?? '',
        'email' => $_SESSION['user_email'] ?? '',
        'role' => $_SESSION['user_role'] ?? 'user',
        'study_program_id' => $_SESSION['user_prodi_id'] ?? null
    ];
}

function is_admin() {
    return is_logged_in() && ($_SESSION['user_role'] ?? '') === 'admin';
}

function require_login() {
    if (!is_logged_in()) {
        set_flash('warning', __('alert_login_required'));
        redirect('login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    }
}

function require_admin() {
    require_login();
    if (!is_admin()) {
        set_flash('error', __('alert_permission_denied'));
        redirect('index.php');
    }
}

function login_user($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_prodi_id'] = $user['study_program_id'];
}

function logout_user() {
    unset($_SESSION['user_id']);
    unset($_SESSION['user_name']);
    unset($_SESSION['username']);
    unset($_SESSION['user_email']);
    unset($_SESSION['user_role']);
    unset($_SESSION['user_prodi_id']);
}
