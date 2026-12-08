<?php
// includes/header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$page_title = $page_title ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate">
<meta http-equiv="Pragma" content="no-cache">
<meta http-equiv="Expires" content="0">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $page_title ?> | APP KASIR</title>

  <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="../assets/vendors/bootstrap-icons/bootstrap-icons.css">
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="icon" type="image/png" href="../assets/images/logo.png">

<script>
  // Pass data user dari PHP ke JS
  window.adminHMDUser = {
    name: <?= json_encode($_SESSION['nama'] ?? 'User') ?>,
    workspace: <?= json_encode(ucfirst($_SESSION['role'] ?? 'admin')) ?>,
    avatar: "../assets/images/avatar/avatar.jpg"
  };
</script>
</head>
</head>

<body>
  <div class="admin-shell">
    <div class="sidebar-backdrop" data-sidebar-close></div>

    <?php include __DIR__ . '/sidebar.php'; ?>

    <div class="admin-main">
      <nav class="navbar admin-navbar navbar-expand bg-white">
        <div class="container-fluid px-3 px-lg-4">
          <button class="sidebar-toggle" type="button" data-sidebar-toggle aria-controls="adminSidebar" aria-expanded="true" aria-label="Toggle sidebar">
            <span></span>
            <span></span>
            <span></span>
          </button>

          <form class="d-none d-md-flex ms-3 flex-grow-1" role="search" method="GET">
            <input class="form-control search-input" type="search" name="q" placeholder="Cari..." aria-label="Search" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
          </form>

          <div class="navbar-actions ms-auto">
            

            <div class="dropdown">
  <button class="profile-button dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
    <span class="avatar-img avatar-sm d-inline-flex align-items-center justify-content-center bg-success text-white fw-bold">
      <?= strtoupper(substr($_SESSION['nama'] ?? 'A', 0, 1)) ?>
    </span>
    <span class="profile-name d-none d-sm-inline">
      <?= htmlspecialchars($_SESSION['nama'] ?? 'Admin') ?>
      <small class="d-block text-muted" style="font-size:.7rem; line-height:1;">
        <?= ucfirst($_SESSION['role'] ?? 'admin') ?>
      </small>
    </span>
  </button>
  <ul class="dropdown-menu dropdown-menu-end">
    <li class="px-3 py-2 border-bottom">
      <div class="fw-bold"><?= htmlspecialchars($_SESSION['nama'] ?? 'Admin') ?></div>
      <small class="text-muted">@<?= htmlspecialchars($_SESSION['username'] ?? 'user') ?></small>
      <div><span class="badge text-bg-success mt-1"><?= ucfirst($_SESSION['role'] ?? 'admin') ?></span></div>
    </li>
    <li><a class="dropdown-item" href="../pages/ganti-password.php">
      <i class="bi bi-key"></i> Ganti Password
    </a></li>
    <?php if (is_admin()): ?>
      <li><a class="dropdown-item" href="../pages/pengaturan.php">
        <i class="bi bi-gear"></i> Pengaturan
      </a></li>
    <?php endif; ?>
    <li><hr class="dropdown-divider"></li>
    <li><a class="dropdown-item" href="../auth/logout.php">
      <i class="bi bi-box-arrow-right"></i> Sign out
    </a></li>
  </ul>
</div>
          </div>
        </div>
      </nav>

      <main class="dashboard-content">
        <div class="container-fluid px-3 px-lg-4 py-4">