<?php
// pages/dashboard.php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/role.php';

cek_akses(['admin', 'kasir']);

$page_title = "Dashboard";

$error = $_GET['error'] ?? '';

// ============================================
// STATISTIK UMUM
// ============================================
$total_produk    = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM produk"))['total'];
$total_kategori  = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM kategori"))['total'];
$total_member    = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM member"))['total'];
$total_transaksi = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM transaksi"))['total'];

// ============================================
// PENDAPATAN
// ============================================
$hari_ini = date('Y-m-d');
$pendapatan_hari_ini = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COALESCE(SUM(total),0) AS total FROM transaksi WHERE DATE(tanggal)='$hari_ini'"))['total'];

$minggu_ini = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COALESCE(SUM(total),0) AS total FROM transaksi 
     WHERE YEARWEEK(tanggal, 1) = YEARWEEK(NOW(), 1)"))['total'];

$bulan_ini = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COALESCE(SUM(total),0) AS total FROM transaksi 
     WHERE MONTH(tanggal) = MONTH(NOW()) AND YEAR(tanggal) = YEAR(NOW())"))['total'];

// ============================================
// GRAFIK PENJUALAN 7 HARI
// ============================================
$grafik_labels = [];
$grafik_data   = [];

for ($i = 6; $i >= 0; $i--) {
    $tgl = date('Y-m-d', strtotime("-$i days"));
    $grafik_labels[] = date('d M', strtotime($tgl));

    $q = mysqli_query($koneksi, "SELECT COALESCE(SUM(total),0) AS total FROM transaksi WHERE DATE(tanggal)='$tgl'");
    $grafik_data[] = (int)mysqli_fetch_assoc($q)['total'];
}

// ============================================
// TRANSAKSI HARI INI
// ============================================
$trx_hari_ini = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COUNT(*) AS jumlah FROM transaksi WHERE DATE(tanggal)='$hari_ini'"))['jumlah'];

// ============================================
// TOP 5 PRODUK TERLARIS (7 HARI)
// ============================================
$top_produk = mysqli_query($koneksi, "
    SELECT p.nama_produk, p.satuan, SUM(d.qty) AS total_qty, SUM(d.subtotal) AS total_omzet
    FROM transaksi_detail d
    JOIN produk p ON d.produk_id = p.id
    JOIN transaksi t ON d.transaksi_id = t.id
    WHERE t.tanggal >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY d.produk_id
    ORDER BY total_qty DESC
    LIMIT 5
");

// ============================================
// 5 TRANSAKSI TERBARU
// ============================================
$trx_terbaru = mysqli_query($koneksi, "
    SELECT t.*, u.nama_lengkap, m.nama_member
    FROM transaksi t
    JOIN users u ON t.user_id = u.id
    LEFT JOIN member m ON t.member_id = m.id
    ORDER BY t.tanggal DESC
    LIMIT 5
");

// ============================================
// STOK MENIPIS
// ============================================
$stok_minimal = mysqli_query($koneksi, "
    SELECT * FROM produk 
    WHERE stok <= stok_minimal 
    ORDER BY stok ASC 
    LIMIT 5
");

// ============================================
// MEMBER BARU
// ============================================
$member_baru = mysqli_query($koneksi, "
    SELECT * FROM member 
    ORDER BY id DESC 
    LIMIT 5
");

include __DIR__ . '/../includes/header.php';
?>

<style>
  /* ============================================
     WELCOME BANNER
     ============================================ */
  .welcome-banner {
    background: linear-gradient(135deg, #0fa240 0%, #03d222 100%);
    color: #fff;
    border-radius: 16px;
    padding: 24px;
    position: relative;
    overflow: hidden;
    margin-bottom: 20px;
    box-shadow: 0 10px 30px rgba(102,126,234,.25);
  }
  .welcome-banner::before {
    content: '';
    position: absolute;
    top: -50%; right: -10%;
    width: 250px; height: 250px;
    background: rgba(255,255,255,.1);
    border-radius: 50%;
  }
  .welcome-banner::after {
    content: '';
    position: absolute;
    bottom: -40%; right: 20%;
    width: 150px; height: 150px;
    background: rgba(255,255,255,.08);
    border-radius: 50%;
  }
  .welcome-banner .content {
    position: relative;
    z-index: 1;
  }
  .welcome-banner h2 {
    font-weight: 700;
    margin-bottom: 4px;
  }
  .welcome-banner .badge-tanggal {
    background: rgba(255,255,255,.2);
    padding: 4px 10px;
    border-radius: 20px;
    font-size: .8rem;
    display: inline-block;
    margin-bottom: 8px;
  }

  /* ============================================
     STAT CARD
     ============================================ */
  .stat-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 14px;
    padding: 16px;
    display: flex;
    align-items: center;
    gap: 12px;
    transition: 0.2s;
    height: 100%;
  }
  .stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(0,0,0,.08);
  }
  .stat-card .icon-box {
    width: 48px; height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.4rem;
    flex-shrink: 0;
  }
  .stat-card .icon-box.blue   { background: #e0e7ff; color: #3730a3; }
  .stat-card .icon-box.green  { background: #d1fae5; color: #065f46; }
  .stat-card .icon-box.pink   { background: #fce7f3; color: #9d174d; }
  .stat-card .icon-box.orange { background: #fed7aa; color: #9a3412; }
  .stat-card .icon-box.purple { background: #e9d5ff; color: #6b21a8; }
  .stat-card .icon-box.cyan   { background: #cffafe; color: #155e75; }
  .stat-card .stat-info h3 {
    font-size: 1.5rem;
    font-weight: 700;
    margin: 0;
    line-height: 1.1;
  }
  .stat-card .stat-info p {
    margin: 0;
    color: #6b7280;
    font-size: .8rem;
  }

  /* ============================================
     PANEL UMUM
     ============================================ */
  .dash-panel {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 14px;
    padding: 16px;
    height: 100%;
    display: flex;
    flex-direction: column;
  }
  .dash-panel .panel-title {
    font-size: .95rem;
    font-weight: 700;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 6px;
  }
  .dash-panel .panel-title .badge-pill {
    background: #f1f3f5;
    color: #6b7280;
    font-size: .7rem;
    padding: 2px 8px;
    border-radius: 20px;
    font-weight: 500;
    margin-left: auto;
  }

  /* List transaksi terbaru */
  .trx-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 0;
    border-bottom: 1px solid #f1f3f5;
  }
  .trx-item:last-child { border-bottom: none; }
  .trx-item .trx-icon {
    width: 36px; height: 36px;
    border-radius: 10px;
    background: #d1fae5;
    color: #065f46;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .trx-item .trx-info { flex: 1; min-width: 0; }
  .trx-item .trx-info .nama {
    font-weight: 600;
    font-size: .85rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .trx-item .trx-info small {
    color: #6b7280;
    font-size: .75rem;
  }
  .trx-item .trx-total {
    font-weight: 700;
    color: #059669;
    font-size: .85rem;
    text-align: right;
  }

  /* Top produk */
  .top-produk-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 0;
  }
  .top-produk-item .rank {
    width: 28px; height: 28px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: .8rem;
    flex-shrink: 0;
  }
  .top-produk-item .rank.gold   { background: #fef3c7; color: #92400e; }
  .top-produk-item .rank.silver { background: #e5e7eb; color: #374151; }
  .top-produk-item .rank.bronze { background: #fed7aa; color: #9a3412; }
  .top-produk-item .rank.normal { background: #f1f3f5; color: #6b7280; }
  .top-produk-item .info { flex: 1; min-width: 0; }
  .top-produk-item .info .nama {
    font-weight: 600;
    font-size: .85rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .top-produk-item .info small { color: #6b7280; font-size: .75rem; }
  .top-produk-item .qty {
    font-weight: 700;
    color: #059669;
    font-size: .85rem;
  }

  /* Stok menipis */
  .stok-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid #f1f3f5;
    font-size: .85rem;
  }
  .stok-item:last-child { border-bottom: none; }

  /* Warna icon di judul panel */
  .icon-green  { color: #059669; }
  .icon-blue   { color: #2563eb; }
  .icon-orange { color: #ea580c; }
  .icon-purple { color: #7c3aed; }
  .icon-pink   { color: #db2777; }
  .icon-red    { color: #dc2626; }
</style>

<?php if ($error == 'akses'): ?>
  <div class="alert alert-danger alert-dismissible fade show">
    <i class="bi bi-shield-x"></i> Kamu tidak punya akses ke halaman itu!
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>

<!-- ============================================ -->
<!-- WELCOME BANNER -->
<!-- ============================================ -->
<div class="welcome-banner">
  <div class="content">
    <div class="badge-tanggal">
      <i class="bi bi-calendar-event"></i>
      <?= date('d F Y') ?> • <span id="jamLive"><?= date('H:i') ?></span>
    </div>
    <h2>
      <?php
        $jam = (int)date('H');
        if ($jam < 11) $sapaan = 'Selamat Pagi';
        elseif ($jam < 15) $sapaan = 'Selamat Siang';
        elseif ($jam < 19) $sapaan = 'Selamat Sore';
        else $sapaan = 'Selamat Malam';
      ?>
      <?= $sapaan ?>, <?= htmlspecialchars($_SESSION['nama']) ?>! 👋
    </h2>
    <p class="mb-0" style="opacity:.9;">
      <?php if (is_admin()): ?>
        Semoga hari ini penjualan toko makin ramai!
      <?php else: ?>
        Siap melayani pelanggan hari ini?
      <?php endif; ?>
    </p>
  </div>
</div>

<!-- ============================================ -->
<!-- STAT CARDS -->
<!-- ============================================ -->
<section class="row g-3 mb-3">
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="icon-box blue"><i class="bi bi-box-seam"></i></div>
      <div class="stat-info">
        <h3><?= $total_produk ?></h3>
        <p>Produk</p>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="icon-box pink"><i class="bi bi-tags"></i></div>
      <div class="stat-info">
        <h3><?= $total_kategori ?></h3>
        <p>Kategori</p>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="icon-box green"><i class="bi bi-people"></i></div>
      <div class="stat-info">
        <h3><?= $total_member ?></h3>
        <p>Member</p>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="icon-box orange"><i class="bi bi-receipt"></i></div>
      <div class="stat-info">
        <h3><?= $total_transaksi ?></h3>
        <p>Transaksi</p>
      </div>
    </div>
  </div>
</section>

<!-- ============================================ -->
<!-- PENDAPATAN CARDS -->
<!-- ============================================ -->
<section class="row g-3 mb-3">
  <div class="col-12 col-md-4">
    <div class="stat-card">
      <div class="icon-box cyan"><i class="bi bi-cash-coin"></i></div>
      <div class="stat-info">
        <h3 style="font-size:1.1rem;">Rp <?= number_format($pendapatan_hari_ini, 0, ',', '.') ?></h3>
        <p>Pendapatan Hari Ini</p>
      </div>
    </div>
  </div>
  <div class="col-12 col-md-4">
    <div class="stat-card">
      <div class="icon-box purple"><i class="bi bi-graph-up-arrow"></i></div>
      <div class="stat-info">
        <h3 style="font-size:1.1rem;">Rp <?= number_format($minggu_ini, 0, ',', '.') ?></h3>
        <p>Pendapatan Minggu Ini</p>
      </div>
    </div>
  </div>
  <div class="col-12 col-md-4">
    <div class="stat-card">
      <div class="icon-box green"><i class="bi bi-calendar-check"></i></div>
      <div class="stat-info">
        <h3 style="font-size:1.1rem;">Rp <?= number_format($bulan_ini, 0, ',', '.') ?></h3>
        <p>Pendapatan Bulan Ini</p>
      </div>
    </div>
  </div>
</section>

<!-- ============================================ -->
<!-- GRAFIK + TRANSAKSI TERBARU -->
<!-- ============================================ -->
<section class="row g-3 mb-3">
  <!-- Grafik -->
  <div class="col-12 col-lg-8">
    <div class="dash-panel">
      <div class="panel-title">
        <i class="bi bi-graph-up icon-blue"></i>
        Grafik Penjualan
        <span class="badge-pill">7 Hari Terakhir</span>
      </div>
      <div style="position: relative; height: 280px;">
        <canvas id="grafikPenjualan"></canvas>
      </div>
    </div>
  </div>

  <!-- Transaksi terbaru -->
  <div class="col-12 col-lg-4">
    <div class="dash-panel">
      <div class="panel-title">
        <i class="bi bi-clock-history icon-green"></i>
        Transaksi Terbaru
      </div>
      <?php if (mysqli_num_rows($trx_terbaru) == 0): ?>
        <p class="text-muted small text-center py-4 mb-0">Belum ada transaksi.</p>
      <?php else: ?>
        <?php while ($t = mysqli_fetch_assoc($trx_terbaru)): ?>
          <div class="trx-item">
            <div class="trx-icon"><i class="bi bi-receipt"></i></div>
            <div class="trx-info">
              <div class="nama">
                <?= htmlspecialchars($t['nama_member'] ?? 'Umum') ?>
              </div>
              <small>
                <?= date('d M H:i', strtotime($t['tanggal'])) ?>
                • <?= htmlspecialchars($t['nama_lengkap']) ?>
              </small>
            </div>
            <div class="trx-total">
              Rp <?= number_format($t['total'], 0, ',', '.') ?>
            </div>
          </div>
        <?php endwhile; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ============================================ -->
<!-- TOP PRODUK + STOK MENIPIS + MEMBER BARU -->
<!-- ============================================ -->
<section class="row g-3">
  <!-- Top Produk -->
  <div class="col-12 col-lg-4">
    <div class="dash-panel">
      <div class="panel-title">
        <i class="bi bi-trophy icon-orange"></i>
        Produk Terlaris
        <span class="badge-pill">7 Hari</span>
      </div>
      <?php if (mysqli_num_rows($top_produk) == 0): ?>
        <p class="text-muted small text-center py-4 mb-0">Belum ada penjualan.</p>
      <?php else: ?>
        <?php $no = 1; while ($p = mysqli_fetch_assoc($top_produk)): ?>
          <?php
            if ($no == 1) $rank_class = 'gold';
            elseif ($no == 2) $rank_class = 'silver';
            elseif ($no == 3) $rank_class = 'bronze';
            else $rank_class = 'normal';
          ?>
          <div class="top-produk-item">
            <div class="rank <?= $rank_class ?>"><?= $no ?></div>
            <div class="info">
              <div class="nama"><?= htmlspecialchars($p['nama_produk']) ?></div>
              <small>Rp <?= number_format($p['total_omzet'], 0, ',', '.') ?></small>
            </div>
            <div class="qty"><?= $p['total_qty'] ?> <?= htmlspecialchars($p['satuan']) ?></div>
          </div>
        <?php $no++; endwhile; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- Stok Menipis -->
  <div class="col-12 col-lg-4">
    <div class="dash-panel">
      <div class="panel-title">
        <i class="bi bi-exclamation-triangle icon-red"></i>
        Stok Menipis
      </div>
      <?php if (mysqli_num_rows($stok_minimal) == 0): ?>
        <p class="text-muted small text-center py-4 mb-0">
          <i class="bi bi-check-circle text-success"></i><br>
          Semua stok aman 👍
        </p>
      <?php else: ?>
        <?php while ($s = mysqli_fetch_assoc($stok_minimal)): ?>
          <div class="stok-item">
            <span><?= htmlspecialchars($s['nama_produk']) ?></span>
            <span class="badge <?= $s['stok'] <= 0 ? 'text-bg-danger' : 'text-bg-warning' ?>">
              <?= $s['stok'] ?> <?= htmlspecialchars($s['satuan']) ?>
            </span>
          </div>
        <?php endwhile; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- Member Baru -->
  <div class="col-12 col-lg-4">
    <div class="dash-panel">
      <div class="panel-title">
        <i class="bi bi-person-plus icon-pink"></i>
        Member Baru
      </div>
      <?php if (mysqli_num_rows($member_baru) == 0): ?>
        <p class="text-muted small text-center py-4 mb-0">Belum ada member.</p>
      <?php else: ?>
        <?php while ($m = mysqli_fetch_assoc($member_baru)): ?>
          <div class="stok-item">
            <div>
              <div style="font-weight:600; font-size:.85rem;">
                <?= htmlspecialchars($m['nama_member']) ?>
              </div>
              <small class="text-muted"><?= htmlspecialchars($m['kode_member']) ?></small>
            </div>
            <span class="badge text-bg-warning">
              <i class="bi bi-star-fill"></i> <?= $m['poin'] ?>
            </span>
          </div>
        <?php endwhile; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ============================================ -->
<!-- CHART.JS -->
<!-- ============================================ -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
  // Jam real-time
  setInterval(function() {
    const now = new Date();
    const jam = String(now.getHours()).padStart(2, '0');
    const menit = String(now.getMinutes()).padStart(2, '0');
    const el = document.getElementById('jamLive');
    if (el) el.innerText = jam + ':' + menit;
  }, 1000);

  // Grafik Penjualan
  const ctx = document.getElementById('grafikPenjualan');
  if (ctx) {
    new Chart(ctx, {
      type: 'line',
      data: {
        labels: <?= json_encode($grafik_labels) ?>,
        datasets: [{
          label: 'Penjualan (Rp)',
          data: <?= json_encode($grafik_data) ?>,
          borderColor: '#667eea',
          backgroundColor: 'rgba(102,126,234,.15)',
          borderWidth: 3,
          fill: true,
          tension: 0.4,
          pointBackgroundColor: '#667eea',
          pointBorderColor: '#fff',
          pointBorderWidth: 2,
          pointRadius: 5,
          pointHoverRadius: 7,
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: function(context) {
                return 'Rp ' + context.parsed.y.toLocaleString('id-ID');
              }
            }
          }
        },
        scales: {
          y: {
            beginAtZero: true,
            ticks: {
              callback: function(value) {
                if (value >= 1000000) return 'Rp ' + (value/1000000).toFixed(1) + 'jt';
                if (value >= 1000) return 'Rp ' + (value/1000).toFixed(0) + 'rb';
                return 'Rp ' + value;
              },
              font: { size: 11 }
            },
            grid: { color: '#f1f3f5' }
          },
          x: {
            grid: { display: false },
            ticks: { font: { size: 11 } }
          }
        }
      }
    });
  }
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>