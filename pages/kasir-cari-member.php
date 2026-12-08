<?php
// pages/kasir-cari-member.php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/role.php';

cek_akses('kasir');

header('Content-Type: application/json');

$q = mysqli_real_escape_string($koneksi, trim($_GET['q'] ?? ''));

// Kalau kosong, balikin list terbaru (max 10)
if ($q === '') {
    $query = mysqli_query($koneksi, "
        SELECT id, nama_member, kode_member, no_hp, poin
        FROM member
        ORDER BY id DESC
        LIMIT 10
    ");
} else {
    // Cari by nama OR no HP
    $query = mysqli_query($koneksi, "
        SELECT id, nama_member, kode_member, no_hp, poin
        FROM member
        WHERE nama_member LIKE '%$q%' OR no_hp LIKE '%$q%'
        ORDER BY nama_member ASC
        LIMIT 10
    ");
}

$hasil = [];
while ($m = mysqli_fetch_assoc($query)) {
    $hasil[] = [
        'id'          => (int)$m['id'],
        'nama_member' => $m['nama_member'],
        'kode_member' => $m['kode_member'],
        'no_hp'       => $m['no_hp'],
        'poin'        => (int)$m['poin'],
    ];
}

echo json_encode([
    'status'  => count($hasil) > 0,
    'members' => $hasil,
]);
exit;
?>