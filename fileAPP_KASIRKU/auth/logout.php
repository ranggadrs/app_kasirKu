<?php
// auth/logout.php
session_start();

// Update status jadi nonaktif
if (isset($_SESSION['user_id'])) {
    require_once __DIR__ . '/../config/koneksi.php';
    $uid = (int)$_SESSION['user_id'];
    mysqli_query($koneksi, "UPDATE users SET status = 'nonaktif' WHERE id = $uid");
}

// Hapus session
$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_unset();
session_destroy();

// Anti-cache
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

header("Location: login.php");
exit;
?>