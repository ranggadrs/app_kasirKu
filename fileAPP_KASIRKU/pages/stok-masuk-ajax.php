<?php
// pages/stok-masuk-ajax.php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/role.php';

cek_akses(['admin', 'kasir']);

$cari         = mysqli_real_escape_string($koneksi, $_GET['q'] ?? '');
$filter_supp  = (int)($_GET['supplier'] ?? 0);
$tgl_dari     = mysqli_real_escape_string($koneksi, $_GET['tgl_dari'] ?? '');
$tgl_sampai   = mysqli_real_escape_string($koneksi, $_GET['tgl_sampai'] ?? '');
$page         = max(1, (int)($_GET['page'] ?? 1));
$per_page     = 20;
$offset       = ($page - 1) * $per_page;

// ============================================
// QUERY WHERE
// ============================================
$where = [];
if ($cari) $where[] = "(p.nama_produk LIKE '%$cari%' OR p.barcode LIKE '%$cari%' OR s.nama_supplier LIKE '%$cari%')";
if ($filter_supp > 0) $where[] = "sm.supplier_id = $filter_supp";
if ($tgl_dari) $where[] = "DATE(sm.tanggal) >= '$tgl_dari'";
if ($tgl_sampai) $where[] = "DATE(sm.tanggal) <= '$tgl_sampai'";
$where_sql = $where ? "WHERE " . implode(" AND ", $where) : "";

// ============================================
// HITUNG TOTAL
// ============================================
$q_count = mysqli_query($koneksi, "
    SELECT COUNT(*) AS total 
    FROM stok_masuk sm
    JOIN produk p ON sm.produk_id = p.id
    LEFT JOIN supplier s ON sm.supplier_id = s.id
    $where_sql
");
$total_data = (int)mysqli_fetch_assoc($q_count)['total'];
$total_page = $total_data > 0 ? ceil($total_data / $per_page) : 1;

// ============================================
// AMBIL DATA
// ============================================
$data = mysqli_query($koneksi, "
    SELECT sm.*, p.nama_produk, p.barcode, s.nama_supplier, u.nama_lengkap
    FROM stok_masuk sm
    JOIN produk p ON sm.produk_id = p.id
    LEFT JOIN supplier s ON sm.supplier_id = s.id
    JOIN users u ON sm.user_id = u.id
    $where_sql
    ORDER BY sm.id DESC
    LIMIT $per_page OFFSET $offset
");

// ============================================
// RENDER BARIS
// ============================================
$no = $offset + 1;
$rows = [];

if (mysqli_num_rows($data) == 0):
    $rows[] = '<tr><td colspan="9" class="text-center text-muted py-4">
        <i class="bi bi-inbox fs-3 d-block mb-2"></i>Belum ada riwayat stok masuk.
    </td></tr>';
else:
    while ($row = mysqli_fetch_assoc($data)):
        // Tombol hapus (admin & kasir boleh hapus sesuai setting)
        $aksi = '<a href="?hapus=' . $row['id'] . '" class="btn btn-light btn-sm text-danger"
                 onclick="return confirm(\'Hapus riwayat ini?\\nStok produk akan dikurangi ' . $row['qty'] . '.\')"
                 title="Hapus">
                 <i class="bi bi-trash"></i>
                 </a>';

        $rows[] = '
            <tr>
                <td class="fw-semibold">' . $no++ . '</td>
                <td>
                    <div class="small">' . date('d M Y', strtotime($row['tanggal'])) . '</div>
                    <small class="text-muted">' . date('H:i', strtotime($row['tanggal'])) . '</small>
                </td>
                <td>
                    <div class="fw-semibold">' . htmlspecialchars($row['nama_produk']) . '</div>
                    <small class="text-muted"><i class="bi bi-upc-scan"></i> ' . htmlspecialchars($row['barcode']) . '</small>
                </td>
                <td>' . htmlspecialchars($row['nama_supplier'] ?: '-') . '</td>
                <td><span class="badge text-bg-success">+' . $row['qty'] . '</span></td>
                <td>Rp ' . number_format($row['harga_beli'], 0, ',', '.') . '</td>
                <td>' . htmlspecialchars($row['nama_lengkap']) . '</td>
                <td class="text-muted small">' . htmlspecialchars($row['keterangan'] ?: '-') . '</td>
                <td class="text-end">' . $aksi . '</td>
            </tr>';
    endwhile;
endif;

// ============================================
// PAGINATION
// ============================================
$pagination = '';

if ($total_page > 1) {
    $pagination .= '<nav><ul class="pagination pagination-sm mb-0 justify-content-center">';

    if ($page > 1) {
        $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadStok(' . ($page - 1) . ');return false;">&laquo;</a></li>';
    } else {
        $pagination .= '<li class="page-item disabled"><span class="page-link">&laquo;</span></li>';
    }

    if ($total_page <= 7) {
        for ($i = 1; $i <= $total_page; $i++) {
            if ($i == $page) {
                $pagination .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
            } else {
                $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadStok(' . $i . ');return false;">' . $i . '</a></li>';
            }
        }
    } else {
        if ($page <= 4) {
            for ($i = 1; $i <= 5; $i++) {
                if ($i == $page) {
                    $pagination .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
                } else {
                    $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadStok(' . $i . ');return false;">' . $i . '</a></li>';
                }
            }
            $pagination .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadStok(' . $total_page . ');return false;">' . $total_page . '</a></li>';
        } elseif ($page >= $total_page - 3) {
            $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadStok(1);return false;">1</a></li>';
            $pagination .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            for ($i = $total_page - 4; $i <= $total_page; $i++) {
                if ($i == $page) {
                    $pagination .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
                } else {
                    $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadStok(' . $i . ');return false;">' . $i . '</a></li>';
                }
            }
        } else {
            $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadStok(1);return false;">1</a></li>';
            $pagination .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            for ($i = $page - 1; $i <= $page + 1; $i++) {
                if ($i == $page) {
                    $pagination .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
                } else {
                    $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadStok(' . $i . ');return false;">' . $i . '</a></li>';
                }
            }
            $pagination .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadStok(' . $total_page . ');return false;">' . $total_page . '</a></li>';
        }
    }

    if ($page < $total_page) {
        $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadStok(' . ($page + 1) . ');return false;">&raquo;</a></li>';
    } else {
        $pagination .= '<li class="page-item disabled"><span class="page-link">&raquo;</span></li>';
    }

    $pagination .= '</ul></nav>';
}

header('Content-Type: application/json');
echo json_encode([
    'rows'       => implode('', $rows),
    'pagination' => $pagination,
    'total'      => $total_data,
    'page'       => $page,
    'total_page' => $total_page,
]);
exit;
?>