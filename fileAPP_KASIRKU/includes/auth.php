<?php
// includes/auth.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Anti-cache
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

// Heartbeat: update last_activity selama user aktif pakai aplikasi
if (isset($koneksi)) {
    $uid = (int)$_SESSION['user_id'];
    mysqli_query($koneksi, "
        UPDATE users SET 
            last_activity = NOW() 
        WHERE id = $uid
    ");
}
?>