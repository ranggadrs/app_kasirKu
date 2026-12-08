<?php
// pages/users.php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/role.php';

cek_akses('admin');

mysqli_query($koneksi, "
    UPDATE users SET status = 'nonaktif' 
    WHERE status = 'aktif' 
    AND (last_activity IS NULL OR last_activity < DATE_SUB(NOW(), INTERVAL 1 MINUTE))
");

$page_title = "Users";
$pesan = '';
$tipe  = '';

// Ambil flash message (kalau ada)
$flash = get_flash();
if ($flash) {
    $pesan = $flash['pesan'];
    $tipe  = $flash['tipe'];
}

$user_id_login = (int)$_SESSION['user_id'];

// ============================================
// PROSES SIMPAN (TAMBAH / EDIT)
// ============================================
if (isset($_POST['simpan'])) {
    $id        = (int)($_POST['id'] ?? 0);
    $username  = mysqli_real_escape_string($koneksi, trim($_POST['username']));
    $nama      = mysqli_real_escape_string($koneksi, trim($_POST['nama_lengkap']));
    $role      = $_POST['role'] ?? 'kasir';
    $password  = $_POST['password'] ?? '';

    // Validasi
    if ($username === '' || $nama === '') {
        $pesan = "Username dan nama wajib diisi!";
        $tipe  = "danger";
    } elseif ($id == 0 && $password === '') {
        $pesan = "Password wajib diisi untuk user baru!";
        $tipe  = "danger";
    } else {
        // Cek username duplikat
        $cek = mysqli_query($koneksi, "SELECT id FROM users WHERE username='$username' AND id != $id");
        if (mysqli_num_rows($cek) > 0) {
            $pesan = "Username sudah dipakai!";
            $tipe  = "danger";
        } else {
            if ($id > 0) {
                // EDIT
                $q = "UPDATE users SET
                        username='$username',
                        nama_lengkap='$nama',
                        role='$role'
                      WHERE id=$id";

                // Kalau password diisi, update juga
                if ($password !== '') {
                    $pass_md5 = md5($password);
                    $q = "UPDATE users SET
                            username='$username',
                            nama_lengkap='$nama',
                            role='$role',
                            password='$pass_md5'
                          WHERE id=$id";
                }
                $aksi = "diubah";
            } else {
                // TAMBAH
                $pass_md5 = md5($password);
                $q = "INSERT INTO users (username, password, nama_lengkap, role)
      VALUES ('$username', '$pass_md5', '$nama', '$role')";
                $aksi = "ditambahkan";
            }

            if (mysqli_query($koneksi, $q)) {
    flash_redirect("User berhasil $aksi!", "success", "users.php");
} else {
    $pesan = "Gagal: " . mysqli_error($koneksi);
    $tipe  = "danger";
}
        }
    }
}

// ============================================
// PROSES HAPUS
// ============================================
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];

    if ($id == $user_id_login) {
        $pesan = "Kamu gak bisa hapus akun sendiri!";
        $tipe  = "danger";
    } else {
        if (mysqli_query($koneksi, "DELETE FROM users WHERE id=$id")) {
    flash_redirect("User berhasil dihapus!", "success", "users.php");
} else {
    $pesan = "Gagal hapus: " . mysqli_error($koneksi);
    $tipe  = "danger";
}
    }
}

// ============================================
// AMBIL DATA UNTUK EDIT
// ============================================
$edit = null;
if (isset($_GET['edit'])) {
    $id_edit = (int)$_GET['edit'];
    $q_edit  = mysqli_query($koneksi, "SELECT * FROM users WHERE id=$id_edit");
    $edit    = mysqli_fetch_assoc($q_edit);
}

include __DIR__ . '/../includes/header.php';
?>

<style>
  .user-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 12px;
  }
  @media (min-width: 576px) { .user-grid { grid-template-columns: repeat(2, 1fr); } }
  @media (min-width: 992px) { .user-grid { grid-template-columns: repeat(3, 1fr); } }

  .user-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 14px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    transition: 0.15s;
  }
  .user-card:hover {
    border-color: #198754;
    box-shadow: 0 4px 12px rgba(25,135,84,.1);
  }
  .user-card.nonaktif { opacity: .6; }

  .user-card .avatar {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: #0d6efd;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1.1rem;
    flex-shrink: 0;
  }
  .user-card .avatar.admin { background: #198754; }
  .user-card .avatar.kasir { background: #0d6efd; }

  .user-card .nama {
    font-weight: 700;
    font-size: .95rem;
    margin: 0;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .user-card .username {
    font-size: .75rem;
    color: #6b7280;
    font-family: monospace;
  }
  .user-card .role-badge {
    font-size: .7rem;
    padding: 3px 8px;
    border-radius: 6px;
    font-weight: 600;
    display: inline-block;
  }
  .user-card .role-badge.admin { background: #d1e7dd; color: #0f5132; }
  .user-card .role-badge.kasir { background: #cfe2ff; color: #084298; }

  .user-card .status-badge {
    font-size: .65rem;
    padding: 2px 6px;
    border-radius: 4px;
    font-weight: 600;
  }
  .user-card .status-badge.aktif { background: #d1e7dd; color: #0f5132; }
  .user-card .status-badge.nonaktif { background: #f8d7da; color: #842029; }

  .user-card .actions {
    display: flex;
    gap: 6px;
    border-top: 1px solid #f1f3f5;
    padding-top: 8px;
    margin-top: 4px;
  }
  .user-card .actions .btn { flex: 1; }
</style>

<div class="page-heading">
  <div class="page-heading-copy">
    <span class="page-icon"><i class="bi bi-person-badge"></i></span>
    <div>
      <p class="eyebrow mb-1">Sistem</p>
      <h1 class="h3 mb-1">Users</h1>
      <p class="text-muted mb-0">Kelola akun admin & kasir.</p>
    </div>
  </div>
  <div class="heading-actions">
    <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalUser">
      <i class="bi bi-plus-circle"></i> Tambah User
    </button>
  </div>
</div>

<?php if ($pesan): ?>
  <div class="alert alert-<?= $tipe ?> alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($pesan) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>

<section class="panel">
  <div class="panel-header">
    <div>
      <h2 class="h5 mb-1 section-title">
        <i class="bi bi-person-badge"></i>
        <span>Daftar User</span>
      </h2>
      <p class="text-muted mb-0" id="totalInfo">Total: -</p>
    </div>
    <div class="input-group input-group-sm" style="min-width: 220px;">
      <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
      <input type="text" id="searchUsers" class="form-control"
             placeholder="Cari username / nama...">
    </div>
  </div>

  <div class="user-grid" id="userGrid">
    <div class="col-12 text-center text-muted py-5">
      <div class="spinner-border spinner-border-sm me-2"></div> Memuat data...
    </div>
  </div>

  <div id="paginationArea" class="mt-3"></div>
</section>

<!-- ============================================ -->
<!-- MODAL TAMBAH / EDIT USER -->
<!-- ============================================ -->
<div class="modal fade" id="modalUser" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="bi bi-person-badge"></i>
            <?= $edit ? 'Edit User' : 'Tambah User' ?>
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" value="<?= $edit['id'] ?? 0 ?>">

          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Username <span class="text-danger">*</span></label>
              <input type="text" name="username" class="form-control"
                     value="<?= htmlspecialchars($edit['username'] ?? '') ?>"
                     placeholder="tanpa spasi" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
              <input type="text" name="nama_lengkap" class="form-control"
                     value="<?= htmlspecialchars($edit['nama_lengkap'] ?? '') ?>"
                     placeholder="Nama lengkap" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Role <span class="text-danger">*</span></label>
              <select name="role" class="form-select" required>
                <option value="kasir" <?= (($edit['role'] ?? 'kasir') == 'kasir') ? 'selected' : '' ?>>Kasir</option>
                <option value="admin" <?= (($edit['role'] ?? '') == 'admin') ? 'selected' : '' ?>>Admin</option>
              </select>
            </div>

            <div class="col-12">
              <label class="form-label">
                Password
                <?php if ($edit): ?>
                  <small class="text-muted">(kosongkan kalau gak mau ubah)</small>
                <?php else: ?>
                  <span class="text-danger">*</span>
                <?php endif; ?>
              </label>
              <div class="input-group">
  <span class="input-group-text"><i class="bi bi-key"></i></span>
  <input type="password" name="password" class="form-control"
         placeholder="<?= $edit ? 'Kosongkan kalau gak diubah' : 'Minimal 6 karakter' ?>"
         <?= $edit ? '' : 'required' ?>>
  <button type="button" class="btn btn-outline-secondary" onclick="togglePass(this)" tabindex="-1">
    <i class="bi bi-eye"></i>
  </button>
</div>
              <small class="text-muted">
                <?php if ($edit): ?>
                  Password tidak ditampilkan karena alasan keamanan.
                <?php else: ?>
                  Password akan dienkripsi otomatis (MD5).
                <?php endif; ?>
              </small>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" name="simpan" class="btn btn-success">
            <i class="bi bi-check-circle"></i> Simpan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php if ($edit): ?>
<script>
  document.addEventListener('DOMContentLoaded', function() {
    var modal = new bootstrap.Modal(document.getElementById('modalUser'));
    modal.show();
  });
</script>
  <script>
function togglePass(btn) {
  const input = btn.previousElementSibling;
  const icon  = btn.querySelector('i');

  if (input.type === 'password') {
    input.type = 'text';
    icon.classList.replace('bi-eye', 'bi-eye-slash');
  } else {
    input.type = 'password';
    icon.classList.replace('bi-eye-slash', 'bi-eye');
  }
}
</script>
<?php endif; ?>

<script>
// ============================================
// LOAD USERS (AJAX)
// ============================================
let currentPage = 1;
let searchTimer = null;

function loadUsers(page = 1) {
  currentPage = page;
  const q = document.getElementById('searchUsers').value;

  const grid = document.getElementById('userGrid');
  grid.innerHTML = '<div class="col-12 text-center text-muted py-5"><div class="spinner-border spinner-border-sm me-2"></div> Memuat...</div>';

  fetch('users-ajax.php?page=' + page + '&q=' + encodeURIComponent(q))
    .then(res => res.json())
    .then(data => {
      grid.innerHTML = data.cards;
      document.getElementById('paginationArea').innerHTML = data.pagination;
      document.getElementById('totalInfo').innerText = 'Total: ' + data.total + ' user';
    })
    .catch(err => {
      grid.innerHTML = '<div class="col-12 text-center text-danger py-5">Gagal memuat data: ' + err + '</div>';
    });
}

// Live search
document.getElementById('searchUsers').addEventListener('input', function() {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => {
    loadUsers(1);
  }, 300);
});

// Load pertama
loadUsers(1);

// ============================================
// AUTO REFRESH tiap 30 detik (buat update status online/offline)
// ============================================
setInterval(function() {
  // Cuma refresh kalau gak ada modal yang kebuka
  if (!document.querySelector('.modal.show')) {
    loadUsers(currentPage);
  }
}, 30000);
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>