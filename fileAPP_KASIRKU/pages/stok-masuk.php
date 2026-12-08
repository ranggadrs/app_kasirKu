<?php
// pages/stok-masuk.php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/role.php';

cek_akses(['admin', 'kasir']);
$page_title = "Stok Masuk";
$pesan = '';
$tipe  = '';

// Ambil flash message (kalau ada)
$flash = get_flash();
if ($flash) {
    $pesan = $flash['pesan'];
    $tipe  = $flash['tipe'];
}

// ============================================
// PROSES SIMPAN STOK MASUK
// ============================================
if (isset($_POST['simpan'])) {
    $produk_id   = (int)($_POST['produk_id'] ?? 0);
    $supplier_id = (int)($_POST['supplier_id'] ?? 0);
    $qty         = (int)($_POST['qty'] ?? 0);
    $harga_beli  = (int)str_replace(['.', ','], '', $_POST['harga_beli'] ?? 0);
    $keterangan  = mysqli_real_escape_string($koneksi, trim($_POST['keterangan'] ?? ''));
    $user_id     = (int)$_SESSION['user_id'];

    if ($produk_id <= 0 || $qty <= 0) {
        $pesan = "Produk dan jumlah wajib diisi (jumlah harus > 0)!";
        $tipe  = "danger";
    } else {
        // Cek produk ada
        $cek = mysqli_query($koneksi, "SELECT * FROM produk WHERE id=$produk_id");
        if (mysqli_num_rows($cek) == 0) {
            $pesan = "Produk tidak ditemukan!";
            $tipe  = "danger";
        } else {
            $supp = $supplier_id > 0 ? $supplier_id : "NULL";

            // Mulai transaksi database biar aman
            mysqli_begin_transaction($koneksi);
            try {
                // 1. Insert riwayat stok masuk
                $q1 = "INSERT INTO stok_masuk (produk_id, supplier_id, user_id, qty, harga_beli, keterangan)
                       VALUES ($produk_id, $supp, $user_id, $qty, $harga_beli, '$keterangan')";
                mysqli_query($koneksi, $q1);

                // 2. Update stok produk
                $q2 = "UPDATE produk SET stok = stok + $qty WHERE id=$produk_id";
                mysqli_query($koneksi, $q2);

                // 3. Update harga beli terakhir (opsional)
                if ($harga_beli > 0) {
                    mysqli_query($koneksi, "UPDATE produk SET harga_beli=$harga_beli WHERE id=$produk_id");
                }

                mysqli_commit($koneksi);
flash_redirect("Stok masuk berhasil dicatat! Stok produk bertambah $qty.", "success", "stok-masuk.php");
} catch (Exception $e) {
                mysqli_rollback($koneksi);
                $pesan = "Gagal: " . $e->getMessage();
                $tipe  = "danger";
            }
        }
    }
}

// ============================================
// PROSES HAPUS (stok masuk + kurangi stok produk)
// ============================================
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $q  = mysqli_query($koneksi, "SELECT * FROM stok_masuk WHERE id=$id");
    $row = mysqli_fetch_assoc($q);

    if ($row) {
        mysqli_begin_transaction($koneksi);
        try {
            // Kurangi stok produk balik
            mysqli_query($koneksi, "UPDATE produk SET stok = stok - {$row['qty']} WHERE id={$row['produk_id']}");
            mysqli_query($koneksi, "DELETE FROM stok_masuk WHERE id=$id");
            mysqli_commit($koneksi);
flash_redirect("Riwayat stok masuk dihapus, stok produk dikurangi.", "success", "stok-masuk.php");
} catch (Exception $e) {
            mysqli_rollback($koneksi);
            $pesan = "Gagal hapus: " . $e->getMessage();
            $tipe  = "danger";
        }
    }
}

// ============================================
// AMBIL DATA PRODUK & SUPPLIER (buat dropdown)
// ============================================
$produk_list   = mysqli_query($koneksi, "SELECT id, nama_produk, barcode, stok FROM produk ORDER BY nama_produk");
$supplier_list = mysqli_query($koneksi, "SELECT id, nama_supplier FROM supplier ORDER BY nama_supplier");

include __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
  <div class="page-heading-copy">
    <span class="page-icon"><i class="bi bi-box-arrow-in-down"></i></span>
    <div>
      <p class="eyebrow mb-1">Transaksi</p>
      <h1 class="h3 mb-1">Stok Masuk</h1>
      <p class="text-muted mb-0">Catat barang masuk dari supplier. Stok produk otomatis bertambah.</p>
    </div>
  </div>
  <div class="heading-actions">
    <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalStok">
      <i class="bi bi-plus-circle"></i> Tambah Stok Masuk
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
        <i class="bi bi-clock-history"></i>
        <span>Riwayat Stok Masuk</span>
      </h2>
      <p class="text-muted mb-0" id="totalInfo">Total: -</p>
    </div>
  </div>

  <!-- Filter -->
  <div class="row g-2 mb-3 p-3" style="background:#f8fafc; border-radius:10px;">
    <div class="col-12 col-md-3">
      <label class="form-label small mb-1">Cari</label>
      <input type="text" id="searchStok" class="form-control form-control-sm"
             placeholder="Produk / barcode / supplier...">
    </div>
    <div class="col-12 col-md-3">
      <label class="form-label small mb-1">Supplier</label>
      <select id="filterSupplier" class="form-select form-select-sm">
        <option value="0">Semua Supplier</option>
        <?php
        mysqli_data_seek($supplier_list, 0);
        while ($s = mysqli_fetch_assoc($supplier_list)):
        ?>
          <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nama_supplier']) ?></option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="col-6 col-md-3">
      <label class="form-label small mb-1">Dari Tanggal</label>
      <input type="date" id="filterTglDari" class="form-control form-control-sm">
    </div>
    <div class="col-6 col-md-3">
      <label class="form-label small mb-1">Sampai Tanggal</label>
      <input type="date" id="filterTglSampai" class="form-control form-control-sm">
    </div>
  </div>

  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th style="width: 50px;">#</th>
          <th>Tanggal</th>
          <th>Produk</th>
          <th>Supplier</th>
          <th>Qty</th>
          <th>Harga Beli</th>
          <th>Petugas</th>
          <th>Keterangan</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody id="stokTbody">
        <tr><td colspan="9" class="text-center text-muted py-4">
          <div class="spinner-border spinner-border-sm me-2"></div> Memuat data...
        </td></tr>
      </tbody>
    </table>
  </div>

  <div id="paginationArea" class="mt-3"></div>
</section>

<!-- ============================================ -->
<!-- MODAL TAMBAH STOK MASUK -->
<!-- ============================================ -->
<div class="modal fade" id="modalStok" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="bi bi-box-arrow-in-down"></i>
            Tambah Stok Masuk
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Produk <span class="text-danger">*</span></label>
            <select name="produk_id" class="form-select" id="selectProduk" required>
              <option value="">-- Pilih Produk --</option>
              <?php
              mysqli_data_seek($produk_list, 0);
              while ($p = mysqli_fetch_assoc($produk_list)):
              ?>
                <option value="<?= $p['id'] ?>"
                        data-harga="<?= $p['stok'] ?>"
                        data-barcode="<?= htmlspecialchars($p['barcode']) ?>">
                  <?= htmlspecialchars($p['nama_produk']) ?> (Stok: <?= $p['stok'] ?>)
                </option>
              <?php endwhile; ?>
            </select>
            <small class="text-muted" id="infoStok"></small>
          </div>

          <div class="mb-3">
            <label class="form-label">Supplier</label>
            <select name="supplier_id" class="form-select">
              <option value="0">-- Tanpa Supplier --</option>
              <?php
              mysqli_data_seek($supplier_list, 0);
              while ($s = mysqli_fetch_assoc($supplier_list)):
              ?>
                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nama_supplier']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>

          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Jumlah Masuk <span class="text-danger">*</span></label>
              <input type="number" name="qty" class="form-control" min="1" value="1" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Harga Beli / Satuan</label>
              <div class="input-group">
                <span class="input-group-text">Rp</span>
                <input type="number" name="harga_beli" class="form-control" min="0" value="0">
              </div>
            </div>
          </div>

          <div class="mt-3">
            <label class="form-label">Keterangan</label>
            <textarea name="keterangan" rows="2" class="form-control"
                      placeholder="Opsional, contoh: Restock mingguan"></textarea>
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

<script>
// Info stok saat pilih produk
document.getElementById('selectProduk')?.addEventListener('change', function() {
  const opt = this.options[this.selectedIndex];
  const stok = opt.getAttribute('data-harga');
  document.getElementById('infoStok').innerText = stok !== null ? 'Stok saat ini: ' + stok : '';
});
</script>
<script>
// ============================================
// LOAD STOK MASUK (AJAX)
// ============================================
let currentPage = 1;
let searchTimer = null;

function loadStok(page = 1) {
  currentPage = page;
  const q          = document.getElementById('searchStok').value;
  const supplier   = document.getElementById('filterSupplier').value;
  const tgl_dari   = document.getElementById('filterTglDari').value;
  const tgl_sampai = document.getElementById('filterTglSampai').value;

  const tbody = document.getElementById('stokTbody');
  tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-2"></div> Memuat...</td></tr>';

  const url = 'stok-masuk-ajax.php?page=' + page
    + '&q=' + encodeURIComponent(q)
    + '&supplier=' + supplier
    + '&tgl_dari=' + tgl_dari
    + '&tgl_sampai=' + tgl_sampai;

  fetch(url)
    .then(res => res.json())
    .then(data => {
      tbody.innerHTML = data.rows;
      document.getElementById('paginationArea').innerHTML = data.pagination;
      document.getElementById('totalInfo').innerText = 'Total: ' + data.total + ' riwayat';
    })
    .catch(err => {
      tbody.innerHTML = '<tr><td colspan="9" class="text-center text-danger py-4">Gagal memuat data: ' + err + '</td></tr>';
    });
}

// Live search
document.getElementById('searchStok').addEventListener('input', function() {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => { loadStok(1); }, 300);
});

// Filter supplier
document.getElementById('filterSupplier').addEventListener('change', function() {
  loadStok(1);
});

// Filter tanggal
document.getElementById('filterTglDari').addEventListener('change', function() {
  loadStok(1);
});
document.getElementById('filterTglSampai').addEventListener('change', function() {
  loadStok(1);
});

// Load pertama
loadStok(1);
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>