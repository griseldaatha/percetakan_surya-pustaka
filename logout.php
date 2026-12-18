<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Catat log aktivitas logout jika user masih login
if (isset($_SESSION['user_id'])) {
    logAktivitas($conn, $_SESSION['user_id'], $_SESSION['role'], 'Logout');
}

// Hancurkan semua data sesi
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 3600,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}
session_unset();
session_destroy();

// Redirect ke halaman login dengan parameter
header('Location: index.php?logout=1');
exit;