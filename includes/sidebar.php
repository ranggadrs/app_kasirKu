<?php
// includes/sidebar.php
require_once __DIR__ . '/role.php';
$current = basename($_SERVER['PHP_SELF'], '.php');
?>
<aside class="admin-sidebar" id="adminSidebar" aria-label="Main navigation">
  <div class="sidebar-header">
    <a class="brand-mark" href="../pages/dashboard.php" aria-label="APP KASIR">
      <img src="../assets/images/logo.png" alt="Logo Kasir" style="height: 35px; width: auto; object-fit: contain;" aria-hidden="true">
      <span class="brand-copy">
        <span class="brand-title">MY <small class="text-success">KASIRKU</small></span>
        <span class="brand-subtitle"><?= is_admin() ? 'Admin Panel' : 'Kasir Panel' ?></span>
      </span>
    </a>
  </div>

  <nav class="sidebar-nav">
    <a class="nav-link <?= $current == 'dashboard' ? 'active' : '' ?>" href="../pages/dashboard.php">
      <span class="nav-icon"><i class="bi bi-speedometer2"></i></span>
      <span class="nav-text">Dashboard</span>
    </a>

    <?php if (is_kasir()): ?>
      <a class="nav-link <?= $current == 'kasir' || $current == 'kasir-struk' ? 'active' : '' ?>" href="../pages/kasir.php">
        <span class="nav-icon"><i class="bi bi-cart-check"></i></span>
        <span class="nav-text">Kasir</span>
      </a>
    <?php endif; ?>

    <?php if (is_admin()): ?>
      <a class="nav-link <?= $current == 'kategori' ? 'active' : '' ?>" href="../pages/kategori.php">
        <span class="nav-icon"><i class="bi bi-tags"></i></span>
        <span class="nav-text">Kategori</span>
      </a>
    <?php endif; ?>

    <a class="nav-link <?= $current == 'produk' ? 'active' : '' ?>" href="../pages/produk.php">
      <span class="nav-icon"><i class="bi bi-box-seam"></i></span>
      <span class="nav-text">Produk</span>
    </a>

    <a class="nav-link <?= $current == 'member' ? 'active' : '' ?>" href="../pages/member.php">
      <span class="nav-icon"><i class="bi bi-people"></i></span>
      <span class="nav-text">Member</span>
    </a>

    <?php if (is_admin()): ?>
      <a class="nav-link <?= $current == 'supplier' ? 'active' : '' ?>" href="../pages/supplier.php">
        <span class="nav-icon"><i class="bi bi-truck"></i></span>
        <span class="nav-text">Supplier</span>
      </a>
    <?php endif; ?>

    <a class="nav-link <?= $current == 'stok-masuk' ? 'active' : '' ?>" href="../pages/stok-masuk.php">
      <span class="nav-icon"><i class="bi bi-box-arrow-in-down"></i></span>
      <span class="nav-text">Stok Masuk</span>
    </a>

    <?php if (is_admin()): ?>
      <a class="nav-link <?= $current == 'laporan' ? 'active' : '' ?>" href="../pages/laporan.php">
        <span class="nav-icon"><i class="bi bi-bar-chart-line"></i></span>
        <span class="nav-text">Laporan</span>
      </a>
      <a class="nav-link <?= $current == 'users' ? 'active' : '' ?>" href="../pages/users.php">
        <span class="nav-icon"><i class="bi bi-person-badge"></i></span>
        <span class="nav-text">Users</span>
      </a>
      <a class="nav-link <?= $current == 'pengaturan' ? 'active' : '' ?>" href="../pages/pengaturan.php">
        <span class="nav-icon"><i class="bi bi-gear"></i></span>
        <span class="nav-text">Pengaturan</span>
      </a>
    <?php endif; ?>
  </nav>

  <div class="sidebar-user">
    <span class="avatar-img avatar-md sidebar-user-avatar d-inline-flex align-items-center justify-content-center bg-success text-white fw-bold">
      <?= strtoupper(substr($_SESSION['nama'] ?? 'A', 0, 1)) ?>
    </span>
    <strong><?= htmlspecialchars($_SESSION['nama'] ?? 'Admin') ?></strong>
    <small><?= ucfirst($_SESSION['role'] ?? 'admin') ?></small>
  </div>

  <div class="sidebar-footer">
    <span class="status-dot"></span>
    <span class="sidebar-footer-text">System running smoothly</span>
  </div>
</aside>