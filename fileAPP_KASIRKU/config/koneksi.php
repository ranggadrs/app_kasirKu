<?php
// config/koneksi.php

$host = "sql200.infinityfree.com";
$user = "if0_43551824";
$pass = "vuGqb1Z4CW9yUpv";
$db   = "if0_43551824_db_kasir";

$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Set charset biar aman
mysqli_set_charset($koneksi, "utf8mb4");

// Mulai session kalau belum ada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>