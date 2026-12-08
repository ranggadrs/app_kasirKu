<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/role.php';
cek_akses(['admin', 'kasir']);
$page_title = "Test Kamera";
include __DIR__ . '/includes/header.php';
?>

<div class="container mt-4">
  <h1>Test Kamera</h1>

  <div class="alert alert-info">
    <p><b>Protokol:</b> <span id="infoProtokol">-</span></p>
    <p><b>BarcodeDetector support:</b> <span id="infoBarcode">-</span></p>
    <p><b>getUserMedia support:</b> <span id="infoMedia">-</span></p>
  </div>

  <button class="btn btn-success mb-3" onclick="testKamera()">Test Kamera</button>

  <div id="hasil" class="alert alert-warning d-none"></div>

  <video id="videoTest" autoplay playsinline muted
         style="width:100%; max-width:400px; background:#000; border-radius:10px;"></video>
</div>

<script>
document.getElementById('infoProtokol').innerText = location.protocol + '//' + location.host;
document.getElementById('infoBarcode').innerText = ('BarcodeDetector' in window) ? '✅ Ya' : '❌ Tidak';
document.getElementById('infoMedia').innerText = (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) ? '✅ Ya' : '❌ Tidak';

async function testKamera() {
  const hasil = document.getElementById('hasil');
  hasil.classList.remove('d-none');
  hasil.className = 'alert alert-info';
  hasil.innerText = 'Meminta izin kamera...';

  try {
    const stream = await navigator.mediaDevices.getUserMedia({
      video: { facingMode: 'environment' }
    });

    document.getElementById('videoTest').srcObject = stream;

    hasil.className = 'alert alert-success';
    hasil.innerText = '✅ Kamera berhasil dibuka!';
  } catch (err) {
    hasil.className = 'alert alert-danger';
    hasil.innerText = '❌ Error: ' + err.name + ' - ' + err.message;
  }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>