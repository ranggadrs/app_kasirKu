<?php
// pages/member.php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/role.php';
require_once __DIR__ . '/../includes/fonnte.php';

cek_akses(['admin', 'kasir']);

$page_title = "Member";
$pesan = '';
$tipe  = '';

// Ambil flash message (kalau ada)
$flash = get_flash();
if ($flash) {
    $pesan = $flash['pesan'];
    $tipe  = $flash['tipe'];
}

// Ambil pengaturan toko + token Fonnte
$setting_toko = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM pengaturan LIMIT 1"));
$fonnte_token = get_fonnte_token($koneksi);

// ============================================
// PROSES SIMPAN
// ============================================
if (isset($_POST['simpan'])) {
    $id            = (int)($_POST['id'] ?? 0);
    $kode          = mysqli_real_escape_string($koneksi, trim($_POST['kode_member']));
    $nama          = mysqli_real_escape_string($koneksi, trim($_POST['nama_member']));
    $jenis_kelamin = $_POST['jenis_kelamin'] ?? 'L';
    $no_hp         = mysqli_real_escape_string($koneksi, trim($_POST['no_hp']));
    $alamat        = mysqli_real_escape_string($koneksi, trim($_POST['alamat']));
    $poin          = (int)($_POST['poin'] ?? 0);

    if ($kode === '' || $nama === '' || $no_hp === '') {
    $pesan = "Kode, nama, dan no HP wajib diisi!";
    $tipe  = "danger";
} else {
    // Cek kode duplikat
    $cek_kode = mysqli_query($koneksi, "SELECT id FROM member WHERE kode_member='$kode' AND id != $id");
    
    // Cek nomor HP duplikat
    $cek_hp = mysqli_query($koneksi, "SELECT id FROM member WHERE no_hp='$no_hp' AND id != $id");
    
    if (mysqli_num_rows($cek_kode) > 0) {
        $pesan = "Kode member sudah dipakai!";
        $tipe  = "danger";
    } elseif (mysqli_num_rows($cek_hp) > 0) {
        $pesan = "Nomor HP sudah dipakai member lain!";
        $tipe  = "danger";
    } else {
            if ($id > 0) {
                $q = "UPDATE member SET
                        kode_member='$kode',
                        nama_member='$nama',
                        jenis_kelamin='$jenis_kelamin',
                        no_hp='$no_hp',
                        alamat='$alamat',
                        poin=$poin
                      WHERE id=$id";
                $aksi = "diubah";
            } else {
                $q = "INSERT INTO member (kode_member, nama_member, jenis_kelamin, no_hp, alamat, poin)
                      VALUES ('$kode', '$nama', '$jenis_kelamin', '$no_hp', '$alamat', $poin)";
                $aksi = "ditambahkan";
            }

            if (mysqli_query($koneksi, $q)) {
    $pesan_sukses = "Member berhasil $aksi!";

    // Kirim WA ke member baru (khusus tambah, bukan edit)
    if ($id == 0 && !empty($fonnte_token) && !empty($no_hp)) {
        $pesan_wa = pesan_member_baru($nama, $kode, $poin, $setting_toko['nama_toko'] ?? 'Toko');
        $hasil = kirim_wa($no_hp, $pesan_wa, $fonnte_token);

        if ($hasil['status']) {
            $pesan_sukses .= " Notifikasi WA terkirim ke $no_hp.";
        } else {
            $pesan_sukses .= " (WA gagal terkirim, tapi data member tersimpan.)";
        }
    }

    flash_redirect($pesan_sukses, "success", "member.php");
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
    if (mysqli_query($koneksi, "DELETE FROM member WHERE id=$id")) {
    flash_redirect("Member berhasil dihapus!", "success", "member.php");
} else {
    $pesan = "Gagal hapus: " . mysqli_error($koneksi);
    $tipe  = "danger";
}
}

// ============================================
// AMBIL DATA UNTUK EDIT
// ============================================
$edit = null;
if (isset($_GET['edit'])) {
    $id_edit = (int)$_GET['edit'];
    $q_edit  = mysqli_query($koneksi, "SELECT * FROM member WHERE id=$id_edit");
    $edit    = mysqli_fetch_assoc($q_edit);
}

// ============================================
// GENERATE KODE MEMBER OTOMATIS (MBR + 8 DIGIT ACAK)
// ============================================
function generate_kode_member($koneksi) {
    $max_coba = 10;
    for ($i = 0; $i < $max_coba; $i++) {
        $angka = str_pad(mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT);
        $kode  = 'MBR' . $angka;
        
        // Cek udah ada belum
        $cek = mysqli_query($koneksi, "SELECT id FROM member WHERE kode_member='$kode'");
        if (mysqli_num_rows($cek) == 0) {
            return $kode;
        }
    }
    // Kalau 10x gagal (sangat jarang), pakai timestamp
    return 'MBR' . substr(time(), -8);
}

$next_kode = generate_kode_member($koneksi);

include __DIR__ . '/../includes/header.php';
?>

<style>
  /* Card member */
  .member-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 12px;
}
@media (min-width: 576px) { .member-grid { grid-template-columns: repeat(2, 1fr); } }
@media (min-width: 992px) { .member-grid { grid-template-columns: repeat(3, 1fr); } }
  .member-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 14px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    transition: 0.15s;
  }
  .member-card:hover {
    border-color: #198754;
    box-shadow: 0 4px 12px rgba(25,135,84,.1);
  }

  .member-card .avatar {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: #198754;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1.1rem;
    flex-shrink: 0;
  }
  .member-card .avatar.p {
    background: #d63384;
  }

  .member-card .nama {
    font-weight: 700;
    font-size: .95rem;
    margin: 0;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .member-card .kode {
    font-size: .7rem;
    color: #6b7280;
    font-family: monospace;
  }
  .member-card .info-row {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: .8rem;
    color: #4b5563;
  }
  .member-card .poin-badge {
    background: #fff3cd;
    color: #856404;
    padding: 3px 8px;
    border-radius: 6px;
    font-size: .75rem;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 4px;
  }
  .member-card .actions {
    display: flex;
    gap: 6px;
    border-top: 1px solid #f1f3f5;
    padding-top: 8px;
    margin-top: 4px;
  }
  .member-card .actions .btn {
    flex: 1;
  }
  .member-card .gender-badge {
    font-size: .65rem;
    padding: 2px 6px;
    border-radius: 4px;
    background: #e0e7ff;
    color: #3730a3;
    font-weight: 600;
  }
  .member-card .gender-badge.p {
    background: #fce7f3;
    color: #9d174d;
  }
  /* ============================================
   KARTU MEMBER
   ============================================ */
.kartu-member {
  width: 100%;
  max-width: 340px;
  aspect-ratio: 1.586;  /* rasio kartu ATM */
  background: linear-gradient(135deg, #198754 0%, #0f5132 100%);
  color: #fff;
  border-radius: 14px;
  padding: 18px;
  position: relative;
  box-shadow: 0 10px 25px rgba(0,0,0,.15);
  overflow: hidden;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  margin: 0 auto;
}
  /* Print: paksa warna */
@media print {
  .kartu-member {
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
    color-adjust: exact !important;
  }
}
.kartu-member::before {
  content: '';
  position: absolute;
  top: -50%;
  right: -30%;
  width: 200px;
  height: 200px;
  background: rgba(255,255,255,.08);
  border-radius: 50%;
}
.kartu-member::after {
  content: '';
  position: absolute;
  bottom: -30%;
  left: -20%;
  width: 150px;
  height: 150px;
  background: rgba(255,255,255,.06);
  border-radius: 50%;
}
.kartu-member .kartu-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  position: relative;
  z-index: 1;
}
.kartu-member .kartu-brand {
  font-weight: 700;
  font-size: 1rem;
  letter-spacing: 1px;
}
.kartu-member .kartu-brand small {
  display: block;
  font-size: .65rem;
  opacity: .8;
  font-weight: 400;
}
.kartu-member .kartu-body {
  position: relative;
  z-index: 1;
}
.kartu-member .kartu-nama {
  font-weight: 700;
  font-size: 1.1rem;
  margin-bottom: 2px;
}
.kartu-member .kartu-kode {
  font-family: monospace;
  font-size: .8rem;
  opacity: .9;
  letter-spacing: 1px;
}
.kartu-member .kartu-poin {
  display: inline-block;
  background: rgba(255,255,255,.2);
  padding: 3px 10px;
  border-radius: 20px;
  font-size: .75rem;
  font-weight: 700;
  margin-top: 4px;
}
.kartu-member .kartu-footer {
  position: relative;
  z-index: 1;
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
}
.kartu-member .barcode-box {
  background: #fff;
  padding: 6px 10px;
  border-radius: 6px;
  max-width: 100%;
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
}
.kartu-member .barcode-box svg {
  display: block;
  height: 35px;
  max-width: 100%;
  width: 100%;
}
.kartu-member .avatar-mini {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: rgba(255,255,255,.25);
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: .95rem;
}
@media (max-width: 400px) {
  .kartu-member { max-width: 300px; padding: 14px; }
  .kartu-member .kartu-nama { font-size: .95rem; }
  .kartu-member .barcode-box svg { height: 28px; }
}
</style>

<div class="page-heading">
  <div class="page-heading-copy">
    <span class="page-icon"><i class="bi bi-people"></i></span>
    <div>
      <p class="eyebrow mb-1">Data Master</p>
      <h1 class="h3 mb-1">Member</h1>
      <p class="text-muted mb-0">Kelola data pelanggan & poin loyalty.</p>
    </div>
  </div>
  <div class="heading-actions">
    <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalMember">
      <i class="bi bi-plus-circle"></i> Tambah Member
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
        <i class="bi bi-people"></i>
        <span>Daftar Member</span>
      </h2>
      <p class="text-muted mb-0" id="totalInfo">Total: -</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <div class="input-group input-group-sm" style="min-width: 220px;">
        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
        <input type="text" id="searchMember" class="form-control"
               placeholder="Cari nama / kode / HP...">
      </div>
    </div>
  </div>

  <div class="member-grid" id="memberGrid">
    <div class="col-12 text-center text-muted py-5">
      <div class="spinner-border spinner-border-sm me-2"></div> Memuat data...
    </div>
  </div>

  <div id="paginationArea" class="mt-3"></div>
</section>

<!-- ============================================ -->
<!-- MODAL TAMBAH / EDIT MEMBER -->
<!-- ============================================ -->
<div class="modal fade" id="modalMember" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="bi bi-people"></i>
            <?= $edit ? 'Edit Member' : 'Tambah Member' ?>
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" value="<?= $edit['id'] ?? 0 ?>">

          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Kode Member <span class="text-danger">*</span></label>
              <input type="text" name="kode_member" class="form-control"
                     value="<?= htmlspecialchars($edit['kode_member'] ?? $next_kode) ?>"
                     required>
              <small class="text-muted">Auto-generate, bisa diubah manual.</small>
            </div>

            <div class="col-md-6">
              <label class="form-label">Nama Member <span class="text-danger">*</span></label>
              <input type="text" name="nama_member" class="form-control"
                     value="<?= htmlspecialchars($edit['nama_member'] ?? '') ?>"
                     placeholder="Nama lengkap" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
              <select name="jenis_kelamin" class="form-select" required>
                <option value="L" <?= (($edit['jenis_kelamin'] ?? 'L') == 'L') ? 'selected' : '' ?>>Laki-laki</option>
                <option value="P" <?= (($edit['jenis_kelamin'] ?? '') == 'P') ? 'selected' : '' ?>>Perempuan</option>
              </select>
            </div>

            <div class="col-md-6">
              <label class="form-label">No. HP (WA) <span class="text-danger">*</span></label>
              <input type="text" name="no_hp" class="form-control"
                     value="<?= htmlspecialchars($edit['no_hp'] ?? '') ?>"
                     placeholder="08xxxxxxxxxx" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Poin</label>
              <div class="input-group">
                <span class="input-group-text"><i class="bi bi-star-fill text-warning"></i></span>
                <input type="number" name="poin" class="form-control"
                       value="<?= $edit['poin'] ?? 0 ?>" min="0">
              </div>
            </div>

            <div class="col-12">
              <label class="form-label">Alamat</label>
              <textarea name="alamat" rows="3" class="form-control"
                        placeholder="Opsional"><?= htmlspecialchars($edit['alamat'] ?? '') ?></textarea>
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

<?php if ($edit): ?>
<script>
  document.addEventListener('DOMContentLoaded', function() {
    var modal = new bootstrap.Modal(document.getElementById('modalMember'));
    modal.show();
  });
</script>
<?php endif; ?>

<!-- ============================================ -->
<!-- MODAL KARTU MEMBER -->
<!-- ============================================ -->
<div class="modal fade" id="modalKartu" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <i class="bi bi-person-vcard"></i> Kartu Member
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body text-center">
        <div class="kartu-member" id="kartuMember">
          <div class="kartu-header">
            <div class="kartu-brand">
              <i class="bi bi-shop"></i>
              <?= htmlspecialchars($setting_toko['nama_toko'] ?? 'APP KASIR') ?>
              <small>MEMBER CARD</small>
            </div>
            <div class="avatar-mini" id="kartuAvatar">A</div>
          </div>

          <div class="kartu-body">
  <div class="kartu-nama" id="kartuNama">-</div>
  <div class="kartu-kode" id="kartuKode">-</div>
  <div class="kartu-hp" id="kartuHP" style="display:none;">-</div>
  <div class="kartu-poin" id="kartuPoin">0 poin</div>
</div>

          <div class="kartu-footer">
            <div class="barcode-box">
              <svg id="barcodeSvg"></svg>
            </div>
            <div style="font-size:.65rem; opacity:.8; text-align:right;">
              <div>Berlaku di</div>
              <div>semua outlet</div>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
        <button type="button" class="btn btn-success" onclick="printKartu()">
          <i class="bi bi-printer"></i> Cetak Kartu
        </button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script>
function showKartu(data) {
  // Set data
  document.getElementById('kartuNama').innerText = data.nama;
document.getElementById('kartuKode').innerText = data.kode;
document.getElementById('kartuHP').innerText = data.hp;
document.getElementById('kartuPoin').innerText = parseInt(data.poin).toLocaleString('id-ID') + ' poin';
document.getElementById('kartuAvatar').innerText = data.nama.charAt(0).toUpperCase();
  
  // Generate barcode
  JsBarcode("#barcodeSvg", data.hp, {
    format: "CODE128",
    width: 2,
    height: 40,
    displayValue: false,
    margin: 0
  });

  // Buka modal
  var modal = new bootstrap.Modal(document.getElementById('modalKartu'));
  modal.show();
}

function printKartu() {
  const kartu = document.getElementById('kartuMember').outerHTML;
  const win = window.open('', '', 'width=500,height=400');
  win.document.write(`
    <html>
    <head>
      <title>Kartu Member</title>
      <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
      <style>
        body { font-family: sans-serif; display:flex; align-items:center; justify-content:center; min-height:100vh; margin:0; background:#f1f3f5; }
        .kartu-member {
          width: 340px; aspect-ratio: 1.586;
          background: linear-gradient(135deg, #198754 0%, #0f5132 100%);
          color: #fff; border-radius: 14px; padding: 18px;
          position: relative; overflow: hidden;
          display: flex; flex-direction: column; justify-content: space-between;
          box-shadow: 0 10px 25px rgba(0,0,0,.15);
        }
        .kartu-member::before { content:''; position:absolute; top:-50%; right:-30%; width:200px; height:200px; background:rgba(255,255,255,.08); border-radius:50%; }
        .kartu-member::after  { content:''; position:absolute; bottom:-30%; left:-20%; width:150px; height:150px; background:rgba(255,255,255,.06); border-radius:50%; }
        .kartu-header { display:flex; justify-content:space-between; align-items:center; position:relative; z-index:1; }
        .kartu-brand { font-weight:700; font-size:1rem; letter-spacing:1px; }
        .kartu-brand small { display:block; font-size:.65rem; opacity:.8; font-weight:400; }
        .kartu-body { position:relative; z-index:1; }
        .kartu-nama { font-weight:700; font-size:1.1rem; margin-bottom:2px; }
        .kartu-kode { font-family: monospace; font-size:.8rem; opacity:.9; letter-spacing:1px; }
        .kartu-poin { display:inline-block; background:rgba(255,255,255,.2); padding:3px 10px; border-radius:20px; font-size:.75rem; font-weight:700; margin-top:4px; }
        .kartu-footer { position:relative; z-index:1; display:flex; justify-content:space-between; align-items:flex-end; }
        .barcode-box { background:#fff; padding:6px 10px; border-radius:6px; max-width: 100%; overflow: hidden; display: flex; align-items: center; justify-content: center;}
        .barcode-box svg { display:block; height:35px; max-width: 100%; width: 100%;}
        .avatar-mini { width:36px; height:36px; border-radius:50%; background:rgba(255,255,255,.25); display:flex; align-items:center; justify-content:center; font-weight:700; font-size:.95rem; }
        @media print {
  body { background:#fff; }
  .kartu-member {
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
    color-adjust: exact !important;
  }
}
.kartu-member {
  -webkit-print-color-adjust: exact !important;
  print-color-adjust: exact !important;
  color-adjust: exact !important;
}
      </style>
    </head>
    <body>
      ${kartu}
      <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"><\/script>
      <script>
        window.onload = function() {
          const kode = '${document.getElementById('kartuHp').innerText}';
          JsBarcode("#barcodeSvg", kode, { format:"CODE128", width:2, height:40, displayValue:false, margin:0 });
          setTimeout(() => { window.print(); }, 500);
        };
      <\/script>
    </body>
    </html>
  `);
  win.document.close();
}
</script>
<script>
// ============================================
// LOAD MEMBER (AJAX)
// ============================================
let currentPage = 1;
let searchTimer = null;

function loadMember(page = 1) {
  currentPage = page;
  const q = document.getElementById('searchMember').value;

  const grid = document.getElementById('memberGrid');
  grid.innerHTML = '<div class="col-12 text-center text-muted py-5"><div class="spinner-border spinner-border-sm me-2"></div> Memuat...</div>';

  fetch('member-ajax.php?page=' + page + '&q=' + encodeURIComponent(q))
    .then(res => res.json())
    .then(data => {
      grid.innerHTML = data.cards;
      document.getElementById('paginationArea').innerHTML = data.pagination;
      document.getElementById('totalInfo').innerText = 'Total: ' + data.total + ' member';
    })
    .catch(err => {
      grid.innerHTML = '<div class="col-12 text-center text-danger py-5">Gagal memuat data: ' + err + '</div>';
    });
}

// Live search (debounce 300ms)
document.getElementById('searchMember').addEventListener('input', function() {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => {
    loadMember(1);
  }, 300);
});

// Load pertama kali
loadMember(1);
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>