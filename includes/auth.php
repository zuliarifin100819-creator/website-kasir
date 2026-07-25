<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Memastikan pengguna sudah login. Jika belum, redirect ke halaman login.
 */
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . basePath() . 'login.php');
        exit;
    }
}

/**
 * Memastikan role pengguna sesuai dengan yang diizinkan.
 * Contoh: requireRole(['admin']);
 */
function requireRole(array $roles) {
    requireLogin();
    if (!in_array($_SESSION['role'], $roles, true)) {
        header('Location: ' . basePath() . 'dashboard.php');
        exit;
    }
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function currentUser() {
    return [
        'id'   => $_SESSION['user_id'] ?? null,
        'nama' => $_SESSION['nama'] ?? '',
        'role' => $_SESSION['role'] ?? '',
    ];
}

/**
 * Menghitung path relatif ke root aplikasi berdasarkan kedalaman folder saat ini,
 * supaya link (css/js/href) tetap benar baik dipanggil dari root maupun dari
 * subfolder seperti /kasir/, /menu/, dll.
 */
function basePath() {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
    $dir = dirname($script);
    // Hitung kedalaman folder dari root aplikasi (root ditandai oleh index.php di sini)
    // Pendekatan sederhana: file di subfolder satu tingkat (kasir/, menu/, dll) -> "../"
    $parts = array_filter(explode('/', trim($dir, '/')));
    $appFolders = ['kasir', 'menu', 'kategori', 'laporan', 'user'];
    $last = end($parts);
    if ($last !== false && in_array($last, $appFolders, true)) {
        return '../';
    }
    return './';
}

function rupiah($angka) {
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

function generateKodeTransaksi() {
    return 'TRX' . date('YmdHis') . rand(10, 99);
}
