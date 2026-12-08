<?php
// auth/login.php
require_once __DIR__ . '/../config/koneksi.php';

// Anti-cache
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

if (isset($_SESSION['user_id'])) {
    header("Location: ../pages/dashboard.php");
    exit;
}


$error = '';

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = md5($_POST['password']);

    $q = mysqli_query($koneksi, "SELECT * FROM users WHERE username='$username' AND password='$password'");

    if (mysqli_num_rows($q) > 0) {
        $u = mysqli_fetch_assoc($q);

        // Set session
        $_SESSION['user_id']  = $u['id'];
        $_SESSION['nama']     = $u['nama_lengkap'];
        $_SESSION['username'] = $u['username'];
        $_SESSION['role']     = $u['role'];

        // Update status jadi aktif + last_login
        mysqli_query($koneksi, "
            UPDATE users SET 
                status = 'aktif', 
                last_login = NOW(), 
                last_activity = NOW() 
            WHERE id = {$u['id']}
        ");

        header("Location: ../pages/dashboard.php");
        exit;
    } else {
        $error = "Username atau password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login | APP KASIR</title>
  <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="../assets/vendors/bootstrap-icons/bootstrap-icons.css">
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="icon" type="image/png" href="../assets/images/logo.png">
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height:100vh; background:#f4f6f9;">
  <div class="card shadow-sm" style="width: 100%; max-width: 400px;">
    <div class="card-body p-4">
      <div class="text-center mb-4">
        <img src="../assets/images/logo.png" alt="Logo Kasir" style="height: 80px; width: auto; object-fit: contain;">
        <h3 class="mt-3">MY <small class="text-su">KASIRKU</small></h3>
        <p class="text-muted small">Silakan login dulu</p>
      </div>

      <?php if ($error): ?>
        <div class="alert alert-danger py-2 small"><?= $error ?></div>
      <?php endif; ?>

      <form method="POST">
  <div class="mb-3">
    <label class="form-label">Username</label>
    <input type="text" name="username" class="form-control" required autofocus>
  </div>
  <div class="mb-3">
    <label class="form-label">Password</label>
    <div class="input-group">
      <input type="password" name="password" id="inputPassword" class="form-control" required>
      <button type="button" class="btn btn-outline-secondary" onclick="togglePassword()" tabindex="-1">
        <i class="bi bi-eye" id="iconEye"></i>
      </button>
    </div>
  </div>
  <button type="submit" name="login" class="btn btn-success w-100">
    <i class="bi bi-box-arrow-in-right"></i> Login
  </button>
</form>
    </div>
  </div>
  <script>
function togglePassword() {
  const input = document.getElementById('inputPassword');
  const icon  = document.getElementById('iconEye');

  if (input.type === 'password') {
    input.type = 'text';
    icon.classList.remove('bi-eye');
    icon.classList.add('bi-eye-slash');
  } else {
    input.type = 'password';
    icon.classList.remove('bi-eye-slash');
    icon.classList.add('bi-eye');
  }
}
</script>
</body>
</html>