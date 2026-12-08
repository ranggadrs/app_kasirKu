<?php
// pages/produk.php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/role.php';

cek_akses(['admin', 'kasir']);

$page_title = "Produk";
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
    $id           = (int)($_POST['id'] ?? 0);
    $barcode      = mysqli_real_escape_string($koneksi, trim($_POST['barcode'] ?? ''));
    $nama         = mysqli_real_escape_string($koneksi, trim($_POST['nama_produk'] ?? ''));
    $kategori_id  = (int)($_POST['kategori_id'] ?? 0);
    $harga_beli   = (int)str_replace(['.', ','], '', $_POST['harga_beli'] ?? 0);
    $harga_jual   = (int)str_replace(['.', ','], '', $_POST['harga_jual'] ?? 0);
    $stok         = (int)($_POST['stok'] ?? 0);
    $stok_minimal = (int)($_POST['stok_minimal'] ?? 5);
    $satuan       = mysqli_real_escape_string($koneksi, trim($_POST['satuan'] ?? 'pcs'));

    if ($barcode === '' || $nama === '' || $harga_jual <= 0) {
        $pesan = "Barcode, nama produk, dan harga jual wajib diisi!";
        $tipe  = "danger";
    } else {
        $cek = mysqli_query($koneksi, "SELECT id FROM produk WHERE barcode='$barcode' AND id != $id");

        if (mysqli_num_rows($cek) > 0) {
            $pesan = "Barcode sudah dipakai produk lain!";
            $tipe  = "danger";
        } else {
            $kat = $kategori_id > 0 ? $kategori_id : "NULL";

            if ($id > 0) {
                $q = "UPDATE produk SET
                        barcode='$barcode',
                        nama_produk='$nama',
                        kategori_id=$kat,
                        harga_beli=$harga_beli,
                        harga_jual=$harga_jual,
                        stok=$stok,
                        stok_minimal=$stok_minimal,
                        satuan='$satuan'
                      WHERE id=$id";
                $aksi = "diubah";
            } else {
                $q = "INSERT INTO produk
                        (barcode, nama_produk, kategori_id, harga_beli, harga_jual, stok, stok_minimal, satuan)
                      VALUES
                        ('$barcode', '$nama', $kat, $harga_beli, $harga_jual, $stok, $stok_minimal, '$satuan')";
                $aksi = "ditambahkan";
            }

            if (mysqli_query($koneksi, $q)) {
                flash_redirect("Produk berhasil $aksi!", "success", "produk.php");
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
    if (mysqli_query($koneksi, "DELETE FROM produk WHERE id=$id")) {
        flash_redirect("Produk berhasil dihapus!", "success", "produk.php");
    } else {
        $pesan = "Gagal hapus: " . mysqli_error($koneksi);
        $tipe  = "danger";
    }
}

// ============================================
// DATA EDIT
// ============================================
$edit = null;
if (isset($_GET['edit'])) {
    $id_edit = (int)$_GET['edit'];
    $q_edit  = mysqli_query($koneksi, "SELECT * FROM produk WHERE id=$id_edit");
    $edit    = mysqli_fetch_assoc($q_edit);
}

// ============================================
// DATA KATEGORI
// ============================================
$kategori_list = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori");

include __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
  <div class="page-heading-copy">
    <span class="page-icon"><i class="bi bi-box-seam"></i></span>
    <div>
      <p class="eyebrow mb-1">Data Master</p>
      <h1 class="h3 mb-1">Produk</h1>
      <p class="text-muted mb-0">Kelola produk, harga, dan stok toko.</p>
    </div>
  </div>
  <div class="heading-actions">
    <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalProduk">
      <i class="bi bi-plus-circle"></i> Tambah Produk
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
        <i class="bi bi-box-seam"></i>
        <span>Daftar Produk</span>
      </h2>
      <p class="text-muted mb-0" id="totalInfo">Total: -</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <select id="filterKategori" class="form-select form-select-sm" style="min-width:150px;">
        <option value="0">Semua Kategori</option>
        <?php
        mysqli_data_seek($kategori_list, 0);
        while ($k = mysqli_fetch_assoc($kategori_list)):
        ?>
          <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama_kategori']) ?></option>
        <?php endwhile; ?>
      </select>

      <div class="input-group input-group-sm" style="min-width:220px;">
        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
        <input type="text" id="searchProduk" class="form-control"
               placeholder="Cari nama / barcode...">
      </div>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table align-middle mb-0" id="produkTable">
      <thead>
        <tr>
          <th style="width:50px;">#</th>
          <th>Produk</th>
          <th>Kategori</th>
          <th>Harga Beli</th>
          <th>Harga Jual</th>
          <th>Stok</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody id="produkTbody">
        <tr>
          <td colspan="7" class="text-center text-muted py-4">
            <div class="spinner-border spinner-border-sm me-2"></div>
            Memuat data...
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  <div id="paginationArea" class="mt-3"></div>
</section>

<!-- ============================================ -->
<!-- MODAL TAMBAH / EDIT PRODUK -->
<!-- ============================================ -->
<div class="modal fade" id="modalProduk" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <form method="POST" id="formProduk">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="bi bi-box-seam"></i>
            <?= $edit ? 'Edit Produk' : 'Tambah Produk' ?>
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" value="<?= $edit['id'] ?? 0 ?>">

          <div class="row g-3">
            <!-- BARCODE -->
            <div class="col-md-6">
              <label class="form-label">Barcode <span class="text-danger">*</span></label>
              <div class="input-group">
                <input type="text" name="barcode" id="barcodeInput" class="form-control"
                       value="<?= htmlspecialchars($edit['barcode'] ?? '') ?>"
                       placeholder="Scan / ketik barcode" autocomplete="off" required>
                <button type="button" class="btn btn-primary" onclick="bukaScanner()" title="Scan Barcode">
                  <i class="bi bi-camera"></i>
                </button>
              </div>
              <small class="text-muted">Klik tombol kamera untuk scan barcode</small>
            </div>

            <!-- NAMA -->
            <div class="col-md-6">
              <label class="form-label">Nama Produk <span class="text-danger">*</span></label>
              <input type="text" name="nama_produk" class="form-control"
                     value="<?= htmlspecialchars($edit['nama_produk'] ?? '') ?>" required>
            </div>

            <!-- KATEGORI -->
            <div class="col-md-6">
              <label class="form-label">Kategori</label>
              <select name="kategori_id" class="form-select">
                <option value="0">-- Tanpa Kategori --</option>
                <?php
                mysqli_data_seek($kategori_list, 0);
                while ($k = mysqli_fetch_assoc($kategori_list)):
                ?>
                  <option value="<?= $k['id'] ?>" <?= (($edit['kategori_id'] ?? 0) == $k['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($k['nama_kategori']) ?>
                  </option>
                <?php endwhile; ?>
              </select>
            </div>

            <!-- SATUAN -->
            <div class="col-md-6">
              <label class="form-label">Satuan</label>
              <?php
                $satuan_list = ['pcs', 'kg', 'gram', 'liter', 'ml', 'botol', 'bungkus', 'sachet', 'box', 'pack', 'sak', 'galon', 'set', 'lusin', 'rim', 'meter'];
                $satuan_aktif = $edit['satuan'] ?? 'pcs';
              ?>
              <select name="satuan" class="form-select" required>
                <?php foreach ($satuan_list as $s): ?>
                  <option value="<?= $s ?>" <?= ($satuan_aktif == $s) ? 'selected' : '' ?>>
                    <?= ucfirst($s) ?>
                  </option>
                <?php endforeach; ?>
                <!-- Kalau satuan lama gak ada di list, tampilkan sebagai opsi extra -->
                <?php if (!in_array($satuan_aktif, $satuan_list) && $satuan_aktif): ?>
                  <option value="<?= htmlspecialchars($satuan_aktif) ?>" selected>
                    <?= htmlspecialchars($satuan_aktif) ?> (lama)
                  </option>
                <?php endif; ?>
              </select>
            </div>

            <!-- HARGA BELI -->
            <div class="col-md-6">
              <label class="form-label">Harga Beli</label>
              <div class="input-group">
                <span class="input-group-text">Rp</span>
                <input type="number" name="harga_beli" class="form-control"
                       value="<?= $edit['harga_beli'] ?? 0 ?>" min="0">
              </div>
            </div>

            <!-- HARGA JUAL -->
            <div class="col-md-6">
              <label class="form-label">Harga Jual <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text">Rp</span>
                <input type="number" name="harga_jual" class="form-control"
                       value="<?= $edit['harga_jual'] ?? '' ?>" min="0" required>
              </div>
            </div>

            <!-- STOK -->
            <div class="col-md-6">
              <label class="form-label">Stok</label>
              <input type="number" name="stok" class="form-control"
                     value="<?= $edit['stok'] ?? 0 ?>" min="0">
            </div>

            <!-- STOK MINIMAL -->
            <div class="col-md-6">
              <label class="form-label">Stok Minimal</label>
              <input type="number" name="stok_minimal" class="form-control"
                     value="<?= $edit['stok_minimal'] ?? 5 ?>" min="0">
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

<!-- ============================================ -->
<!-- MODAL SCANNER KAMERA -->
<!-- ============================================ -->
<div class="modal fade" id="modalScanner" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-camera"></i> Scan Barcode</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-0">
        <div id="reader"
             style="width:100%; min-height:300px; background:#000; display:flex; align-items:center; justify-content:center; color:#fff;">
          <div class="text-center">
            <i class="bi bi-camera fs-1"></i>
            <div class="mt-2 small">Kamera belum aktif</div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <div id="scannerStatus" class="small text-muted me-auto">Arahkan kamera ke barcode</div>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<script>
// ============================================
// BEEP SOUND
// ============================================
const beepAudio = new Audio('../../assets/sounds/beep.wav');
beepAudio.volume = 0.5;
beepAudio.preload = 'auto';

function playBeep() {
  try {
    beepAudio.currentTime = 0;
    beepAudio.play().catch(function (err) {
      console.log('Beep gagal:', err);
    });
  } catch (e) {
    console.log('Beep error:', e);
  }
}

// ============================================
// STATE
// ============================================
let currentPage = 1;
let searchTimer = null;
let scanStream = null;
let scanInterval = null;
let barcodeDetectorObj = null;

// ============================================
// LOAD PRODUK (AJAX)
// ============================================
function loadProduk(page = 1) {
  currentPage = page;
  const q = document.getElementById('searchProduk').value;
  const kategori = document.getElementById('filterKategori').value;
  const tbody = document.getElementById('produkTbody');

  tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-2"></div> Memuat...</td></tr>';

  const url = `produk-ajax.php?page=${page}&q=${encodeURIComponent(q)}&kategori=${kategori}`;

  fetch(url)
    .then(res => res.json())
    .then(data => {
      tbody.innerHTML = data.rows;
      document.getElementById('paginationArea').innerHTML = data.pagination;
      document.getElementById('totalInfo').innerText = 'Total: ' + data.total + ' produk';
    })
    .catch(err => {
      tbody.innerHTML = '<tr><td colspan="7" class="text-center text-danger py-4">Gagal memuat data: ' + err + '</td></tr>';
    });
}

document.getElementById('searchProduk').addEventListener('input', function () {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => loadProduk(1), 300);
});

document.getElementById('filterKategori').addEventListener('change', function () {
  loadProduk(1);
});

loadProduk(1);

// ============================================
// SCANNER KAMERA (BarcodeDetector Native)
// ============================================
const barcodeInput = document.getElementById('barcodeInput');

function bukaScanner() {
  // Cek HTTPS
  if (location.protocol !== 'https:' && location.hostname !== 'localhost') {
    alert('⚠️ Kamera butuh HTTPS!\n\nAlamat kamu: ' + location.protocol + '//' + location.host);
    return;
  }

  // Cek dukungan BarcodeDetector
  if (!('BarcodeDetector' in window)) {
    alert('⚠️ Browser kamu belum support BarcodeDetector.\n\nCoba pakai Chrome terbaru (Android).');
    return;
  }

  // Tampilkan modal
  const modalEl = document.getElementById('modalScanner');
  const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
  modal.show();

  // Init kamera setelah modal kebuka
  setTimeout(() => initScannerKamera(), 300);
}

async function initScannerKamera() {
  const statusEl = document.getElementById('scannerStatus');
  const reader = document.getElementById('reader');

  if (scanStream) return;

  statusEl.innerHTML = '<i class="bi bi-camera"></i> Mengaktifkan kamera...';

  try {
    scanStream = await navigator.mediaDevices.getUserMedia({
      video: { facingMode: 'environment' }
    });

    reader.innerHTML = '';
    const video = document.createElement('video');
    video.srcObject = scanStream;
    video.setAttribute('playsinline', 'true');
    video.setAttribute('autoplay', 'true');
    video.setAttribute('muted', 'true');
    video.style.width = '100%';
    video.style.height = '300px';
    video.style.objectFit = 'cover';
    video.style.display = 'block';
    reader.appendChild(video);

    video.onloadedmetadata = async function () {
      await video.play();
      statusEl.innerHTML = '<span class="text-primary"><i class="bi bi-camera"></i> Arahkan kamera ke barcode</span>';

      if (!barcodeDetectorObj) {
        barcodeDetectorObj = new BarcodeDetector({
          formats: ['ean_13', 'ean_8', 'code_128', 'code_39', 'upc_a', 'upc_e', 'itf', 'qr_code']
        });
      }

      scanInterval = setInterval(async () => {
        try {
          const barcodes = await barcodeDetectorObj.detect(video);
          if (barcodes.length > 0) {
            const kode = barcodes[0].rawValue;
            console.log('Barcode terdeteksi:', kode);

            playBeep();

            clearInterval(scanInterval);
            scanInterval = null;

            if (scanStream) {
              scanStream.getTracks().forEach(track => track.stop());
              scanStream = null;
            }

            bootstrap.Modal.getInstance(document.getElementById('modalScanner'))?.hide();

            barcodeInput.value = kode;
            barcodeInput.classList.add('is-valid');
            setTimeout(() => barcodeInput.classList.remove('is-valid'), 2000);
          }
        } catch (e) {}
      }, 300);
    };

  } catch (err) {
    console.error('Kamera error:', err);
    let pesan = '❌ Gagal akses kamera.<br><br>';
    if (err.name === 'NotAllowedError') {
      pesan += 'Izin kamera DITOLAK. Klik ikon 🔒 di address bar → Setelan Situs → Kamera → Izinkan.';
    } else if (err.name === 'NotFoundError') {
      pesan += 'Kamera tidak ditemukan.';
    } else if (err.name === 'NotReadableError') {
      pesan += 'Kamera sedang dipakai aplikasi lain. Tutup app lain dulu.';
    } else {
      pesan += 'Error: ' + err.message;
    }
    statusEl.innerHTML = '<span class="text-danger">' + pesan + '</span>';
  }
}

document.getElementById('modalScanner')?.addEventListener('hidden.bs.modal', function () {
  if (scanInterval) {
    clearInterval(scanInterval);
    scanInterval = null;
  }
  if (scanStream) {
    scanStream.getTracks().forEach(track => track.stop());
    scanStream = null;
  }
  const reader = document.getElementById('reader');
  if (reader) {
    reader.innerHTML = '<div class="text-center"><i class="bi bi-camera fs-1"></i><div class="mt-2 small">Kamera belum aktif</div></div>';
  }
});
</script>

<?php if ($edit): ?>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const modal = new bootstrap.Modal(document.getElementById('modalProduk'));
    modal.show();
  });
</script>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>