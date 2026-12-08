<?php
// pages/supplier.php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/role.php';

cek_akses('admin');
$page_title = "Supplier";
$pesan = '';
$tipe  = '';

// Ambil flash message (kalau ada)
$flash = get_flash();
if ($flash) {
    $pesan = $flash['pesan'];
    $tipe  = $flash['tipe'];
}

// ============================================
// PROSES SIMPAN (TAMBAH / EDIT)
// ============================================
if (isset($_POST['simpan'])) {
    $id    = (int)($_POST['id'] ?? 0);
    $nama  = mysqli_real_escape_string($koneksi, trim($_POST['nama_supplier']));
    $no_hp = mysqli_real_escape_string($koneksi, trim($_POST['no_hp']));
    $alamat = mysqli_real_escape_string($koneksi, trim($_POST['alamat']));

    if ($nama === '') {
        $pesan = "Nama supplier wajib diisi!";
        $tipe  = "danger";
    } else {
        if ($id > 0) {
            $q = "UPDATE supplier SET
                    nama_supplier='$nama',
                    no_hp='$no_hp',
                    alamat='$alamat'
                  WHERE id=$id";
            $aksi = "diubah";
        } else {
            $q = "INSERT INTO supplier (nama_supplier, no_hp, alamat)
                  VALUES ('$nama', '$no_hp', '$alamat')";
            $aksi = "ditambahkan";
        }

        if (mysqli_query($koneksi, $q)) {
    flash_redirect("Supplier berhasil $aksi!", "success", "supplier.php");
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
    if (mysqli_query($koneksi, "DELETE FROM supplier WHERE id=$id")) {
    flash_redirect("Supplier berhasil dihapus!", "success", "supplier.php");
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
    $q_edit  = mysqli_query($koneksi, "SELECT * FROM supplier WHERE id=$id_edit");
    $edit    = mysqli_fetch_assoc($q_edit);
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
  <div class="page-heading-copy">
    <span class="page-icon"><i class="bi bi-truck"></i></span>
    <div>
      <p class="eyebrow mb-1">Data Master</p>
      <h1 class="h3 mb-1">Supplier</h1>
      <p class="text-muted mb-0">Kelola data pemasok barang toko.</p>
    </div>
  </div>
  <div class="heading-actions">
    <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalSupplier">
      <i class="bi bi-plus-circle"></i> Tambah Supplier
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
        <i class="bi bi-truck"></i>
        <span>Daftar Supplier</span>
      </h2>
      <p class="text-muted mb-0" id="totalInfo">Total: -</p>
    </div>
    <div class="input-group input-group-sm" style="min-width: 220px;">
      <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
      <input type="text" id="searchSupplier" class="form-control"
             placeholder="Cari supplier / no HP...">
    </div>
  </div>

  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th style="width: 50px;">#</th>
          <th>Nama Supplier</th>
          <th>No. HP</th>
          <th>Alamat</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody id="supplierTbody">
        <tr><td colspan="5" class="text-center text-muted py-4">
          <div class="spinner-border spinner-border-sm me-2"></div> Memuat data...
        </td></tr>
      </tbody>
    </table>
  </div>

  <div id="paginationArea" class="mt-3"></div>
</section>

<!-- ============================================ -->
<!-- MODAL TAMBAH / EDIT SUPPLIER -->
<!-- ============================================ -->
<div class="modal fade" id="modalSupplier" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="bi bi-truck"></i>
            <?= $edit ? 'Edit Supplier' : 'Tambah Supplier' ?>
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" value="<?= $edit['id'] ?? 0 ?>">

          <div class="mb-3">
            <label class="form-label">Nama Supplier <span class="text-danger">*</span></label>
            <input type="text" name="nama_supplier" class="form-control"
                   value="<?= htmlspecialchars($edit['nama_supplier'] ?? '') ?>"
                   placeholder="Contoh: PT Sumber Rejeki" required>
          </div>

          <div class="mb-3">
            <label class="form-label">No. HP</label>
            <input type="text" name="no_hp" class="form-control"
                   value="<?= htmlspecialchars($edit['no_hp'] ?? '') ?>"
                   placeholder="08xxxxxxxxxx">
          </div>

          <div class="mb-3">
            <label class="form-label">Alamat</label>
            <textarea name="alamat" rows="3" class="form-control"
                      placeholder="Opsional"><?= htmlspecialchars($edit['alamat'] ?? '') ?></textarea>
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
    var modal = new bootstrap.Modal(document.getElementById('modalSupplier'));
    modal.show();
  });
</script>
<?php endif; ?>
<script>
// ============================================
// LOAD SUPPLIER (AJAX)
// ============================================
let currentPage = 1;
let searchTimer = null;

function loadSupplier(page = 1) {
  currentPage = page;
  const q = document.getElementById('searchSupplier').value;

  const tbody = document.getElementById('supplierTbody');
  tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-2"></div> Memuat...</td></tr>';

  fetch('supplier-ajax.php?page=' + page + '&q=' + encodeURIComponent(q))
    .then(res => res.json())
    .then(data => {
      tbody.innerHTML = data.rows;
      document.getElementById('paginationArea').innerHTML = data.pagination;
      document.getElementById('totalInfo').innerText = 'Total: ' + data.total + ' supplier';
    })
    .catch(err => {
      tbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger py-4">Gagal memuat data: ' + err + '</td></tr>';
    });
}

// Live search
document.getElementById('searchSupplier').addEventListener('input', function() {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => {
    loadSupplier(1);
  }, 300);
});

// Load pertama
loadSupplier(1);
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>