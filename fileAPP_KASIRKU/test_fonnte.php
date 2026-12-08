<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/fonnte.php';

$nomor = '089515490451'; // Ganti nomor HP kamu
$token = get_fonnte_token($koneksi);

$hasil = kirim_wa($nomor, "Tes Fonnte", $token);

echo "<pre>";
print_r($hasil);
echo "</pre>";