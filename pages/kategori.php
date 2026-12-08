<?php
// pages/kategori.php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/role.php';

cek_akses('admin');

$page_title = "Kategori";
$pesan = '';
$tipe  = '';

// Ambil flash message (kalau ada)
$flash = get_flash();
if ($flash) {
    $pesan = $flash['pesan'];
    $tipe  = $flash['tipe'];
}

// ============================================
// PROSES SIMPAN
// ============================================
if (isset($_POST['simpan'])) {
    $id         = (int)($_POST['id'] ?? 0);
    $nama       = mysqli_real_escape_string($koneksi, trim($_POST['nama_kategori']));
    $keterangan = mysqli_real_escape_string($koneksi, trim($_POST['keterangan']));

    if ($nama === '') {
        $pesan = "Nama kategori wajib diisi!";
        $tipe  = "danger";
    } else {
        if ($id > 0) {
            $q = "UPDATE kategori SET nama_kategori='$nama', keterangan='$keterangan' WHERE id=$id";
            $aksi = "diubah";
        } else {
            $q = "INSERT INTO kategori (nama_kategori, keterangan) VALUES ('$nama', '$keterangan')";
            $aksi = "ditambahkan";
        }

        if (mysqli_query($koneksi, $q)) {
            // Redirect biar modal gak kebuka lagi
            flash_redirect("Kategori berhasil $aksi!", "success", "kategori.php");
        } else {
            $pesan = "Gagal: " . mysqli_error($koneksi);
            $tipe  = "danger";
        }
    }
}

// ============================================
// PROSES HAPUS
// ============================================
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    if (mysqli_query($koneksi, "DELETE FROM kategori WHERE id=$id")) {
        flash_redirect("Kategori berhasil dihapus!", "success", "kategori.php");
    } else {
        $pesan = "Gagal hapus: " . mysqli_error($koneksi);
        $tipe  = "danger";
    }
}

// ============================================
// AMBIL DATA UNTUK EDIT
// ============================================
$edit = null;
if (isset($_GET['edit'])) {
    $id_edit = (int)$_GET['edit'];
    $q_edit  = mysqli_query($koneksi, "SELECT * FROM kategori WHERE id=$id_edit");
    $edit    = mysqli_fetch_assoc($q_edit);
}


include __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
  <div class="page-heading-copy">
    <span class="page-icon"><i class="bi bi-tags"></i></span>
    <div>
      <p class="eyebrow mb-1">Data Master</p>
      <h1 class="h3 mb-1">Kategori</h1>
      <p class="text-muted mb-0">Kelola kategori produk toko kamu.</p>
    </div>
  </div>
  <div class="heading-actions">
    <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalKategori">
      <i class="bi bi-plus-circle"></i> Tambah Kategori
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
        <i class="bi bi-tags"></i>
        <span>Daftar Kategori</span>
      </h2>
      <p class="text-muted mb-0" id="totalInfo">Total: -</p>
    </div>
    <div class="input-group input-group-sm" style="min-width: 220px;">
      <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
      <input type="text" id="searchKategori" class="form-control"
             placeholder="Cari kategori...">
    </div>
  </div>

  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th style="width: 60px;">#</th>
          <th>Nama Kategori</th>
          <th>Keterangan</th>
          <th>Dibuat</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody id="kategoriTbody">
        <tr><td colspan="5" class="text-center text-muted py-4">
          <div class="spinner-border spinner-border-sm me-2"></div> Memuat data...
        </td></tr>
      </tbody>
    </table>
  </div>

  <div id="paginationArea" class="mt-3"></div>
</section>

<!-- ============================================ -->
<!-- MODAL TAMBAH / EDIT -->
<!-- ============================================ -->
<div class="modal fade" id="modalKategori" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="bi bi-tags"></i>
            <?= $edit ? 'Edit Kategori' : 'Tambah Kategori' ?>
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" value="<?= $edit['id'] ?? 0 ?>">

          <div class="mb-3">
            <label class="form-label">Nama Kategori <span class="text-danger">*</span></label>
            <input type="text" name="nama_kategori" class="form-control"
                   value="<?= htmlspecialchars($edit['nama_kategori'] ?? '') ?>"
                   placeholder="Contoh: Makanan" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Keterangan</label>
            <textarea name="keterangan" rows="3" class="form-control"
                      placeholder="Opsional"><?= htmlspecialchars($edit['keterangan'] ?? '') ?></textarea>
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
  // Kalau mode edit, otomatis buka modal
  document.addEventListener('DOMContentLoaded', function() {
    var modal = new bootstrap.Modal(document.getElementById('modalKategori'));
    modal.show();
  });
</script>
  
<?php endif; ?>
<script>
// ============================================
// LOAD KATEGORI (AJAX)
// ============================================
let currentPage = 1;
let searchTimer = null;

function loadKategori(page = 1) {
  currentPage = page;
  const q = document.getElementById('searchKategori').value;

  const tbody = document.getElementById('kategoriTbody');
  tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-2"></div> Memuat...</td></tr>';

  fetch('kategori-ajax.php?page=' + page + '&q=' + encodeURIComponent(q))
    .then(res => res.json())
    .then(data => {
      tbody.innerHTML = data.rows;
      document.getElementById('paginationArea').innerHTML = data.pagination;
      document.getElementById('totalInfo').innerText = 'Total: ' + data.total + ' kategori';
    })
    .catch(err => {
      tbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger py-4">Gagal memuat data: ' + err + '</td></tr>';
    });
}

// Live search
document.getElementById('searchKategori').addEventListener('input', function() {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => {
    loadKategori(1);
  }, 300);
});

// Load pertama
loadKategori(1);
      </script>

<?php include __DIR__ . '/../includes/footer.php'; ?>