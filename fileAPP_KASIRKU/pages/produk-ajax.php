<?php
// pages/produk-ajax.php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/role.php';

cek_akses(['admin', 'kasir']);

$cari       = mysqli_real_escape_string($koneksi, $_GET['q'] ?? '');
$filter_kat = (int)($_GET['kategori'] ?? 0);
$page       = max(1, (int)($_GET['page'] ?? 1));
$per_page   = 20;
$offset     = ($page - 1) * $per_page;

// ============================================
// QUERY WHERE
// ============================================
$where = [];
if ($cari) $where[] = "(p.nama_produk LIKE '%$cari%' OR p.barcode LIKE '%$cari%')";
if ($filter_kat > 0) $where[] = "p.kategori_id = $filter_kat";
$where_sql = $where ? "WHERE " . implode(" AND ", $where) : "";

// ============================================
// HITUNG TOTAL DATA
// ============================================
$q_count = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM produk p $where_sql");
$total_data = (int)mysqli_fetch_assoc($q_count)['total'];
$total_page = $total_data > 0 ? ceil($total_data / $per_page) : 1;

// ============================================
// AMBIL DATA
// ============================================
$data = mysqli_query($koneksi, "
    SELECT p.*, k.nama_kategori
    FROM produk p
    LEFT JOIN kategori k ON p.kategori_id = k.id
    $where_sql
    ORDER BY p.id DESC
    LIMIT $per_page OFFSET $offset
");

// ============================================
// RENDER BARIS TABEL
// ============================================
$no = $offset + 1;
$rows = [];

if (mysqli_num_rows($data) == 0):
    $rows[] = '<tr><td colspan="7" class="text-center text-muted py-4">
        <i class="bi bi-inbox fs-3 d-block mb-2"></i>Belum ada data produk.
    </td></tr>';
else:
    while ($row = mysqli_fetch_assoc($data)):
        // Badge stok
        if ($row['stok'] <= 0) {
            $badge = "text-bg-danger";
            $stok_text = "Habis";
        } elseif ($row['stok'] <= $row['stok_minimal']) {
            $badge = "text-bg-warning";
            $stok_text = $row['stok'] . " " . $row['satuan'];
        } else {
            $badge = "text-bg-success";
            $stok_text = $row['stok'] . " " . $row['satuan'];
        }

        // Tombol aksi (khusus admin)
        if (boleh_edit_hapus()) {
            $aksi = '
                <a href="?edit=' . $row['id'] . '" class="btn btn-light btn-sm" title="Edit">
                    <i class="bi bi-pencil"></i>
                </a>
                <a href="?hapus=' . $row['id'] . '" class="btn btn-light btn-sm text-danger"
                   onclick="return confirm(\'Yakin hapus produk \\\'' . htmlspecialchars($row['nama_produk']) . '\\\'?\')"
                   title="Hapus">
                    <i class="bi bi-trash"></i>
                </a>';
        } else {
            $aksi = '<span class="text-muted small">-</span>';
        }

        $rows[] = '
            <tr>
                <td class="fw-semibold">' . $no++ . '</td>
                <td>
                    <div class="fw-semibold">' . htmlspecialchars($row['nama_produk']) . '</div>
                    <small class="text-muted"><i class="bi bi-upc-scan"></i> ' . htmlspecialchars($row['barcode']) . '</small>
                </td>
                <td>' . ($row['nama_kategori']
                        ? '<span class="badge text-bg-light border">' . htmlspecialchars($row['nama_kategori']) . '</span>'
                        : '<span class="text-muted small">-</span>') . '</td>
                <td>Rp ' . number_format($row['harga_beli'], 0, ',', '.') . '</td>
                <td class="fw-semibold text-success">Rp ' . number_format($row['harga_jual'], 0, ',', '.') . '</td>
                <td><span class="badge ' . $badge . '">' . $stok_text . '</span></td>
                <td class="text-end">' . $aksi . '</td>
            </tr>';
    endwhile;
endif;

// ============================================
// RENDER PAGINATION (single block)
// ============================================
$pagination = '';

if ($total_page > 1) {
    $pagination .= '<nav><ul class="pagination pagination-sm mb-0 justify-content-center">';

    // Prev
    if ($page > 1) {
        $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadProduk(' . ($page - 1) . ');return false;">&laquo;</a></li>';
    } else {
        $pagination .= '<li class="page-item disabled"><span class="page-link">&laquo;</span></li>';
    }

    // Nomor halaman
    if ($total_page <= 7) {
        // Kalau <= 7 halaman, tampilkan semua
        for ($i = 1; $i <= $total_page; $i++) {
            if ($i == $page) {
                $pagination .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
            } else {
                $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadProduk(' . $i . ');return false;">' . $i . '</a></li>';
            }
        }
    } else {
        // Kalau banyak, window geser
        if ($page <= 4) {
            // Awal: 1 2 3 4 5 ... 10
            for ($i = 1; $i <= 5; $i++) {
                if ($i == $page) {
                    $pagination .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
                } else {
                    $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadProduk(' . $i . ');return false;">' . $i . '</a></li>';
                }
            }
            $pagination .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadProduk(' . $total_page . ');return false;">' . $total_page . '</a></li>';
        } elseif ($page >= $total_page - 3) {
            // Akhir: 1 ... 6 7 8 9 10
            $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadProduk(1);return false;">1</a></li>';
            $pagination .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            for ($i = $total_page - 4; $i <= $total_page; $i++) {
                if ($i == $page) {
                    $pagination .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
                } else {
                    $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadProduk(' . $i . ');return false;">' . $i . '</a></li>';
                }
            }
        } else {
            // Tengah: 1 ... 5 6 7 ... 10
            $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadProduk(1);return false;">1</a></li>';
            $pagination .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            for ($i = $page - 1; $i <= $page + 1; $i++) {
                if ($i == $page) {
                    $pagination .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
                } else {
                    $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadProduk(' . $i . ');return false;">' . $i . '</a></li>';
                }
            }
            $pagination .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadProduk(' . $total_page . ');return false;">' . $total_page . '</a></li>';
        }
    }

    // Next
    if ($page < $total_page) {
        $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadProduk(' . ($page + 1) . ');return false;">&raquo;</a></li>';
    } else {
        $pagination .= '<li class="page-item disabled"><span class="page-link">&raquo;</span></li>';
    }

    $pagination .= '</ul></nav>';
}

// ============================================
// OUTPUT JSON
// ============================================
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