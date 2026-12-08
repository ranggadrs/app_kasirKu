<?php
// pages/kasir-simpan.php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/role.php';
require_once __DIR__ . '/../includes/fonnte.php';

cek_akses('kasir');

if (!isset($_POST['cart'])) {
    header("Location: kasir.php");
    exit;
}

$cart           = json_decode($_POST['cart'], true);
$member_id      = (int)($_POST['member_id'] ?? 0);
$diskon         = (int)($_POST['diskon'] ?? 0);
$pajak_persen   = (float)($_POST['pajak_persen'] ?? 0);
$bayar          = (int)($_POST['bayar'] ?? 0);
$metode_bayar   = $_POST['metode_bayar'] ?? 'cash';
$user_id        = (int)$_SESSION['user_id'];

if (!$cart || count($cart) == 0) {
    header("Location: kasir.php");
    exit;
}

// Hitung ulang di server (jangan percaya client)
$subtotal = 0;
foreach ($cart as $c) {
    $subtotal += (int)$c['harga'] * (int)$c['qty'];
}
$pajak    = (int)round(($subtotal - $diskon) * $pajak_persen / 100);
$total    = $subtotal - $diskon + $pajak;
$kembalian = $bayar - $total;

if ($bayar < $total) {
    die("Uang bayar kurang!");
}

// Generate kode transaksi
$kode = "TRX" . date("YmdHis");

// Simpan header transaksi
mysqli_begin_transaction($koneksi);
try {
    $member_sql = $member_id > 0 ? $member_id : "NULL";

    mysqli_query($koneksi, "
        INSERT INTO transaksi
          (kode_transaksi, user_id, member_id, subtotal, diskon, pajak, total, bayar, kembalian, metode_bayar)
        VALUES
          ('$kode', $user_id, $member_sql, $subtotal, $diskon, $pajak, $total, $bayar, $kembalian, '$metode_bayar')
    ");
    $trx_id = mysqli_insert_id($koneksi);

    // Simpan detail + update stok
    foreach ($cart as $c) {
        $produk_id   = (int)$c['id'];
        $harga       = (int)$c['harga'];
        $qty         = (int)$c['qty'];
        $sub         = $harga * $qty;

        mysqli_query($koneksi, "
            INSERT INTO transaksi_detail (transaksi_id, produk_id, harga_satuan, qty, subtotal)
            VALUES ($trx_id, $produk_id, $harga, $qty, $sub)
        ");

        mysqli_query($koneksi, "UPDATE produk SET stok = stok - $qty WHERE id=$produk_id");
    }

    // Tambah poin member (jika ada member)
    if ($member_id > 0) {
        $setting = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT poin_per_rupiah FROM pengaturan LIMIT 1"));
        $poin_per = (int)($setting['poin_per_rupiah'] ?? 15000);
        $poin_didapat = $poin_per > 0 ? floor($total / $poin_per) : 0;

        if ($poin_didapat > 0) {
            mysqli_query($koneksi, "UPDATE member SET poin = poin + $poin_didapat WHERE id=$member_id");
        }
    }

    mysqli_commit($koneksi);
} catch (Exception $e) {
    mysqli_rollback($koneksi);
    die("Gagal simpan transaksi: " . $e->getMessage());
}
// ============================================
// KIRIM NOTIFIKASI WA KE MEMBER (kalau ada)
// ============================================
if ($member_id > 0) {
    $fonnte_token = get_fonnte_token($koneksi);

    if (!empty($fonnte_token)) {
        // Ambil data member
        $mbr = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM member WHERE id=$member_id"));

        if ($mbr && !empty($mbr['no_hp'])) {
            // Hitung poin yang didapat
            $setting_row = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT poin_per_rupiah, nama_toko FROM pengaturan LIMIT 1"));
            $poin_per = (int)($setting_row['poin_per_rupiah'] ?? 15000);
            $poin_didapat = $poin_per > 0 ? floor($total / $poin_per) : 0;

            // Ambil total poin terbaru
            $mbr_baru = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT poin FROM member WHERE id=$member_id"));
            $total_poin = $mbr_baru['poin'];

            // Ambil detail barang dari transaksi
            $items = [];
            $q_items = mysqli_query($koneksi, "
                SELECT d.qty, d.harga_satuan AS harga, p.nama_produk AS nama
                FROM transaksi_detail d
                JOIN produk p ON d.produk_id = p.id
                WHERE d.transaksi_id = $trx_id
            ");
            while ($it = mysqli_fetch_assoc($q_items)) {
                $items[] = $it;
            }

            $pesan_wa = pesan_transaksi(
    $mbr['nama_member'],
    $kode,
    $total,
    $poin_didapat,
    $total_poin,
    $setting_row['nama_toko'] ?? 'Toko',
    $items,
    $metode_bayar
);

            kirim_wa($mbr['no_hp'], $pesan_wa, $fonnte_token);
        }
    }
}

// Redirect ke struk
// Redirect ke struk (tambahkan parameter print jika QRIS)
$auto_print = ($metode_bayar === 'qris') ? '&print=1' : '';
header("Location: kasir-struk.php?id=$trx_id$auto_print");
exit;
?>