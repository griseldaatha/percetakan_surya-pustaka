<?php
require_once 'db.php';
require_once __DIR__ . '/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Mencegah caching halaman ber-auth agar tombol Back tidak memunculkan konten lama
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$nama = $_SESSION['nama'] ?? 'User';

/**
 * Helper RBAC (Role-Based Access Control)
 */
function requireRole(array $roles) {
    if (!isset($_SESSION['role'])) {
        header('Location: index.php');
        exit;
    }

    if (!in_array($_SESSION['role'], $roles, true)) {
        $_SESSION['error'] = 'Anda tidak memiliki hak akses ke halaman tersebut.';
        if ($_SESSION['role'] == 'sales') {
            $redirect = 'input_order.php';
        } else {
            $redirect = 'dashboard.php';
        }
        header("Location: $redirect");
        exit;
    }
}

// Ambil tim user (jika belum ada di session)
if (!isset($_SESSION['tim'])) {
    $q = $conn->query("SELECT tim FROM users WHERE user_id = '$user_id'");
    if ($q && $q->num_rows > 0) {
        $_SESSION['tim'] = $q->fetch_assoc()['tim'];
    } else {
        $_SESSION['tim'] = 'Semua'; // fallback aman
    }
}
$tim_user = $_SESSION['tim'];

// Auto logout
$q = $conn->query("SELECT `value` FROM pengaturan WHERE `key`='auto_logout_menit'");
$timeout = ($q->num_rows > 0) ? (int)$q->fetch_assoc()['value'] * 60 : 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
    session_unset();
    session_destroy();
    header('Location: index.php?timeout=1');
    exit;
}
$_SESSION['last_activity'] = time();

/**
 * Mengembalikan string WHERE untuk filter tim.
 * Syarat: tabel orders sudah JOIN master_produk dengan alias 'p'.
 * Jika user adalah sales atau tim='Semua', tidak ada filter.
 */
function getTimFilter() {
    $role = $_SESSION['role'];
    $tim = $_SESSION['tim'] ?? 'Semua';

    // Sales tidak dibatasi tim (hanya bisa lihat order yang dibuatnya? Nanti ditambahkan di file masing-masing)
    if ($role == 'sales' || $tim == 'Semua') {
        return "";
    }
    return " AND (p.tim = 'Semua' OR p.tim = '$tim')";
}
