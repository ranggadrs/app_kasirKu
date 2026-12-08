<?php
// pages/kategori-ajax.php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/role.php';

cek_akses('admin');

$cari  = mysqli_real_escape_string($koneksi, $_GET['q'] ?? '');
$page  = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

// WHERE
$where = '';
if ($cari) {
    $where = "WHERE nama_kategori LIKE '%$cari%' OR keterangan LIKE '%$cari%'";
}

// HITUNG TOTAL
$q_count = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM kategori $where");
$total_data = (int)mysqli_fetch_assoc($q_count)['total'];
$total_page = $total_data > 0 ? ceil($total_data / $per_page) : 1;

// AMBIL DATA
$data = mysqli_query($koneksi, "
    SELECT * FROM kategori
    $where
    ORDER BY id DESC
    LIMIT $per_page OFFSET $offset
");

// RENDER BARIS TABEL
$no = $offset + 1;
$rows = [];

if (mysqli_num_rows($data) == 0):
    $rows[] = '<tr><td colspan="5" class="text-center text-muted py-4">
        <i class="bi bi-inbox fs-3 d-block mb-2"></i>Belum ada data kategori.
    </td></tr>';
else:
    while ($row = mysqli_fetch_assoc($data)):
        $rows[] = '
            <tr>
                <td class="fw-semibold">' . $no++ . '</td>
                <td class="fw-semibold">' . htmlspecialchars($row['nama_kategori']) . '</td>
                <td class="text-muted">' . htmlspecialchars($row['keterangan'] ?: '-') . '</td>
                <td>' . date('d M Y', strtotime($row['created_at'])) . '</td>
                <td class="text-end">
                    <a href="?edit=' . $row['id'] . '" class="btn btn-light btn-sm" title="Edit">
                        <i class="bi bi-pencil"></i>
                    </a>
                    <a href="?hapus=' . $row['id'] . '" class="btn btn-light btn-sm text-danger"
                       onclick="return confirm(\'Yakin hapus kategori \\\'' . htmlspecialchars($row['nama_kategori']) . '\\\'?\')"
                       title="Hapus">
                        <i class="bi bi-trash"></i>
                    </a>
                </td>
            </tr>';
    endwhile;
endif;

// PAGINATION
$pagination = '';

if ($total_page > 1) {
    $pagination .= '<nav><ul class="pagination pagination-sm mb-0 justify-content-center">';

    // Prev
    if ($page > 1) {
        $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadKategori(' . ($page - 1) . ');return false;">&laquo;</a></li>';
    } else {
        $pagination .= '<li class="page-item disabled"><span class="page-link">&laquo;</span></li>';
    }

    if ($total_page <= 7) {
        for ($i = 1; $i <= $total_page; $i++) {
            if ($i == $page) {
                $pagination .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
            } else {
                $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadKategori(' . $i . ');return false;">' . $i . '</a></li>';
            }
        }
    } else {
        if ($page <= 4) {
            for ($i = 1; $i <= 5; $i++) {
                if ($i == $page) {
                    $pagination .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
                } else {
                    $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadKategori(' . $i . ');return false;">' . $i . '</a></li>';
                }
            }
            $pagination .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadKategori(' . $total_page . ');return false;">' . $total_page . '</a></li>';
        } elseif ($page >= $total_page - 3) {
            $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadKategori(1);return false;">1</a></li>';
            $pagination .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            for ($i = $total_page - 4; $i <= $total_page; $i++) {
                if ($i == $page) {
                    $pagination .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
                } else {
                    $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadKategori(' . $i . ');return false;">' . $i . '</a></li>';
                }
            }
        } else {
            $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadKategori(1);return false;">1</a></li>';
            $pagination .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            for ($i = $page - 1; $i <= $page + 1; $i++) {
                if ($i == $page) {
                    $pagination .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
                } else {
                    $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadKategori(' . $i . ');return false;">' . $i . '</a></li>';
                }
            }
            $pagination .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadKategori(' . $total_page . ');return false;">' . $total_page . '</a></li>';
        }
    }

    // Next
    if ($page < $total_page) {
        $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadKategori(' . ($page + 1) . ');return false;">&raquo;</a></li>';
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