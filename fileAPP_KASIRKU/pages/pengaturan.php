<?php
// pages/pengaturan.php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/role.php';

cek_akses('admin');

$page_title = "Pengaturan";
$pesan = '';
$tipe  = '';

// ============================================
// PROSES SIMPAN
// ============================================
if (isset($_POST['simpan'])) {
    $nama_toko       = mysqli_real_escape_string($koneksi, trim($_POST['nama_toko']));
    $alamat          = mysqli_real_escape_string($koneksi, trim($_POST['alamat']));
    $no_hp           = mysqli_real_escape_string($koneksi, trim($_POST['no_hp']));
    $pajak_persen    = (float)($_POST['pajak_persen'] ?? 0);
    $poin_per_rupiah = (int)($_POST['poin_per_rupiah'] ?? 0);
    $fonnte_token    = mysqli_real_escape_string($koneksi, trim($_POST['fonnte_token']));
    $info_rekening   = mysqli_real_escape_string($koneksi, trim($_POST['info_rekening'] ?? ''));

    if ($nama_toko === '') {
        $pesan = "Nama toko wajib diisi!";
        $tipe  = "danger";
    } else {
        // ============================================
        // UPLOAD QRIS (kalau ada file baru)
        // ============================================
        $qris_filename = null;

        if (isset($_FILES['qris']) && $_FILES['qris']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['qris']['name'], PATHINFO_EXTENSION));
            $allowed = ['png', 'jpg', 'jpeg'];

            if (!in_array($ext, $allowed)) {
                $pesan = "Format gambar harus PNG atau JPG!";
                $tipe  = "danger";
            } elseif ($_FILES['qris']['size'] > 2 * 1024 * 1024) {
                $pesan = "Ukuran gambar maksimal 2 MB!";
                $tipe  = "danger";
            } else {
                $target_dir = __DIR__ . '/../assets/images/';
                if (!is_dir($target_dir)) mkdir($target_dir, 0755, true);

                $qris_filename = 'qris.' . $ext;
                $target_file   = $target_dir . $qris_filename;

                // Hapus file QRIS lama (kalau ada, dengan ekstensi berbeda)
                foreach (['qris.png', 'qris.jpg', 'qris.jpeg'] as $old) {
                    if (file_exists($target_dir . $old) && $old !== $qris_filename) {
                        unlink($target_dir . $old);
                    }
                }

                if (!move_uploaded_file($_FILES['qris']['tmp_name'], $target_file)) {
                    $pesan = "Gagal upload gambar!";
                    $tipe  = "danger";
                    $qris_filename = null;
                }
            }
        }

        // Simpan ke database kalau gak ada error
        if ($tipe !== 'danger') {
            $qris_sql = $qris_filename ? ", qris_image='$qris_filename'" : "";
            $q = "UPDATE pengaturan SET
                    nama_toko='$nama_toko',
                    alamat='$alamat',
                    no_hp='$no_hp',
                    pajak_persen=$pajak_persen,
                    poin_per_rupiah=$poin_per_rupiah,
                    fonnte_token='$fonnte_token',
                    info_rekening='$info_rekening'
                    $qris_sql
                  WHERE id=1";

            if (mysqli_query($koneksi, $q)) {
                $pesan = "Pengaturan berhasil disimpan!";
                $tipe  = "success";
            } else {
                $pesan = "Gagal: " . mysqli_error($koneksi);
                $tipe  = "danger";
            }
        }
    }
}

// ============================================
// AMBIL DATA PENGATURAN
// ============================================
$setting = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM pengaturan LIMIT 1"));

// Kalau belum ada row, bikin default
if (!$setting) {
    mysqli_query($koneksi, "INSERT INTO pengaturan (nama_toko, pajak_persen, poin_per_rupiah) VALUES ('Nama Toko', 11, 15000)");
    $setting = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM pengaturan LIMIT 1"));
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
  <div class="page-heading-copy">
    <span class="page-icon"><i class="bi bi-gear"></i></span>
    <div>
      <p class="eyebrow mb-1">Sistem</p>
      <h1 class="h3 mb-1">Pengaturan</h1>
      <p class="text-muted mb-0">Atur informasi toko, pajak, poin, dan integrasi WA.</p>
    </div>
  </div>
</div>

<?php if ($pesan): ?>
  <div class="alert alert-<?= $tipe ?> alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($pesan) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>

<section class="row g-3">
  <!-- ============================================ -->
  <!-- FORM PENGATURAN -->
  <!-- ============================================ -->
  <div class="col-12 col-lg-8">
    <form method="POST" class="panel" enctype="multipart/form-data">
      <div class="panel-header">
        <div>
          <h2 class="h5 mb-1 section-title">
            <i class="bi bi-shop"></i>
            <span>Informasi Toko</span>
          </h2>
          <p class="text-muted mb-0">Data ini muncul di struk dan notifikasi WA.</p>
        </div>
      </div>

      <div class="row g-3">
        <!-- Nama Toko -->
        <div class="col-md-6">
          <label class="form-label">Nama Toko <span class="text-danger">*</span></label>
          <input type="text" name="nama_toko" class="form-control"
                 value="<?= htmlspecialchars($setting['nama_toko'] ?? '') ?>"
                 placeholder="Contoh: Toko Berkah Jaya" required>
          <small class="text-muted">Muncul di struk & WA.</small>
        </div>

        <!-- No HP -->
        <div class="col-md-6">
          <label class="form-label">No. HP Toko</label>
          <input type="text" name="no_hp" class="form-control"
                 value="<?= htmlspecialchars($setting['no_hp'] ?? '') ?>"
                 placeholder="08xxxxxxxxxx">
          <small class="text-muted">Muncul di struk.</small>
        </div>

        <!-- Alamat -->
        <div class="col-12">
          <label class="form-label">Alamat Toko</label>
          <textarea name="alamat" rows="2" class="form-control"
                    placeholder="Jl. Contoh No. 123, Kota"><?= htmlspecialchars($setting['alamat'] ?? '') ?></textarea>
        </div>
      </div>

      <hr class="my-4">

      <div class="panel-header" style="padding:0 0 12px 0; border:none;">
        <div>
          <h2 class="h5 mb-1 section-title">
            <i class="bi bi-calculator"></i>
            <span>Perhitungan</span>
          </h2>
          <p class="text-muted mb-0">Pajak & poin yang dipakai di kasir.</p>
        </div>
      </div>

      <div class="row g-3">
        <!-- Pajak -->
        <div class="col-md-6">
          <label class="form-label">Pajak (PPN)</label>
          <div class="input-group">
            <input type="number" name="pajak_persen" class="form-control"
                   value="<?= $setting['pajak_persen'] ?? 0 ?>"
                   min="0" max="100" step="0.01">
            <span class="input-group-text">%</span>
          </div>
          <small class="text-muted">Isi 0 kalau gak pakai pajak.</small>
        </div>

        <!-- Poin per Rupiah -->
        <div class="col-md-6">
          <label class="form-label">Poin per Rupiah</label>
          <div class="input-group">
            <span class="input-group-text">Rp</span>
            <input type="number" name="poin_per_rupiah" class="form-control"
                   value="<?= $setting['poin_per_rupiah'] ?? 15000 ?>"
                   min="1">
          </div>
          <small class="text-muted">
            Contoh: Rp 15.000 = 1 poin.
            Total belanja ÷ nilai ini = poin didapat.
          </small>
        </div>
      </div>

      <hr class="my-4">

      <div class="panel-header" style="padding:0 0 12px 0; border:none;">
        <div>
          <h2 class="h5 mb-1 section-title">
            <i class="bi bi-whatsapp text-success"></i>
            <span>Integrasi WhatsApp (Fonnte)</span>
          </h2>
          <p class="text-muted mb-0">Token dari dashboard Fonnte.</p>
        </div>
      </div>

      <div class="row g-3">
        <div class="col-12">
          <label class="form-label">Token Fonnte</label>
          <input type="text" name="fonnte_token" class="form-control"
                 value="<?= htmlspecialchars($setting['fonnte_token'] ?? '') ?>"
                 placeholder="Contoh: abc123xyz..."
                 autocomplete="off">
          <small class="text-muted">
            Ambil dari <a href="https://md.fonnte.com" target="_blank">md.fonnte.com</a> → Device → Token.
            Kosongkan kalau gak mau kirim WA.
          </small>
        </div>
        <div class="col-12">
  <label class="form-label">Info Rekening (buat Transfer)</label>
  <textarea name="info_rekening" rows="3" class="form-control"
            placeholder="Contoh:
BCA 1234567890
a/n Nama Pemilik"><?= htmlspecialchars($setting['info_rekening'] ?? '') ?></textarea>
  <small class="text-muted">Muncul di kasir kalau pelanggan pilih metode Transfer.</small>
</div>

<div class="col-12">
  <label class="form-label">Gambar QRIS</label>
  <?php if (!empty($setting['qris_image']) && file_exists(__DIR__ . '/../assets/images/' . $setting['qris_image'])): ?>
    <div class="mb-2">
      <img src="../assets/images/<?= htmlspecialchars($setting['qris_image']) ?>?v=<?= time() ?>"
           alt="QRIS" style="max-width: 200px; border: 1px solid #ddd; border-radius: 8px; padding: 8px;">
    </div>
  <?php endif; ?>
  <input type="file" name="qris" class="form-control" accept="image/png,image/jpeg">
  <small class="text-muted">Upload screenshot QRIS kamu (PNG/JPG, max 2 MB).</small>
</div>

        <?php if (!empty($setting['fonnte_token'])): ?>
          <div class="col-12">
            <div class="alert alert-success py-2 mb-0 small">
              <i class="bi bi-check-circle"></i> Token sudah diisi.
              <a href="../test_fonnte.php" target="_blank">Tes kirim WA</a>
            </div>
          </div>
        <?php else: ?>
          <div class="col-12">
            <div class="alert alert-warning py-2 mb-0 small">
              <i class="bi bi-exclamation-triangle"></i> Token belum diisi, WA notif gak akan terkirim.
            </div>
          </div>
        <?php endif; ?>
      </div>

      <div class="d-flex justify-content-end mt-4">
        <button type="submit" name="simpan" class="btn btn-success">
          <i class="bi bi-check-circle"></i> Simpan Pengaturan
        </button>
      </div>
    </form>
  </div>

  <!-- ============================================ -->
  <!-- INFO SIDEBAR -->
  <!-- ============================================ -->
  <div class="col-12 col-lg-4">
    <div class="panel mb-3">
      <h5 class="mb-3"><i class="bi bi-info-circle text-primary"></i> Info</h5>
      <ul class="list-unstyled small mb-0">
        <li class="mb-2">
          <i class="bi bi-check2 text-success"></i>
          <strong>Nama Toko</strong> dipakai di struk, kartu member, & WA.
        </li>
        <li class="mb-2">
          <i class="bi bi-check2 text-success"></i>
          <strong>Pajak</strong> otomatis dihitung di halaman kasir.
        </li>
        <li class="mb-2">
          <i class="bi bi-check2 text-success"></i>
          <strong>Poin</strong> otomatis ditambah ke member setelah transaksi.
        </li>
        <li>
          <i class="bi bi-check2 text-success"></i>
          <strong>Token Fonnte</strong> buat kirim notif WA ke member.
        </li>
      </ul>
    </div>

    <div class="panel">
      <h5 class="mb-3"><i class="bi bi-lightbulb text-warning"></i> Tips</h5>
      <p class="small text-muted mb-2">
        <strong>Pajak 11%</strong> = PPN standar Indonesia saat ini.
      </p>
      <p class="small text-muted mb-2">
        <strong>Poin Rp 15.000</strong> artinya tiap belanja Rp 15.000 dapat 1 poin.
      </p>
      <p class="small text-muted mb-0">
        Kalau gak pakai WA notif, isi token dengan tanda <code>-</code> atau biarkan kosong.
      </p>
    </div>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>