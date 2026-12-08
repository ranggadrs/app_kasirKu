<?php
// pages/ganti-password.php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/role.php';

cek_akses(['admin', 'kasir']);

$page_title = "Ganti Password";
$pesan = '';
$tipe  = '';
$user_id = (int)$_SESSION['user_id'];

if (isset($_POST['simpan'])) {
    $lama  = $_POST['password_lama'] ?? '';
    $baru  = $_POST['password_baru'] ?? '';
    $ulang = $_POST['password_ulang'] ?? '';

    if ($lama === '' || $baru === '' || $ulang === '') {
        $pesan = "Semua field wajib diisi!";
        $tipe  = "danger";
    } elseif (strlen($baru) < 6) {
        $pesan = "Password baru minimal 6 karakter!";
        $tipe  = "danger";
    } elseif ($baru !== $ulang) {
        $pesan = "Konfirmasi password gak cocok!";
        $tipe  = "danger";
    } else {
        // Cek password lama
        $lama_md5 = md5($lama);
        $cek = mysqli_query($koneksi, "SELECT id FROM users WHERE id=$user_id AND password='$lama_md5'");

        if (mysqli_num_rows($cek) == 0) {
            $pesan = "Password lama salah!";
            $tipe  = "danger";
        } else {
            $baru_md5 = md5($baru);
            if (mysqli_query($koneksi, "UPDATE users SET password='$baru_md5' WHERE id=$user_id")) {
                $pesan = "Password berhasil diubah!";
                $tipe  = "success";
            } else {
                $pesan = "Gagal: " . mysqli_error($koneksi);
                $tipe  = "danger";
            }
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
  <div class="page-heading-copy">
    <span class="page-icon"><i class="bi bi-key"></i></span>
    <div>
      <p class="eyebrow mb-1">Akun</p>
      <h1 class="h3 mb-1">Ganti Password</h1>
      <p class="text-muted mb-0">Ubah password akunmu sendiri.</p>
    </div>
  </div>
</div>

<?php if ($pesan): ?>
  <div class="alert alert-<?= $tipe ?> alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($pesan) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>

<div class="row justify-content-center">
  <div class="col-12 col-md-8 col-lg-5">
    <form method="POST" class="panel">
      <h5 class="mb-3"><i class="bi bi-shield-lock"></i> Password Baru</h5>

      <div class="mb-3">
  <label class="form-label">Password Lama <span class="text-danger">*</span></label>
  <div class="input-group">
    <input type="password" name="password_lama" class="form-control" required>
    <button type="button" class="btn btn-outline-secondary" onclick="togglePass(this)" tabindex="-1">
      <i class="bi bi-eye"></i>
    </button>
  </div>
</div>

<div class="mb-3">
  <label class="form-label">Password Baru <span class="text-danger">*</span></label>
  <div class="input-group">
    <input type="password" name="password_baru" class="form-control"
           minlength="6" required>
    <button type="button" class="btn btn-outline-secondary" onclick="togglePass(this)" tabindex="-1">
      <i class="bi bi-eye"></i>
    </button>
  </div>
  <small class="text-muted">Minimal 6 karakter.</small>
</div>

<div class="mb-3">
  <label class="form-label">Ulangi Password Baru <span class="text-danger">*</span></label>
  <div class="input-group">
    <input type="password" name="password_ulang" class="form-control"
           minlength="6" required>
    <button type="button" class="btn btn-outline-secondary" onclick="togglePass(this)" tabindex="-1">
      <i class="bi bi-eye"></i>
    </button>
  </div>
</div>

      <button type="submit" name="simpan" class="btn btn-success w-100">
        <i class="bi bi-check-circle"></i> Simpan Password Baru
      </button>
    </form>
  </div>
</div>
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

<?php include __DIR__ . '/../includes/footer.php'; ?>