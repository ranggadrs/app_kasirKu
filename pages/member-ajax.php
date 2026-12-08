<?php
// pages/member-ajax.php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/role.php';

cek_akses(['admin', 'kasir']);

$cari  = mysqli_real_escape_string($koneksi, $_GET['q'] ?? '');
$page  = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

// ============================================
// WHERE
// ============================================
$where = '';
if ($cari) {
    $where = "WHERE nama_member LIKE '%$cari%' 
              OR kode_member LIKE '%$cari%' 
              OR no_hp LIKE '%$cari%'";
}

// ============================================
// HITUNG TOTAL
// ============================================
$q_count = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM member $where");
$total_data = (int)mysqli_fetch_assoc($q_count)['total'];
$total_page = $total_data > 0 ? ceil($total_data / $per_page) : 1;

// ============================================
// AMBIL DATA
// ============================================
$data = mysqli_query($koneksi, "
    SELECT * FROM member
    $where
    ORDER BY id DESC
    LIMIT $per_page OFFSET $offset
");

// ============================================
// RENDER CARD
// ============================================
$cards = [];

if (mysqli_num_rows($data) == 0):
    $cards[] = '<div class="col-12 text-center text-muted py-5">
        <i class="bi bi-inbox fs-1 d-block mb-2"></i>
        Belum ada data member.
    </div>';
else:
    while ($row = mysqli_fetch_assoc($data)):
        $initial = strtoupper(substr($row['nama_member'], 0, 1));
        $is_p    = ($row['jenis_kelamin'] == 'P');

        $cards[] = '
            <div class="member-card">
                <div class="d-flex align-items-center gap-2">
                    <div class="avatar ' . ($is_p ? 'p' : '') . '">' . $initial . '</div>
                    <div style="min-width:0; flex:1;">
                        <div class="nama">' . htmlspecialchars($row['nama_member']) . '</div>
                        <div class="kode">' . htmlspecialchars($row['kode_member']) . '</div>
                    </div>
                    <span class="gender-badge ' . ($is_p ? 'p' : '') . '">
                        ' . ($is_p ? 'P' : 'L') . '
                    </span>
                </div>

                <div class="info-row">
                    <i class="bi bi-whatsapp text-success"></i>
                    ' . htmlspecialchars($row['no_hp']) . '
                </div>

                ' . ($row['alamat'] ? '
                <div class="info-row">
                    <i class="bi bi-geo-alt text-danger"></i>
                    <span style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                        ' . htmlspecialchars($row['alamat']) . '
                    </span>
                </div>' : '') . '

                <div>
                    <span class="poin-badge">
                        <i class="bi bi-star-fill"></i> ' . number_format($row['poin']) . ' poin
                    </span>
                </div>

                <div class="actions">
                    <button type="button" class="btn btn-light btn-sm" title="Kartu Member"
                            onclick=\'showKartu(' . json_encode([
                                "nama" => $row["nama_member"],
                                "kode" => $row["kode_member"],
                                "hp"   => $row["no_hp"],
                                "poin" => $row["poin"],
                                "jk"   => $row["jenis_kelamin"]
                            ]) . ')\'>
                        <i class="bi bi-person-vcard"></i> Kartu
                    </button>
                    <a href="member-riwayat.php?id=' . $row['id'] . '" class="btn btn-light btn-sm" title="Riwayat">
                        <i class="bi bi-clock-history"></i>
                    </a>
                    <a href="?edit=' . $row['id'] . '" class="btn btn-light btn-sm" title="Edit">
                        <i class="bi bi-pencil"></i>
                    </a>
                    <a href="?hapus=' . $row['id'] . '" class="btn btn-light btn-sm text-danger"
                       onclick="return confirm(\'Yakin hapus member \\\'' . htmlspecialchars($row['nama_member']) . '\\\'?\')"
                       title="Hapus">
                        <i class="bi bi-trash"></i>
                    </a>
                </div>
            </div>';
    endwhile;
endif;

// ============================================
// RENDER PAGINATION
// ============================================
$pagination = '';

if ($total_page > 1) {
    $pagination .= '<nav><ul class="pagination pagination-sm mb-0 justify-content-center">';

    // Prev
    if ($page > 1) {
        $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadMember(' . ($page - 1) . ');return false;">&laquo;</a></li>';
    } else {
        $pagination .= '<li class="page-item disabled"><span class="page-link">&laquo;</span></li>';
    }

    // Nomor halaman
    if ($total_page <= 7) {
        for ($i = 1; $i <= $total_page; $i++) {
            if ($i == $page) {
                $pagination .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
            } else {
                $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadMember(' . $i . ');return false;">' . $i . '</a></li>';
            }
        }
    } else {
        if ($page <= 4) {
            for ($i = 1; $i <= 5; $i++) {
                if ($i == $page) {
                    $pagination .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
                } else {
                    $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadMember(' . $i . ');return false;">' . $i . '</a></li>';
                }
            }
            $pagination .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadMember(' . $total_page . ');return false;">' . $total_page . '</a></li>';
        } elseif ($page >= $total_page - 3) {
            $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadMember(1);return false;">1</a></li>';
            $pagination .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            for ($i = $total_page - 4; $i <= $total_page; $i++) {
                if ($i == $page) {
                    $pagination .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
                } else {
                    $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadMember(' . $i . ');return false;">' . $i . '</a></li>';
                }
            }
        } else {
            $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadMember(1);return false;">1</a></li>';
            $pagination .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            for ($i = $page - 1; $i <= $page + 1; $i++) {
                if ($i == $page) {
                    $pagination .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
                } else {
                    $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadMember(' . $i . ');return false;">' . $i . '</a></li>';
                }
            }
            $pagination .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadMember(' . $total_page . ');return false;">' . $total_page . '</a></li>';
        }
    }

    // Next
    if ($page < $total_page) {
        $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadMember(' . ($page + 1) . ');return false;">&raquo;</a></li>';
    } else {
        $pagination .= '<li class="page-item disabled"><span class="page-link">&raquo;</span></li>';
    }

    $pagination .= '</ul></nav>';
}

header('Content-Type: application/json');
echo json_encode([
    'cards'      => implode('', $cards),
    'pagination' => $pagination,
    'total'      => $total_data,
    'page'       => $page,
    'total_page' => $total_page,
]);
exit;
?>