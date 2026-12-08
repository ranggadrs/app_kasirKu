<?php
// pages/kasir-struk.php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/role.php';

cek_akses('kasir');

$id = (int)($_GET['id'] ?? 0);
$trx = mysqli_fetch_assoc(mysqli_query($koneksi, "
    SELECT t.*, u.nama_lengkap, m.nama_member
    FROM transaksi t
    JOIN users u ON t.user_id = u.id
    LEFT JOIN member m ON t.member_id = m.id
    WHERE t.id = $id
"));

if (!$trx) {
    header("Location: kasir.php");
    exit;
}

$detail = mysqli_query($koneksi, "
    SELECT d.*, p.nama_produk, p.barcode
    FROM transaksi_detail d
    JOIN produk p ON d.produk_id = p.id
    WHERE d.transaksi_id = $id
");

$setting = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM pengaturan LIMIT 1"));

$page_title = "Struk Transaksi";
include __DIR__ . '/../includes/header.php';
?>

<div class="page-heading d-print-none">
  <div class="page-heading-copy">
    <span class="page-icon"><i class="bi bi-receipt"></i></span>
    <div>
      <p class="eyebrow mb-1">Transaksi</p>
      <h1 class="h3 mb-1">Struk Transaksi</h1>
      <p class="text-muted mb-0">Transaksi berhasil disimpan.</p>
    </div>
  </div>
  <div class="heading-actions">
    <a href="kasir.php" class="btn btn-success btn-sm">
      <i class="bi bi-plus-circle"></i> Transaksi Baru
    </a>
  </div>
</div>

<div class="row justify-content-center">
  <div class="col-12 col-md-6 col-lg-4">
    <div class="panel" id="strukArea">
      <div class="text-center mb-3">
        <h4 class="mb-0"><?= htmlspecialchars($setting['nama_toko'] ?? 'Toko') ?></h4>
        <small class="text-muted d-block"><?= htmlspecialchars($setting['alamat'] ?? '') ?></small>
        <small class="text-muted"><?= htmlspecialchars($setting['no_hp'] ?? '') ?></small>
      </div>
      <hr style="border-top: 2px dashed #999;">
      <div class="small">
        <div class="d-flex justify-content-between"><span>Kode</span><span><?= $trx['kode_transaksi'] ?></span></div>
        <div class="d-flex justify-content-between"><span>Tanggal</span><span><?= date('d/m/Y H:i', strtotime($trx['tanggal'])) ?></span></div>
        <div class="d-flex justify-content-between"><span>Kasir</span><span><?= htmlspecialchars($trx['nama_lengkap']) ?></span></div>
        <?php if ($trx['nama_member']): ?>
          <div class="d-flex justify-content-between"><span>Member</span><span><?= htmlspecialchars($trx['nama_member']) ?></span></div>
        <?php endif; ?>
      </div>
      <hr style="border-top: 2px dashed #999;">
      <div class="small">
        <?php mysqli_data_seek($detail, 0); while ($d = mysqli_fetch_assoc($detail)): ?>
          <div class="mb-1">
            <div><?= htmlspecialchars($d['nama_produk']) ?></div>
            <div class="d-flex justify-content-between">
              <span><?= $d['qty'] ?> x <?= number_format($d['harga_satuan'], 0, ',', '.') ?></span>
              <span><?= number_format($d['subtotal'], 0, ',', '.') ?></span>
            </div>
          </div>
        <?php endwhile; ?>
      </div>
      <hr style="border-top: 2px dashed #999;">
      <div class="small">
        <div class="d-flex justify-content-between"><span>Subtotal</span><span>Rp <?= number_format($trx['subtotal'], 0, ',', '.') ?></span></div>
        <?php if ($trx['diskon'] > 0): ?>
          <div class="d-flex justify-content-between"><span>Diskon</span><span>- Rp <?= number_format($trx['diskon'], 0, ',', '.') ?></span></div>
        <?php endif; ?>
        <div class="d-flex justify-content-between"><span>Pajak</span><span>Rp <?= number_format($trx['pajak'], 0, ',', '.') ?></span></div>
        <div class="d-flex justify-content-between fw-bold fs-6 mt-2 pt-2 border-top">
          <span>TOTAL</span><span>Rp <?= number_format($trx['total'], 0, ',', '.') ?></span>
        </div>
        <div class="d-flex justify-content-between mt-2"><span>Bayar (<?= strtoupper($trx['metode_bayar']) ?>)</span><span>Rp <?= number_format($trx['bayar'], 0, ',', '.') ?></span></div>
        <div class="d-flex justify-content-between"><span>Kembalian</span><span>Rp <?= number_format($trx['kembalian'], 0, ',', '.') ?></span></div>
      </div>
      <hr style="border-top: 2px dashed #999;">
      <div class="text-center small">
        <div>*** Terima Kasih ***</div>
        <div class="text-muted">Barang yang sudah dibeli tidak dapat ditukar</div>
      </div>
    </div>

    <div class="d-grid gap-2 d-print-none mt-3">
      <button class="btn btn-success" onclick="window.print()">
        <i class="bi bi-printer"></i> Cetak Struk
      </button>
    </div>
  </div>
</div>

<style>
@media print {
  .admin-sidebar, .admin-navbar, .admin-footer, .page-heading, .d-print-none {
    display: none !important;
  }
  .admin-main { margin: 0 !important; }
  .dashboard-content { padding: 0 !important; }
  body { background: #fff !important; }
  
  /* TAMBAHAN: Agar struk tidak terpotong saat di-print */
  .panel { 
    border: none !important; 
    box-shadow: none !important; 
    padding: 0 !important;
    margin: 0 !important;
  }
  .row { display: block !important; }
  .col-12, .col-md-6, .col-lg-4 { width: 100% !important; max-width: 100% !important; }
}
</style>

<!-- TAMBAHAN: Auto-print jika parameter print=1 (dari QRIS) -->
<?php if (isset($_GET['print']) && $_GET['print'] == '1'): ?>
<script>
  window.addEventListener('load', function () {
    setTimeout(function () {
      window.print();
    }, 800); // Delay 0.8 detik agar font & layout siap
  });
</script>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>