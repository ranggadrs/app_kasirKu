<?php
// pages/laporan.php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/role.php';

cek_akses('admin');

$page_title = "Laporan";

// ============================================
// FILTER PERIODE
// ============================================
$periode = $_GET['periode'] ?? 'hari_ini';
$tgl_mulai = $_GET['tgl_mulai'] ?? '';
$tgl_akhir = $_GET['tgl_akhir'] ?? '';

switch ($periode) {
    case 'hari_ini':
        $from = date('Y-m-d');
        $to   = date('Y-m-d');
        $label = "Hari Ini (" . date('d M Y') . ")";
        break;
    case '7_hari':
        $from = date('Y-m-d', strtotime('-6 days'));
        $to   = date('Y-m-d');
        $label = "7 Hari Terakhir";
        break;
    case '30_hari':
        $from = date('Y-m-d', strtotime('-29 days'));
        $to   = date('Y-m-d');
        $label = "30 Hari Terakhir";
        break;
    case 'bulan_ini':
        $from = date('Y-m-01');
        $to   = date('Y-m-t');
        $label = "Bulan " . date('F Y');
        break;
    case 'custom':
        $from = $tgl_mulai ?: date('Y-m-d');
        $to   = $tgl_akhir ?: date('Y-m-d');
        $label = "Custom: " . date('d M Y', strtotime($from)) . " - " . date('d M Y', strtotime($to));
        break;
    default:
        $from = date('Y-m-d');
        $to   = date('Y-m-d');
        $label = "Hari Ini";
}

// ============================================
// STATISTIK RINGKASAN
// ============================================
$q_stat = mysqli_query($koneksi, "
    SELECT 
        COUNT(*) AS jml_trx,
        COALESCE(SUM(total),0) AS total_pendapatan,
        COALESCE(SUM(diskon),0) AS total_diskon,
        COALESCE(SUM(pajak),0) AS total_pajak
    FROM transaksi 
    WHERE DATE(tanggal) BETWEEN '$from' AND '$to'
");
$stat = mysqli_fetch_assoc($q_stat);
$rata_rata = $stat['jml_trx'] > 0 ? $stat['total_pendapatan'] / $stat['jml_trx'] : 0;

// ============================================
// PRODUK TERLARIS
// ============================================
$q_terlaris = mysqli_query($koneksi, "
    SELECT 
        p.nama_produk,
        p.satuan,
        SUM(d.qty) AS total_qty,
        SUM(d.subtotal) AS total_omzet
    FROM transaksi_detail d
    JOIN produk p ON d.produk_id = p.id
    JOIN transaksi t ON d.transaksi_id = t.id
    WHERE DATE(t.tanggal) BETWEEN '$from' AND '$to'
    GROUP BY d.produk_id
    ORDER BY total_qty DESC
    LIMIT 10
");

// ============================================
// DETAIL TRANSAKSI
// ============================================
$q_detail = mysqli_query($koneksi, "
    SELECT t.*, u.nama_lengkap, m.nama_member
    FROM transaksi t
    JOIN users u ON t.user_id = u.id
    LEFT JOIN member m ON t.member_id = m.id
    WHERE DATE(t.tanggal) BETWEEN '$from' AND '$to'
    ORDER BY t.tanggal DESC
");

include __DIR__ . '/../includes/header.php';
?>

<div class="page-heading d-print-none">
  <div class="page-heading-copy">
    <span class="page-icon"><i class="bi bi-bar-chart-line"></i></span>
    <div>
      <p class="eyebrow mb-1">Laporan</p>
      <h1 class="h3 mb-1">Laporan Penjualan</h1>
      <p class="text-muted mb-0"><?= $label ?></p>
    </div>
  </div>
  <div class="heading-actions d-flex gap-2 flex-wrap">
  <div class="dropdown">
    <button class="btn btn-success btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
      <i class="bi bi-file-earmark-excel"></i> Export
    </button>
    <ul class="dropdown-menu">
      <li>
        <a class="dropdown-item" href="laporan-export.php?tipe=detail&periode=<?= $periode ?>&tgl_mulai=<?= $tgl_mulai ?>&tgl_akhir=<?= $tgl_akhir ?>">
          <i class="bi bi-list-ul"></i> Export Detail Transaksi
        </a>
      </li>
      <li>
        <a class="dropdown-item" href="laporan-export.php?tipe=rekap&periode=<?= $periode ?>&tgl_mulai=<?= $tgl_mulai ?>&tgl_akhir=<?= $tgl_akhir ?>">
          <i class="bi bi-calendar-check"></i> Export Rekap Harian
        </a>
      </li>
      <li>
        <a class="dropdown-item" href="laporan-export.php?tipe=produk&periode=<?= $periode ?>&tgl_mulai=<?= $tgl_mulai ?>&tgl_akhir=<?= $tgl_akhir ?>">
          <i class="bi bi-trophy"></i> Export Produk Terlaris
        </a>
      </li>
    </ul>
  </div>

  <button class="btn btn-outline-success btn-sm" onclick="window.print()">
    <i class="bi bi-printer"></i> Cetak
  </button>
</div>
</div>

<!-- ============================================ -->
<!-- FILTER (hidden saat print) -->
<!-- ============================================ -->
<section class="panel mb-3 d-print-none">
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-12 col-md-3">
      <label class="form-label small mb-1">Periode</label>
      <select name="periode" class="form-select form-select-sm" onchange="toggleCustom(this.value)">
        <option value="hari_ini" <?= $periode == 'hari_ini' ? 'selected' : '' ?>>Hari Ini</option>
        <option value="7_hari" <?= $periode == '7_hari' ? 'selected' : '' ?>>7 Hari Terakhir</option>
        <option value="30_hari" <?= $periode == '30_hari' ? 'selected' : '' ?>>30 Hari Terakhir</option>
        <option value="bulan_ini" <?= $periode == 'bulan_ini' ? 'selected' : '' ?>>Bulan Ini</option>
        <option value="custom" <?= $periode == 'custom' ? 'selected' : '' ?>>Custom</option>
      </select>
    </div>

    <div class="col-6 col-md-3 custom-date" style="<?= $periode == 'custom' ? '' : 'display:none;' ?>">
      <label class="form-label small mb-1">Dari Tanggal</label>
      <input type="date" name="tgl_mulai" class="form-control form-control-sm"
             value="<?= htmlspecialchars($tgl_mulai ?: date('Y-m-d')) ?>">
    </div>

    <div class="col-6 col-md-3 custom-date" style="<?= $periode == 'custom' ? '' : 'display:none;' ?>">
      <label class="form-label small mb-1">Sampai Tanggal</label>
      <input type="date" name="tgl_akhir" class="form-control form-control-sm"
             value="<?= htmlspecialchars($tgl_akhir ?: date('Y-m-d')) ?>">
    </div>

    <div class="col-12 col-md-3">
      <button type="submit" class="btn btn-success btn-sm w-100">
        <i class="bi bi-search"></i> Tampilkan
      </button>
    </div>
  </form>
</section>

<!-- ============================================ -->
<!-- HEADER PRINT -->
<!-- ============================================ -->
<div class="d-none d-print-block text-center mb-3">
  <?php $setting = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM pengaturan LIMIT 1")); ?>
  <h3 class="mb-1"><?= htmlspecialchars($setting['nama_toko'] ?? 'Toko') ?></h3>
  <div class="small"><?= htmlspecialchars($setting['alamat'] ?? '') ?></div>
  <div class="small"><?= htmlspecialchars($setting['no_hp'] ?? '') ?></div>
  <hr>
  <h4>Laporan Penjualan</h4>
  <div><?= $label ?></div>
  <div class="small text-muted">Dicetak: <?= date('d M Y H:i') ?></div>
</div>

<!-- ============================================ -->
<!-- RINGKASAN -->
<!-- ============================================ -->
<section class="row g-3 mb-3">
  <div class="col-6 col-lg-3">
    <div class="panel">
      <div class="d-flex align-items-center gap-2 mb-2">
        <i class="bi bi-cash-coin fs-4 text-success"></i>
        <span class="text-muted small">Total Pendapatan</span>
      </div>
      <h3 class="mb-0 text-success">Rp <?= number_format($stat['total_pendapatan'], 0, ',', '.') ?></h3>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="panel">
      <div class="d-flex align-items-center gap-2 mb-2">
        <i class="bi bi-receipt fs-4 text-primary"></i>
        <span class="text-muted small">Jumlah Transaksi</span>
      </div>
      <h3 class="mb-0"><?= number_format($stat['jml_trx']) ?></h3>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="panel">
      <div class="d-flex align-items-center gap-2 mb-2">
        <i class="bi bi-graph-up fs-4 text-warning"></i>
        <span class="text-muted small">Rata-rata / Trx</span>
      </div>
      <h3 class="mb-0">Rp <?= number_format($rata_rata, 0, ',', '.') ?></h3>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="panel">
      <div class="d-flex align-items-center gap-2 mb-2">
        <i class="bi bi-percent fs-4 text-danger"></i>
        <span class="text-muted small">Pajak Terkumpul</span>
      </div>
      <h3 class="mb-0">Rp <?= number_format($stat['total_pajak'], 0, ',', '.') ?></h3>
    </div>
  </div>
</section>

<div class="row g-3">
  <!-- ============================================ -->
  <!-- PRODUK TERLARIS -->
  <!-- ============================================ -->
  <div class="col-12 col-lg-5">
    <section class="panel h-100">
      <div class="panel-header">
        <div>
          <h2 class="h5 mb-1 section-title">
            <i class="bi bi-trophy text-warning"></i>
            <span>Produk Terlaris</span>
          </h2>
          <p class="text-muted mb-0 small">Top 10 berdasarkan qty terjual</p>
        </div>
      </div>

      <?php if (mysqli_num_rows($q_terlaris) == 0): ?>
        <div class="text-center text-muted py-4">
          <i class="bi bi-inbox fs-3 d-block mb-2"></i>
          Belum ada penjualan.
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead>
              <tr>
                <th style="width:40px;">#</th>
                <th>Produk</th>
                <th class="text-end">Qty</th>
                <th class="text-end">Omzet</th>
              </tr>
            </thead>
            <tbody>
              <?php $no = 1; while ($t = mysqli_fetch_assoc($q_terlaris)): ?>
                <tr>
                  <td class="fw-semibold">
                    <?php if ($no <= 3): ?>
                      <span class="badge text-bg-warning"><?= $no ?></span>
                    <?php else: ?>
                      <?= $no ?>
                    <?php endif; ?>
                  </td>
                  <td><?= htmlspecialchars($t['nama_produk']) ?></td>
                  <td class="text-end"><strong><?= $t['total_qty'] ?></strong> <?= htmlspecialchars($t['satuan']) ?></td>
                  <td class="text-end text-success small">
                    Rp <?= number_format($t['total_omzet'], 0, ',', '.') ?>
                  </td>
                </tr>
              <?php $no++; endwhile; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </div>

  <!-- ============================================ -->
  <!-- DETAIL TRANSAKSI -->
  <!-- ============================================ -->
  <div class="col-12 col-lg-7">
    <section class="panel h-100">
      <div class="panel-header">
        <div>
          <h2 class="h5 mb-1 section-title">
            <i class="bi bi-list-ul"></i>
            <span>Detail Transaksi</span>
          </h2>
          <p class="text-muted mb-0 small">Total <?= mysqli_num_rows($q_detail) ?> transaksi</p>
        </div>
      </div>

      <div class="table-responsive" style="max-height: 500px;">
        <table class="table align-middle mb-0">
          <thead>
            <tr>
              <th>Kode</th>
              <th>Waktu</th>
              <th>Kasir</th>
              <th>Member</th>
              <th class="text-end">Total</th>
              <th class="text-end d-print-none">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (mysqli_num_rows($q_detail) == 0): ?>
              <tr>
                <td colspan="6" class="text-center text-muted py-4">
                  <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                  Belum ada transaksi.
                </td>
              </tr>
            <?php else: ?>
              <?php while ($r = mysqli_fetch_assoc($q_detail)): ?>
                <tr>
                  <td class="fw-semibold small"><?= htmlspecialchars($r['kode_transaksi']) ?></td>
                  <td class="small">
                    <div><?= date('d M Y', strtotime($r['tanggal'])) ?></div>
                    <small class="text-muted"><?= date('H:i', strtotime($r['tanggal'])) ?></small>
                  </td>
                  <td class="small"><?= htmlspecialchars($r['nama_lengkap']) ?></td>
                  <td class="small">
                    <?= $r['nama_member'] ? htmlspecialchars($r['nama_member']) : '<span class="text-muted">-</span>' ?>
                  </td>
                  <td class="text-end fw-semibold text-success">
                    Rp <?= number_format($r['total'], 0, ',', '.') ?>
                  </td>
                  <td class="text-end d-print-none">
                    <a href="kasir-struk.php?id=<?= $r['id'] ?>" class="btn btn-light btn-sm" target="_blank">
                      <i class="bi bi-receipt"></i>
                    </a>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</div>

<script>
function toggleCustom(val) {
  document.querySelectorAll('.custom-date').forEach(el => {
    el.style.display = val === 'custom' ? '' : 'none';
  });
}
</script>

<style>
@media print {
  .admin-sidebar, .admin-navbar, .admin-footer, .page-heading, .d-print-none {
    display: none !important;
  }
  .admin-main { margin: 0 !important; }
  .dashboard-content { padding: 0 !important; }
  body { background: #fff !important; font-size: 11px; }
  .panel { border: 1px solid #ddd !important; box-shadow: none !important; }
  .row.g-3 { display: block !important; }
  .col-12, .col-lg-5, .col-lg-7 { width: 100% !important; margin-bottom: 15px; }
  .table-responsive { max-height: none !important; overflow: visible !important; }
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>