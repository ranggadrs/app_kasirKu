<?php
// includes/role.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Cek akses halaman. Kalau gak punya akses → tendang ke dashboard.
 */
function cek_akses($role_diizinkan) {
    if (!isset($_SESSION['role'])) {
        header("Location: ../auth/login.php");
        exit;
    }
    if (!in_array($_SESSION['role'], (array)$role_diizinkan)) {
        header("Location: ../pages/dashboard.php?error=akses");
        exit;
    }
}

function is_role($role) {
    return ($_SESSION['role'] ?? '') === $role;
}

function is_admin() { return is_role('admin'); }
function is_kasir() { return is_role('kasir'); }

/**
 * Cek apakah user boleh edit/hapus (admin only)
 */
function boleh_edit_hapus() {
    return is_admin();
}

/**
 * Set flash message + redirect
 */
function flash_redirect($pesan, $tipe, $url) {
    $_SESSION['flash_pesan'] = $pesan;
    $_SESSION['flash_tipe']  = $tipe;
    header("Location: $url");
    exit;
}

/**
 * Ambil flash message (kalau ada)
 */
function get_flash() {
    if (isset($_SESSION['flash_pesan'])) {
        $data = [
            'pesan' => $_SESSION['flash_pesan'],
            'tipe'  => $_SESSION['flash_tipe'],
        ];
        unset($_SESSION['flash_pesan']);
        unset($_SESSION['flash_tipe']);
        return $data;
    }
    return null;
}
?>