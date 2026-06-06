<?php
// logout.php
require_once __DIR__ . '/includes/functions.php';

// Hapus semua data session
$_SESSION = array();

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

// Mulai session baru hanya untuk mengirim flash message logout
session_start();
set_flash_message('success', 'Anda telah berhasil keluar dari sistem.');

header("Location: index.php");
exit;
?>
