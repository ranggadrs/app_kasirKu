<?php
// pages/users-ajax.php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/role.php';

cek_akses('admin');

$user_id_login = (int)$_SESSION['user_id'];
$cari = mysqli_real_escape_string($koneksi, $_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

// WHERE
$where = '';
if ($cari) {
    $where = "WHERE username LIKE '%$cari%' OR nama_lengkap LIKE '%$cari%'";
}

// HITUNG TOTAL
$q_count = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM users $where");
$total_data = (int)mysqli_fetch_assoc($q_count)['total'];
$total_page = $total_data > 0 ? ceil($total_data / $per_page) : 1;

// AMBIL DATA
$data = mysqli_query($koneksi, "
    SELECT * FROM users
    $where
    ORDER BY id DESC
    LIMIT $per_page OFFSET $offset
");

// RENDER CARD
$cards = [];

if (mysqli_num_rows($data) == 0):
    $cards[] = '<div class="col-12 text-center text-muted py-5">
        <i class="bi bi-inbox fs-1 d-block mb-2"></i>
        Belum ada data user.
    </div>';
else:
    while ($row = mysqli_fetch_assoc($data)):
        $initial = strtoupper(substr($row['nama_lengkap'], 0, 1));
        $is_admin = ($row['role'] == 'admin');
        $is_online = ($row['status'] == 'aktif');
        $is_me = ($row['id'] == $user_id_login);

        $cards[] = '
            <div class="user-card ' . ($is_online ? '' : 'nonaktif') . '">
                <div class="d-flex align-items-center gap-2">
                    <div class="avatar ' . ($is_admin ? 'admin' : 'kasir') . '">' . $initial . '</div>
                    <div style="min-width:0; flex:1;">
                        <div class="nama">
                            ' . htmlspecialchars($row['nama_lengkap']) . '
                            ' . ($is_me ? '<span class="badge text-bg-warning" style="font-size:.6rem;">You</span>' : '') . '
                        </div>
                        <div class="username">@' . htmlspecialchars($row['username']) . '</div>
                    </div>
                </div>

                <div class="d-flex gap-2 flex-wrap">
                    <span class="role-badge ' . ($is_admin ? 'admin' : 'kasir') . '">
                        <i class="bi bi-' . ($is_admin ? 'shield-check' : 'person') . '"></i>
                        ' . ucfirst($row['role']) . '
                    </span>
                    <span class="status-badge ' . ($is_online ? 'aktif' : 'nonaktif') . '">
                        ' . ($is_online ? '<i class="bi bi-circle-fill" style="font-size:0.5rem;"></i> Online' : '<i class="bi bi-circle" style="font-size:0.5rem;"></i> Offline') . '
                    </span>
                </div>

                ' . (!empty($row['last_login']) ? '
                <small class="text-muted d-block mt-1" style="font-size:.7rem;">
                    <i class="bi bi-box-arrow-in-right"></i>
                    Login: ' . date('d M H:i', strtotime($row['last_login'])) . '
                </small>' : '') . '

                ' . ($is_online && !empty($row['last_activity']) ? '
                <small class="text-success d-block" style="font-size:.7rem;">
                    <i class="bi bi-activity"></i>
                    Aktif: ' . date('H:i', strtotime($row['last_activity'])) . '
                </small>' : '') . '

                <div class="actions">
                    <a href="?edit=' . $row['id'] . '" class="btn btn-light btn-sm" title="Edit">
                        <i class="bi bi-pencil"></i>
                    </a>
                    ' . (!$is_me ? '
                    <a href="?hapus=' . $row['id'] . '" class="btn btn-light btn-sm text-danger"
                       onclick="return confirm(\'Yakin hapus user \\\'' . htmlspecialchars($row['nama_lengkap']) . '\\\'?\')"
                       title="Hapus">
                        <i class="bi bi-trash"></i>
                    </a>' : '
                    <button class="btn btn-light btn-sm" disabled title="Gak bisa hapus diri sendiri">
                        <i class="bi bi-trash text-muted"></i>
                    </button>') . '
                </div>
            </div>';
    endwhile;
endif;

// PAGINATION
$pagination = '';

if ($total_page > 1) {
    $pagination .= '<nav><ul class="pagination pagination-sm mb-0 justify-content-center">';

    if ($page > 1) {
        $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadUsers(' . ($page - 1) . ');return false;">&laquo;</a></li>';
    } else {
        $pagination .= '<li class="page-item disabled"><span class="page-link">&laquo;</span></li>';
    }

    if ($total_page <= 7) {
        for ($i = 1; $i <= $total_page; $i++) {
            if ($i == $page) {
                $pagination .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
            } else {
                $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadUsers(' . $i . ');return false;">' . $i . '</a></li>';
            }
        }
    } else {
        if ($page <= 4) {
            for ($i = 1; $i <= 5; $i++) {
                if ($i == $page) {
                    $pagination .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
                } else {
                    $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadUsers(' . $i . ');return false;">' . $i . '</a></li>';
                }
            }
            $pagination .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadUsers(' . $total_page . ');return false;">' . $total_page . '</a></li>';
        } elseif ($page >= $total_page - 3) {
            $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadUsers(1);return false;">1</a></li>';
            $pagination .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            for ($i = $total_page - 4; $i <= $total_page; $i++) {
                if ($i == $page) {
                    $pagination .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
                } else {
                    $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadUsers(' . $i . ');return false;">' . $i . '</a></li>';
                }
            }
        } else {
            $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadUsers(1);return false;">1</a></li>';
            $pagination .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            for ($i = $page - 1; $i <= $page + 1; $i++) {
                if ($i == $page) {
                    $pagination .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
                } else {
                    $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadUsers(' . $i . ');return false;">' . $i . '</a></li>';
                }
            }
            $pagination .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadUsers(' . $total_page . ');return false;">' . $total_page . '</a></li>';
        }
    }

    if ($page < $total_page) {
        $pagination .= '<li class="page-item"><a class="page-link" href="#" onclick="loadUsers(' . ($page + 1) . ');return false;">&raquo;</a></li>';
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