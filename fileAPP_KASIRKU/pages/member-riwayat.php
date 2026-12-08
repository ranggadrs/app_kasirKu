<?php
// pages/member-riwayat.php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/role.php';

cek_akses(['admin', 'kasir']);

$id = (int)($_GET['id'] ?? 0);

$member = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM member WHERE id=$id"));
if (!$member) {
    header("Location: member.php");
    exit;
}

$page_title = "Riwayat Member";

// Ambil riwayat transaksi
$riwayat = mysqli_query($koneksi, "
    SELECT t.*, u.nama_lengkap
    FROM transaksi t
    JOIN users u ON t.user_id = u.id
    WHERE t.member_id = $id
    ORDER BY t.tanggal DESC
");

// Statistik
$total_belanja = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COALESCE(SUM(total),0) AS total FROM transaksi WHERE member_id=$id"))['total'];
$total_transaksi = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COUNT(*) AS total FROM transaksi WHERE member_id=$id"))['total'];

include __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
  <div class="page-heading-copy">
    <span class="page-icon"><i class="bi bi-clock-history"></i></span>
    <div>
      <p class="eyebrow mb-1">Member</p>
      <h1 class="h3 mb-1">Riwayat — <?= htmlspecialchars($member['nama_member']) ?></h1>
      <p class="text-muted mb-0"><?= htmlspecialchars($member['kode_member']) ?></p>
    </div>
  </div>
  <div class="heading-actions">
    <a href="member.php" class="btn btn-outline-secondary btn-sm">
      <i class="bi bi-arrow-left"></i> Kembali
    </a>
  </div>
</div>

<section class="row g-3 mb-3">
  <div class="col-12 col-lg-6">
    <div class="panel">
      <p class="text-muted small mb-1">Total Belanja</p>
      <h2 class="h3 text-success mb-0">Rp <?= number_format($total_belanja, 0, ',', '.') ?></h2>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="panel">
      <p class="text-muted small mb-1">Jumlah Transaksi</p>
      <h2 class="h3 mb-0"><?= $total_transaksi ?></h2>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="panel">
      <p class="text-muted small mb-1">Poin Saat Ini</p>
      <h2 class="h3 text-warning mb-0">
        <i class="bi bi-star-fill"></i> <?= number_format($member['poin']) ?>
      </h2>
    </div>
  </div>
</section>

<section class="panel">
  <div class="panel-header">
    <div>
      <h2 class="h5 mb-1 section-title">
        <i class="bi bi-receipt"></i>
        <span>Daftar Transaksi</span>
      </h2>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th>Kode</th>
          <th>Tanggal</th>
          <th>Kasir</th>
          <th>Total</th>
          <th>Metode</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (mysqli_num_rows($riwayat) == 0): ?>
          <tr>
            <td colspan="6" class="text-center text-muted py-4">
              <i class="bi bi-inbox fs-3 d-block mb-2"></i>
              Belum ada transaksi.
            </td>
          </tr>
        <?php else: ?>
          <?php while ($r = mysqli_fetch_assoc($riwayat)): ?>
            <tr>
              <td class="fw-semibold"><?= htmlspecialchars($r['kode_transaksi']) ?></td>
              <td>
                <div class="small"><?= date('d M Y', strtotime($r['tanggal'])) ?></div>
                <small class="text-muted"><?= date('H:i', strtotime($r['tanggal'])) ?></small>
              </td>
              <td><?= htmlspecialchars($r['nama_lengkap']) ?></td>
              <td class="fw-semibold text-success">Rp <?= number_format($r['total'], 0, ',', '.') ?></td>
              <td><span class="badge text-bg-light border"><?= strtoupper($r['metode_bayar']) ?></span></td>
              <td class="text-end">
                <a href="kasir-struk.php?id=<?= $r['id'] ?>" class="btn btn-light btn-sm" target="_blank">
                  <i class="bi bi-receipt"></i> Struk
                </a>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>