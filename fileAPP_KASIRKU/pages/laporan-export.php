<?php
// pages/laporan-export.php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/role.php';

cek_akses('admin');

// ============================================
// AMBIL FILTER PERIODE
// ============================================
$periode   = $_GET['periode'] ?? 'hari_ini';
$tgl_mulai = $_GET['tgl_mulai'] ?? '';
$tgl_akhir = $_GET['tgl_akhir'] ?? '';
$tipe      = $_GET['tipe'] ?? 'detail'; // detail | rekap

switch ($periode) {
    case 'hari_ini':
        $from = date('Y-m-d'); $to = date('Y-m-d');
        break;
    case '7_hari':
        $from = date('Y-m-d', strtotime('-6 days')); $to = date('Y-m-d');
        break;
    case '30_hari':
        $from = date('Y-m-d', strtotime('-29 days')); $to = date('Y-m-d');
        break;
    case 'bulan_ini':
        $from = date('Y-m-01'); $to = date('Y-m-t');
        break;
    case 'custom':
        $from = $tgl_mulai ?: date('Y-m-d');
        $to   = $tgl_akhir ?: date('Y-m-d');
        break;
    default:
        $from = date('Y-m-d'); $to = date('Y-m-d');
}

// ============================================
// HEADER DOWNLOAD
// ============================================
$nama_file = "laporan_{$tipe}_{$from}_to_{$to}.csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nama_file . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

// BOM biar Excel baca UTF-8 (biar emoji & karakter khusus gak rusak)
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// ============================================
// INFO TOKO
// ============================================
$setting = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM pengaturan LIMIT 1"));

fputcsv($output, ['LAPORAN PENJUALAN']);
fputcsv($output, [$setting['nama_toko'] ?? 'Toko']);
fputcsv($output, ['Periode: ' . date('d M Y', strtotime($from)) . ' - ' . date('d M Y', strtotime($to))]);
fputcsv($output, ['Dicetak: ' . date('d M Y H:i')]);
fputcsv($output, []); // baris kosong

// ============================================
// EXPORT DETAIL (semua transaksi)
// ============================================
if ($tipe === 'detail') {
    fputcsv($output, ['Kode Transaksi', 'Tanggal', 'Jam', 'Kasir', 'Member', 'Subtotal', 'Diskon', 'Pajak', 'Total', 'Bayar', 'Kembalian', 'Metode']);

    $q = mysqli_query($koneksi, "
        SELECT t.*, u.nama_lengkap, m.nama_member
        FROM transaksi t
        JOIN users u ON t.user_id = u.id
        LEFT JOIN member m ON t.member_id = m.id
        WHERE DATE(t.tanggal) BETWEEN '$from' AND '$to'
        ORDER BY t.tanggal ASC
    ");

    $total_semua = 0;
    while ($r = mysqli_fetch_assoc($q)) {
        fputcsv($output, [
            $r['kode_transaksi'],
            date('d/m/Y', strtotime($r['tanggal'])),
            date('H:i', strtotime($r['tanggal'])),
            $r['nama_lengkap'],
            $r['nama_member'] ?? 'Umum',
            $r['subtotal'],
            $r['diskon'],
            $r['pajak'],
            $r['total'],
            $r['bayar'],
            $r['kembalian'],
            strtoupper($r['metode_bayar']),
        ]);
        $total_semua += $r['total'];
    }

    fputcsv($output, []);
    fputcsv($output, ['', '', '', '', 'TOTAL', '', '', '', $total_semua]);

// ============================================
// EXPORT REKAP (per hari)
// ============================================
} elseif ($tipe === 'rekap') {
    fputcsv($output, ['Tanggal', 'Jumlah Transaksi', 'Total Pendapatan', 'Rata-rata']);

    $q = mysqli_query($koneksi, "
        SELECT 
            DATE(tanggal) AS tgl,
            COUNT(*) AS jml,
            COALESCE(SUM(total),0) AS total
        FROM transaksi
        WHERE DATE(tanggal) BETWEEN '$from' AND '$to'
        GROUP BY DATE(tanggal)
        ORDER BY tgl ASC
    ");

    $grand_total = 0;
    $grand_jml   = 0;

    while ($r = mysqli_fetch_assoc($q)) {
        $rata = $r['jml'] > 0 ? $r['total'] / $r['jml'] : 0;
        fputcsv($output, [
            date('d/m/Y', strtotime($r['tgl'])),
            $r['jml'],
            $r['total'],
            round($rata),
        ]);
        $grand_total += $r['total'];
        $grand_jml   += $r['jml'];
    }

    fputcsv($output, []);
    fputcsv($output, ['TOTAL', $grand_jml, $grand_total, $grand_jml > 0 ? round($grand_total / $grand_jml) : 0]);

// ============================================
// EXPORT PRODUK TERLARIS
// ============================================
} elseif ($tipe === 'produk') {
    fputcsv($output, ['Peringkat', 'Nama Produk', 'Satuan', 'Total Qty Terjual', 'Total Omzet']);

    $q = mysqli_query($koneksi, "
        SELECT 
            p.nama_produk, p.satuan,
            SUM(d.qty) AS total_qty,
            SUM(d.subtotal) AS total_omzet
        FROM transaksi_detail d
        JOIN produk p ON d.produk_id = p.id
        JOIN transaksi t ON d.transaksi_id = t.id
        WHERE DATE(t.tanggal) BETWEEN '$from' AND '$to'
        GROUP BY d.produk_id
        ORDER BY total_qty DESC
    ");

    $no = 1;
    while ($r = mysqli_fetch_assoc($q)) {
        fputcsv($output, [
            $no++,
            $r['nama_produk'],
            $r['satuan'],
            $r['total_qty'],
            $r['total_omzet'],
        ]);
    }
}

fclose($output);
exit;
?>