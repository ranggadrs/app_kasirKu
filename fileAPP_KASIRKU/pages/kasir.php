<?php
// pages/kasir.php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/role.php';

cek_akses('kasir');

$page_title = "Kasir";

// Ambil pengaturan toko
$setting = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM pengaturan LIMIT 1"));
$pajak_persen = $setting['pajak_persen'] ?? 11;
$nama_toko = $setting['nama_toko'] ?? 'Toko';

// Produk aktif
$produk = mysqli_query($koneksi, "
    SELECT p.*, k.nama_kategori
    FROM produk p
    LEFT JOIN kategori k ON p.kategori_id = k.id
    WHERE p.status='aktif'
    ORDER BY p.nama_produk
");

// Kategori
$kategori = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori");

include __DIR__ . '/../includes/header.php';
?>

<style>
  .kasir-wrap {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 1rem;
    height: calc(100vh - 160px);
    min-height: 500px;
  }
  .produk-panel { order: 1; }
  .invoice-box  { order: 2; }

  @media (max-width: 767px) {
    .kasir-wrap {
      display: flex;
      flex-direction: column;
      height: auto;
      min-height: auto;
      gap: 0.75rem;
    }
    .produk-panel {
      order: 1;
      height: 40vh;
      max-height: 40vh;
    }
    .invoice-box {
      order: 2;
      height: 40vh;
      max-height: 40vh;
    }
    .produk-scroll {
      flex: 1;
      overflow-y: auto;
    }
    .invoice-list {
      flex: 1;
      overflow-y: auto;
      max-height: none;
    }
  }

  .invoice-box {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    display: flex;
    flex-direction: column;
    height: 100%;
    overflow: hidden;
  }
  .invoice-header {
    padding: 14px 16px;
    border-bottom: 1px solid #f1f3f5;
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
  .invoice-header h5 { margin: 0; font-weight: 700; }

  .invoice-list {
    flex: 1;
    overflow-y: auto;
    padding: 8px;
    min-height: 100px;
  }
  .invoice-list::-webkit-scrollbar { width: 6px; }
  .invoice-list::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 3px; }

  .invoice-item {
    display: flex;
    gap: 10px;
    padding: 10px;
    border-bottom: 1px solid #f1f3f5;
    align-items: center;
  }
  .invoice-item:last-child { border-bottom: none; }

  .invoice-item .item-info { flex: 1; min-width: 0; }
  .invoice-item .item-nama {
    font-weight: 600;
    font-size: .85rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .invoice-item .item-harga { font-size: .75rem; color: #6b7280; }
  .invoice-item .item-sub {
    font-weight: 700;
    font-size: .85rem;
    color: #198754;
    text-align: right;
    min-width: 70px;
  }
  .invoice-item .qty-control { display: flex; align-items: center; gap: 4px; }
  .invoice-item .qty-btn {
    width: 26px;
    height: 26px;
    border-radius: 6px;
    border: 1px solid #dee2e6;
    background: #fff;
    font-weight: 700;
    font-size: .85rem;
    line-height: 1;
    padding: 0;
    cursor: pointer;
  }
  .invoice-item .qty-btn:hover { background: #f1f3f5; }
  .invoice-item .qty-num {
    width: 28px;
    text-align: center;
    font-weight: 600;
    font-size: .85rem;
  }
  .invoice-empty {
    text-align: center;
    padding: 40px 20px;
    color: #9ca3af;
  }

  .invoice-summary {
    border-top: 1px solid #f1f3f5;
    padding: 12px 16px;
    background: #f8fafc;
    font-size: .85rem;
  }
  .invoice-summary .row-line {
    display: flex;
    justify-content: space-between;
    margin-bottom: 6px;
  }
  .invoice-summary .grand {
    font-size: 1.15rem;
    font-weight: 700;
    color: #198754;
    border-top: 2px dashed #cbd5e1;
    padding-top: 8px;
    margin-top: 8px;
  }

  .invoice-actions {
    padding: 12px 16px;
    border-top: 1px solid #f1f3f5;
    background: #fff;
  }

  .produk-panel {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    display: flex;
    flex-direction: column;
    height: 100%;
    overflow: hidden;
  }

  .produk-toolbar {
    padding: 12px 16px;
    border-bottom: 1px solid #f1f3f5;
    flex-shrink: 0;
  }

  .produk-scroll {
    flex: 1;
    overflow-y: auto;
    padding: 14px;
  }
  .produk-scroll::-webkit-scrollbar { width: 6px; }
  .produk-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 3px; }

  .produk-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
  }
  .qty-input-kasir {
  font-weight: 700;
  text-align: center;
}
.qty-input-kasir::-webkit-inner-spin-button { opacity: 1; }
  @media (min-width: 576px) {
    .produk-grid { grid-template-columns: repeat(2, 1fr); }
  }
  @media (min-width: 768px) {
    .produk-grid { grid-template-columns: repeat(3, 1fr); }
  }
  @media (min-width: 1200px) {
    .produk-grid { grid-template-columns: repeat(3, 1fr); }
  }

  .produk-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    padding: 12px;
    cursor: pointer;
    transition: 0.15s;
    text-align: left;
    display: flex;
    flex-direction: column;
    gap: 4px;
  }
  .produk-card:hover {
    border-color: #198754;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(25,135,84,.12);
  }
  .produk-card.habis {
    opacity: .45;
    cursor: not-allowed;
    background: #f8f9fa;
  }
  .produk-card.habis:hover { transform: none; box-shadow: none; }

  .produk-card .nama {
    font-weight: 600;
    font-size: .85rem;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    min-height: 2.4em;
    line-height: 1.2;
  }
  .produk-card .kategori-badge {
    font-size: .65rem;
    color: #6b7280;
    text-transform: uppercase;
    font-weight: 600;
  }
  .produk-card .harga {
    color: #198754;
    font-weight: 700;
    font-size: .95rem;
  }
  .produk-card .stok {
    font-size: .7rem;
    color: #6b7280;
  }

  .barcode-input {
    font-size: .95rem;
    padding: 9px 14px;
    border: 2px solid #198754;
    border-radius: 8px;
  }

  @media print {
    .admin-sidebar, .admin-navbar, .admin-footer,
    .page-heading, .produk-panel { display: none !important; }
    .admin-main { margin: 0 !important; }
    .dashboard-content { padding: 0 !important; }
    .kasir-wrap { display: block !important; height: auto !important; }
    .invoice-box { border: none; }
  }

  .barcode-input.beep-success {
    background: #d1e7dd;
    border-color: #198754;
    transition: 0.2s;
  }
  @keyframes pulse-green {
    0%   { box-shadow: 0 0 0 0 rgba(25,135,84,.6); }
    70%  { box-shadow: 0 0 0 10px rgba(25,135,84,0); }
    100% { box-shadow: 0 0 0 0 rgba(25,135,84,0); }
  }
  .barcode-input.beep-success {
    animation: pulse-green 0.5s;
  }

  /* Flash hijau di video saat scan berhasil */
  .scanner-flash {
    position: absolute;
    inset: 0;
    background: rgba(25,135,84,.4);
    pointer-events: none;
    animation: flash-green 0.4s;
    z-index: 10;
  }
  .scanner-flash.error {
    background: rgba(220,53,69,.4);
  }
  @keyframes flash-green {
    0%   { opacity: 1; }
    100% { opacity: 0; }
  }
  @keyframes pop-check {
  0%   { transform: scale(0);    opacity: 0; }
  60%  { transform: scale(1.15); opacity: 1; }
  100% { transform: scale(1);    opacity: 1; }
}
.qris-success-icon {
  font-size: 5rem;
  color: #198754;
  display: inline-block;
  animation: pop-check 0.6s cubic-bezier(.4,1.6,.6,1);
}
</style>

<div class="page-heading">
  <div class="page-heading-copy">
    <span class="page-icon"><i class="bi bi-cart-check"></i></span>
    <div>
      <p class="eyebrow mb-1">Transaksi</p>
      <h1 class="h3 mb-1">Kasir — <?= htmlspecialchars($nama_toko) ?></h1>
      <p class="text-muted mb-0">Klik produk untuk menambahkan ke pesanan.</p>
    </div>
  </div>
</div>

<div class="kasir-wrap">

  <!-- PANEL PRODUK -->
  <div class="produk-panel">
    <div class="produk-toolbar">
      <div class="d-flex gap-2 mb-2">
        <!-- FIELD QTY BARU -->
        <div class="input-group" style="max-width: 100px; flex-shrink: 0;">
          <span class="input-group-text bg-primary text-white" title="Jumlah yang akan ditambahkan">
            <i class="bi bi-123"></i>
          </span>
          <input type="number" id="inputQty" class="form-control qty-input-kasir"
                 value="1" min="1" max="9999"
                 title="Masukkan jumlah dulu, lalu scan / klik produk">
        </div>
    
        <!-- Barcode / scan area -->
        <div class="input-group flex-fill">
          <span class="input-group-text bg-success text-white">
            <i class="bi bi-upc-scan"></i>
          </span>
          <input type="text" id="inputCari"
                 class="form-control barcode-input"
                 placeholder="Scan / ketik barcode → Enter"
                 autofocus>
          <button class="btn btn-success" onclick="cariBarcode()">
            <i class="bi bi-search"></i>
          </button>
          <button class="btn btn-outline-success" onclick="bukaScanner()" title="Scan pakai kamera">
            <i class="bi bi-camera"></i>
          </button>
        </div>
      </div>
    
      <div class="d-flex gap-2 flex-wrap">
        <select id="filterKategori" class="form-select form-select-sm"
                style="max-width: 170px;" onchange="filterKategori()">
          <option value="">Semua Kategori</option>
          <?php mysqli_data_seek($kategori, 0); while ($k = mysqli_fetch_assoc($kategori)): ?>
            <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama_kategori']) ?></option>
          <?php endwhile; ?>
        </select>
        <input type="text" id="filterNama"
               class="form-control form-control-sm"
               placeholder="Cari nama produk..."
               style="max-width: 200px;"
               onkeyup="filterNama()">
      </div>
    </div>
    <div class="produk-scroll">
      <div class="produk-grid" id="produkGrid">
        <?php mysqli_data_seek($produk, 0); while ($p = mysqli_fetch_assoc($produk)): ?>
          <?php $habis = $p['stok'] <= 0; ?>
          <div class="produk-card <?= $habis ? 'habis' : '' ?>"
               data-id="<?= $p['id'] ?>"
               data-nama="<?= htmlspecialchars($p['nama_produk']) ?>"
               data-harga="<?= $p['harga_jual'] ?>"
               data-barcode="<?= htmlspecialchars($p['barcode']) ?>"
               data-stok="<?= $p['stok'] ?>"
               data-kategori="<?= $p['kategori_id'] ?>"
               onclick="<?= $habis ? '' : 'tambahKeKeranjang(this)' ?>">
            <div class="kategori-badge"><?= htmlspecialchars($p['nama_kategori'] ?? '-') ?></div>
            <div class="nama"><?= htmlspecialchars($p['nama_produk']) ?></div>
            <div class="harga">Rp <?= number_format($p['harga_jual'], 0, ',', '.') ?></div>
            <div class="stok">
              <?php if ($habis): ?>
                <span class="text-danger">Stok habis</span>
              <?php else: ?>
                Stok: <?= $p['stok'] ?> <?= htmlspecialchars($p['satuan']) ?>
              <?php endif; ?>
            </div>
          </div>
        <?php endwhile; ?>
      </div>
    </div>
  </div>

  <!-- PANEL PESANAN -->
  <div class="invoice-box">
    <div class="invoice-header">
      <h5><i class="bi bi-receipt"></i> Pesanan</h5>
      <button class="btn btn-sm btn-outline-danger" onclick="kosongkanKeranjang()" title="Kosongkan">
        <i class="bi bi-trash"></i>
      </button>
    </div>

    <div class="invoice-list" id="invoiceList">
      <div class="invoice-empty">
        <i class="bi bi-cart-x fs-1 d-block mb-2"></i>
        <div>Belum ada pesanan</div>
        <small>Klik produk di kanan</small>
      </div>
    </div>

    <div class="invoice-summary">
      <div class="row-line">
        <span>Subtotal</span>
        <span id="subtotalText">Rp 0</span>
      </div>
      <div class="row-line align-items-center">
        <span>Diskon</span>
        <input type="number" id="inputDiskon"
               class="form-control form-control-sm"
               style="width: 90px; text-align: right;"
               value="0" min="0"
               onchange="hitungTotal()" onkeyup="hitungTotal()">
      </div>
      <div class="row-line">
        <span>Pajak (<?= $pajak_persen ?>%)</span>
        <span id="pajakText">Rp 0</span>
      </div>
      <div class="row-line grand">
        <span>TOTAL</span>
        <span id="totalText">Rp 0</span>
      </div>
    </div>

    <div class="invoice-actions">
      <div class="mb-2 position-relative">
      <label class="form-label small mb-1">Member (opsional)</label>
    
      <!-- Input dengan dropdown -->
      <div class="input-group input-group-sm">
        <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
        <input type="text" id="inputCariMember" class="form-control"
               placeholder="Ketik nama atau no HP..."
               autocomplete="off"
               oninput="cariMemberSuggest()"
               onfocus="cariMemberSuggest()">
        <button class="btn btn-outline-secondary" type="button" onclick="clearMemberInput()" title="Clear">
          <i class="bi bi-x"></i>
        </button>
      </div>
    
      <!-- Dropdown saran -->
      <div id="memberDropdown"
           class="d-none position-absolute w-100 bg-white border rounded shadow-sm"
           style="z-index: 1050; max-height: 250px; overflow-y: auto; top: 100%; left: 0; margin-top: 4px;">
        <!-- Isi di-inject via JS -->
      </div>
    
      <!-- Info member yang dipilih -->
      <div id="infoMember" class="d-none mt-2">
        <div class="alert alert-success py-2 mb-0 small d-flex justify-content-between align-items-center">
          <div>
            <i class="bi bi-check-circle"></i>
            <strong id="memberNama"></strong>
            <small class="d-block text-muted" id="memberDetail"></small>
          </div>
          <button class="btn btn-sm btn-outline-danger" onclick="hapusMember()" type="button">
            <i class="bi bi-x"></i>
          </button>
        </div>
      </div>
    </div>
    
    <input type="hidden" id="selectMember" value="">

      <div class="row g-2 mb-2">
        <div class="col-6">
          <select id="metodeBayar" class="form-select form-select-sm">
            <option value="cash">Cash</option>
            <option value="qris">QRIS</option>
          </select>
        </div>
        <div class="col-6">
          <div class="input-group input-group-sm">
            <span class="input-group-text">Rp</span>
            <input type="number" id="inputBayar" class="form-control"
                   placeholder="Kosong = pas" min="0"
                   onkeyup="hitungKembalian()" onchange="hitungKembalian()">
          </div>
        </div>
      </div>

      <div class="d-flex justify-content-between small mb-2">
        <span>Kembalian:</span>
        <strong id="kembalianText">Rp 0</strong>
      </div>

      <button class="btn btn-success w-100" onclick="simpanTransaksi()">
        <i class="bi bi-check-circle"></i> Bayar Sekarang
      </button>
    </div>
  </div>
</div>

<!-- Hidden form -->
<form method="POST" action="kasir-simpan.php" id="formSubmit" style="display:none;">
  <input type="hidden" name="cart" id="inputCart">
  <input type="hidden" name="member_id" id="inputMember">
  <input type="hidden" name="diskon" id="inputDiskonHidden">
  <input type="hidden" name="pajak_persen" value="<?= $pajak_persen ?>">
  <input type="hidden" name="bayar" id="inputBayarHidden">
  <input type="hidden" name="metode_bayar" id="inputMetodeHidden">
</form>

<script>
// ============================================
// BEEP SOUND
// ============================================
const beepAudio = new Audio('../assets/sounds/beep.wav');
beepAudio.volume  = 0.5;
beepAudio.preload = 'auto';

function playBeep() {
  try {
    beepAudio.currentTime = 0;
    beepAudio.play().catch(function (err) {
      console.log('Beep gagal:', err);
    });
  } catch (e) {
    console.log('Beep error:', e);
  }
}

function playBeepError() {
  playBeep();
}

// ============================================
// STATE
// ============================================
let cart = [];
const PAJAK = <?= $pajak_persen ?>;
let memberAktif = null;

// ============================================
// CARI MEMBER
// ============================================
// ============================================
// CARI MEMBER — AUTOCOMPLETE
// ============================================
let memberSuggestTimer = null;

function cariMemberSuggest() {
  const q = document.getElementById('inputCariMember').value.trim();

  // Kalau udah ada member dipilih, jangan cari
  if (memberAktif) return;

  clearTimeout(memberSuggestTimer);
  memberSuggestTimer = setTimeout(() => {
    fetch('kasir-cari-member.php?q=' + encodeURIComponent(q))
      .then(res => res.json())
      .then(data => {
        const dropdown = document.getElementById('memberDropdown');

        if (data.status && data.members.length > 0) {
          let html = '';
          data.members.forEach(m => {
            html += `
              <div class="p-2 border-bottom member-option" style="cursor:pointer;"
                   onclick='pilihMember(${JSON.stringify(m)})'
                   onmouseover="this.style.background='#f1f3f5'"
                   onmouseout="this.style.background='white'">
                <div class="d-flex justify-content-between align-items-center">
                  <div>
                    <div class="fw-semibold small">${m.nama_member}</div>
                    <small class="text-muted">${m.kode_member} • ${m.no_hp}</small>
                  </div>
                  <span class="badge text-bg-warning">
                    <i class="bi bi-star-fill"></i> ${m.poin}
                  </span>
                </div>
              </div>`;
          });
          dropdown.innerHTML = html;
          dropdown.classList.remove('d-none');
        } else {
          dropdown.innerHTML = '<div class="p-2 text-muted small text-center">Member tidak ditemukan</div>';
          dropdown.classList.remove('d-none');
        }
      })
      .catch(err => console.log('Fetch error:', err));
  }, 300);
}

function pilihMember(member) {
  memberAktif = member;
  document.getElementById('selectMember').value = member.id;
  document.getElementById('memberNama').innerText = member.nama_member;
  document.getElementById('memberDetail').innerText =
    member.kode_member + ' • ' + member.poin + ' poin';
  document.getElementById('infoMember').classList.remove('d-none');
  document.getElementById('inputCariMember').value = member.nama_member;
  document.getElementById('memberDropdown').classList.add('d-none');
}

function clearMemberInput() {
  document.getElementById('inputCariMember').value = '';
  document.getElementById('memberDropdown').classList.add('d-none');
  if (!memberAktif) return;
  hapusMember();
}

// Tutup dropdown kalau klik di luar
document.addEventListener('click', function(e) {
  const dropdown = document.getElementById('memberDropdown');
  const input = document.getElementById('inputCariMember');
  if (dropdown && input) {
    if (!dropdown.contains(e.target) && !input.contains(e.target)) {
      dropdown.classList.add('d-none');
    }
  }
});

function hapusMember() {
  memberAktif = null;
  document.getElementById('selectMember').value = '';
  document.getElementById('inputCariMember').value = '';
  document.getElementById('infoMember').classList.add('d-none');
  document.getElementById('memberDropdown').classList.add('d-none');
}

// ============================================
// AUTO PASTE DARI CLIPBOARD
// ============================================
window.addEventListener('focus', async () => {
  if (navigator.clipboard && document.getElementById('inputCari')) {
    try {
      const text = await navigator.clipboard.readText();
      const input = document.getElementById('inputCari');

      if (text && /^[A-Za-z0-9\-]+$/.test(text.trim()) && !input.value) {
        playBeep();
        input.value = text.trim();
        setTimeout(() => cariBarcode(), 100);
      }
    } catch (e) {}
  }
});
  
// ============================================
// QTY HELPER
// ============================================
function getQtyBeli() {
  // Kalau modal scanner terbuka, pakai qty dari modal
  const modal = document.getElementById('modalScannerKasir');
  const isScannerOpen = modal && modal.classList.contains('show');
  const el = isScannerOpen
    ? document.getElementById('inputQtyScan')
    : document.getElementById('inputQty');

  const val = parseInt(el?.value);
  return (isNaN(val) || val < 1) ? 1 : val;
}

function resetQtyBeli() {
  const main = document.getElementById('inputQty');
  const scan = document.getElementById('inputQtyScan');
  if (main) main.value = 1;
  if (scan) scan.value = 1;
}

// Enter di input qty → fokus ke barcode
document.getElementById('inputQty')?.addEventListener('keypress', function (e) {
  if (e.key === 'Enter') {
    e.preventDefault();
    document.getElementById('inputCari').focus();
  }
});
// ============================================
// TAMBAH KE KERANJANG
// ============================================
function tambahKeKeranjang(el, dariScanner = false) {
  const id      = parseInt(el.dataset.id);
  const nama    = el.dataset.nama;
  const harga   = parseInt(el.dataset.harga);
  const stok    = parseInt(el.dataset.stok);
  const barcode = el.dataset.barcode;

  const qtyBeli     = getQtyBeli();
  const existing    = cart.find(i => i.id === id);
  const currentQty  = existing ? existing.qty : 0;
  const totalQty    = currentQty + qtyBeli;

  if (totalQty > stok) {
    playBeepError();
    if (!dariScanner) {
      alert(
        'Stok tidak cukup!\n' +
        'Diminta tambah: ' + qtyBeli + '\n' +
        'Sudah di keranjang: ' + currentQty + '\n' +
        'Sisa stok: ' + (stok - currentQty)
      );
    }
    return false;
  }

  if (existing) {
    existing.qty += qtyBeli;
  } else {
    cart.push({ id, nama, harga, qty: qtyBeli, stok, barcode });
  }

  if (!dariScanner) {
    playBeep();
  }

  resetQtyBeli();  // <-- reset field ke 1 setelah sukses
  renderKeranjang();
  return true;
}
// ============================================
// CARI BARCODE MANUAL (ketik + Enter)
// ============================================
function cariBarcode() {
  const input = document.getElementById('inputCari');
  const kode  = input.value.trim();
  if (!kode) return;

  const card = document.querySelector(`.produk-card[data-barcode="${kode}"]`);
  if (card) {
    if (card.classList.contains('habis')) {
      playBeepError();
      flashReader('error');
      updateScannerStatus('❌ Stok habis: ' + card.dataset.nama, 'danger');
    } else {
      const qtyBeli = getQtyBeli();
      const ok = tambahKeKeranjang(card, true);
  
      if (ok) {
        playBeep();
        flashReader();
        updateScannerStatus('✅ ' + card.dataset.nama + ' +' + qtyBeli, 'success');
      } else {
        flashReader('error');
        updateScannerStatus('❌ Stok tidak cukup: ' + card.dataset.nama, 'danger');
      }
    }
  } else {
    playBeepError();
    flashReader('error');
    updateScannerStatus('❌ Barcode tidak dikenal: ' + kode, 'danger');
  }
}

document.getElementById('inputCari')?.addEventListener('keypress', function(e) {
  if (e.key === 'Enter') { e.preventDefault(); cariBarcode(); }
});

// ============================================
// RENDER KERANJANG
// ============================================
function renderKeranjang() {
  // Update counter di modal scanner
  const counter = document.getElementById('counterText');
  if (counter) {
    const totalItem = cart.reduce((sum, item) => sum + item.qty, 0);
    counter.innerText = totalItem;
  }

  const list = document.getElementById('invoiceList');

  if (cart.length === 0) {
    list.innerHTML = `
      <div class="invoice-empty">
        <i class="bi bi-cart-x fs-1 d-block mb-2"></i>
        <div>Belum ada pesanan</div>
        <small>Klik produk di kanan</small>
      </div>`;
    hitungTotal();
    return;
  }

  let html = '';
  cart.forEach((item, idx) => {
    const sub = item.harga * item.qty;
    html += `
      <div class="invoice-item">
        <div class="item-info">
          <div class="item-nama">${item.nama}</div>
          <div class="item-harga">Rp ${item.harga.toLocaleString('id-ID')}</div>
        </div>
        <div class="qty-control">
          <button class="qty-btn" onclick="ubahQty(${idx}, -1)">−</button>
          <span class="qty-num">${item.qty}</span>
          <button class="qty-btn" onclick="ubahQty(${idx}, 1)">+</button>
        </div>
        <div class="item-sub">Rp ${sub.toLocaleString('id-ID')}</div>
      </div>`;
  });
  list.innerHTML = html;
  hitungTotal();
}

function ubahQty(idx, delta) {
  const item = cart[idx];
  const baru = item.qty + delta;
  if (baru < 1) { hapusItem(idx); return; }
  if (baru > item.stok) {
    alert('Stok tidak cukup! Sisa: ' + item.stok);
    return;
  }
  item.qty = baru;
  renderKeranjang();
}

function hapusItem(idx) {
  cart.splice(idx, 1);
  renderKeranjang();
}

function kosongkanKeranjang() {
  if (cart.length === 0) return;
  if (confirm('Kosongkan pesanan?')) {
    cart = [];
    renderKeranjang();
  }
}

// ============================================
// HITUNG
// ============================================
function getTotal() {
  let subtotal = 0;
  cart.forEach(i => subtotal += i.harga * i.qty);
  const diskon = parseInt(document.getElementById('inputDiskon').value) || 0;
  const pajak  = Math.round((subtotal - diskon) * PAJAK / 100);
  const total  = subtotal - diskon + pajak;
  return { subtotal, diskon, pajak, total };
}

function hitungTotal() {
  const { subtotal, pajak, total } = getTotal();
  document.getElementById('subtotalText').innerText = 'Rp ' + subtotal.toLocaleString('id-ID');
  document.getElementById('pajakText').innerText    = 'Rp ' + pajak.toLocaleString('id-ID');
  document.getElementById('totalText').innerText    = 'Rp ' + total.toLocaleString('id-ID');
  hitungKembalian();
}

function hitungKembalian() {
  const { total } = getTotal();
  const bayarRaw = document.getElementById('inputBayar').value.trim();
  const bayar = bayarRaw === '' ? total : (parseInt(bayarRaw) || 0);
  const kembali = bayar - total;
  const el = document.getElementById('kembalianText');
  el.innerText = 'Rp ' + (kembali >= 0 ? kembali : 0).toLocaleString('id-ID');
  el.className = kembali >= 0 ? 'text-success' : 'text-danger';
}

// ============================================
// FILTER
// ============================================
function filterKategori() {
  const kat = document.getElementById('filterKategori').value;
  document.querySelectorAll('.produk-card').forEach(el => {
    if (!kat) { el.style.display = ''; return; }
    el.style.display = el.dataset.kategori === kat ? '' : 'none';
  });
}

function filterNama() {
  const key = document.getElementById('filterNama').value.toLowerCase();
  document.querySelectorAll('.produk-card').forEach(el => {
    el.style.display = el.dataset.nama.toLowerCase().includes(key) ? '' : 'none';
  });
}

// ============================================
// SIMPAN TRANSAKSI
// ============================================
function simpanTransaksi() {
  if (cart.length === 0) { alert('Keranjang masih kosong!'); return; }

  const { total } = getTotal();
  const metode = document.getElementById('metodeBayar').value;

  if (metode === 'qris') {
    bukaQrisDinamis(total);
    return;
  }
  if (metode === 'transfer') {
    document.getElementById('transferTotal').innerText = total.toLocaleString('id-ID');
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalTransfer')).show();
    return;
  }
  prosesBayar(total);
}

function konfirmasiBayar() {
  document.querySelectorAll('.modal.show').forEach(m => {
    bootstrap.Modal.getInstance(m)?.hide();
  });
  const { total } = getTotal();
  prosesBayar(total);
}

function prosesBayar(total) {
  const bayarRaw = document.getElementById('inputBayar').value.trim();
  const bayar = bayarRaw === '' ? total : (parseInt(bayarRaw) || 0);

  if (bayar < total) {
    alert('Uang bayar kurang!\nTotal: Rp ' + total.toLocaleString('id-ID') + '\nBayar: Rp ' + bayar.toLocaleString('id-ID'));
    return;
  }

  document.getElementById('inputCart').value = JSON.stringify(cart);
  document.getElementById('inputMember').value = document.getElementById('selectMember').value;
  document.getElementById('inputDiskonHidden').value = document.getElementById('inputDiskon').value;
  document.getElementById('inputBayarHidden').value = bayar;
  document.getElementById('inputMetodeHidden').value = document.getElementById('metodeBayar').value;

  document.getElementById('formSubmit').submit();
}

// ============================================
// SCANNER KAMERA — SCAN TERUS-MENERUS
// ============================================
let scanStream = null;
let scanInterval = null;
let barcodeDetectorObj = null;
let lastScanned = '';
let lastScannedTime = 0;
const SCAN_COOLDOWN = 1500; // ms, jeda antar scan

async function bukaScanner() {
  if (location.protocol !== 'https:' && location.hostname !== 'localhost') {
    alert('⚠️ Kamera butuh HTTPS!\n\nAlamat kamu: ' + location.protocol + '//' + location.host);
    return;
  }

  if (!('BarcodeDetector' in window)) {
    alert('⚠️ Browser kamu belum support BarcodeDetector.\n\nCoba pakai Chrome terbaru (Android).');
    return;
  }

  const modalEl = document.getElementById('modalScannerKasir');
  const modal   = bootstrap.Modal.getOrCreateInstance(modalEl);
  modal.show();

  setTimeout(() => initScannerKamera(), 300);
}

async function initScannerKamera() {
  const statusEl = document.getElementById('scannerStatusKasir');
  const reader   = document.getElementById('readerKasir');

  if (scanStream) return;

  statusEl.innerHTML = '<i class="bi bi-camera"></i> Mengaktifkan kamera...';

  try {
    scanStream = await navigator.mediaDevices.getUserMedia({
      video: { facingMode: 'environment' }
    });

    reader.innerHTML = '';
    reader.style.position = 'relative';

    const video = document.createElement('video');
    video.srcObject = scanStream;
    video.setAttribute('playsinline', 'true');
    video.setAttribute('autoplay', 'true');
    video.setAttribute('muted', 'true');
    video.style.width = '100%';
    video.style.height = '300px';
    video.style.objectFit = 'cover';
    video.style.display = 'block';
    reader.appendChild(video);

    video.onloadedmetadata = async function () {
      await video.play();
      statusEl.innerHTML = '<span class="text-primary"><i class="bi bi-camera"></i> Arahkan kamera ke barcode</span>';

      if (!barcodeDetectorObj) {
        barcodeDetectorObj = new BarcodeDetector({
          formats: ['ean_13', 'ean_8', 'code_128', 'code_39', 'upc_a', 'upc_e', 'itf', 'qr_code']
        });
      }

      // LOOP SCAN TERUS-MENERUS (modal gak nutup)
      scanInterval = setInterval(async () => {
        try {
          const barcodes = await barcodeDetectorObj.detect(video);
          if (barcodes.length > 0) {
            const kode = barcodes[0].rawValue;
            const now  = Date.now();

            // Cooldown: hindari scan dobel
            if (kode === lastScanned && (now - lastScannedTime) < SCAN_COOLDOWN) {
              return;
            }

            lastScanned = kode;
            lastScannedTime = now;

            console.log('Barcode terdeteksi:', kode);

            // Cari produk
            const card = document.querySelector(`.produk-card[data-barcode="${kode}"]`);

            if (card) {
              if (card.classList.contains('habis')) {
                playBeepError();
                flashReader('error');
                updateScannerStatus('❌ Stok habis: ' + card.dataset.nama, 'danger');
              } else {
                const existing = cart.find(i => i.id === parseInt(card.dataset.id));
                const stok     = parseInt(card.dataset.stok);

                if (existing && existing.qty >= stok) {
                  playBeepError();
                  flashReader('error');
                  updateScannerStatus('❌ Stok habis: ' + card.dataset.nama, 'danger');
                } else {
                  playBeep();
                  flashReader();
                  tambahKeKeranjang(card, true);
                  updateScannerStatus('✅ ' + card.dataset.nama + ' +1', 'success');
                }
              }
            } else {
              playBeepError();
              flashReader('error');
              updateScannerStatus('❌ Barcode tidak dikenal: ' + kode, 'danger');
            }
          }
        } catch (e) {}
      }, 300);
    };

  } catch (err) {
    console.error('Kamera error:', err);
    let pesan = '❌ Gagal akses kamera.<br><br>';
    if (err.name === 'NotAllowedError') {
      pesan += 'Izin kamera DITOLAK. Klik ikon 🔒 di address bar → Setelan Situs → Kamera → Izinkan.';
    } else if (err.name === 'NotFoundError') {
      pesan += 'Kamera tidak ditemukan.';
    } else if (err.name === 'NotReadableError') {
      pesan += 'Kamera sedang dipakai aplikasi lain. Tutup app lain dulu.';
    } else {
      pesan += 'Error: ' + err.message;
    }
    statusEl.innerHTML = '<span class="text-danger">' + pesan + '</span>';
  }
}

// Helper: update status scanner
function updateScannerStatus(pesan, tipe) {
  const statusEl = document.getElementById('scannerStatusKasir');
  if (!statusEl) return;

  statusEl.innerHTML = '<span class="text-' + tipe + ' fw-bold">' + pesan + '</span>';

  setTimeout(() => {
    if (statusEl) {
      statusEl.innerHTML = '<span class="text-primary"><i class="bi bi-camera"></i> Arahkan kamera ke barcode</span>';
    }
  }, 2000);
}

// Helper: flash hijau/merah di video
function flashReader(tipe = 'success') {
  const reader = document.getElementById('readerKasir');
  if (!reader) return;

  const flash = document.createElement('div');
  flash.className = 'scanner-flash' + (tipe === 'error' ? ' error' : '');
  reader.appendChild(flash);

  setTimeout(() => flash.remove(), 400);
}

// Kalau modal ditutup, matikan kamera
document.getElementById('modalScannerKasir')?.addEventListener('hidden.bs.modal', function () {
  if (scanInterval) {
    clearInterval(scanInterval);
    scanInterval = null;
  }
  if (scanStream) {
    scanStream.getTracks().forEach(track => track.stop());
    scanStream = null;
  }
  const reader = document.getElementById('readerKasir');
  if (reader) {
    reader.innerHTML = '<div class="text-center"><i class="bi bi-camera fs-1"></i><div class="mt-2 small">Kamera belum aktif</div></div>';
  }
});

// ============================================
// INIT
// ============================================
renderKeranjang();

  document.getElementById('modalScannerKasir')?.addEventListener('hidden.bs.modal', function () {
  if (scanInterval) {
    clearInterval(scanInterval);
    scanInterval = null;
  }
  if (scanStream) {
    scanStream.getTracks().forEach(track => track.stop());
    scanStream = null;
  }
  const reader = document.getElementById('readerKasir');
  if (reader) {
    reader.innerHTML = '<div class="text-center"><i class="bi bi-camera fs-1"></i><div class="mt-2 small">Kamera belum aktif</div></div>';
  }
  // Reset qty scanner ke default
  const scanQty = document.getElementById('inputQtyScan');
  if (scanQty) scanQty.value = 1;
});

  // ===== QRIS MIDTRANS =====
  let qrisOrderId   = null;
  let qrisPollTimer = null;
  
  
async function bukaQrisDinamis(total) {
    document.getElementById('qrisTotal').innerText =
        total.toLocaleString('id-ID');

    document.getElementById('qrisLoading').classList.remove('d-none');
    document.getElementById('qrisResult').classList.add('d-none');
    document.getElementById('qrisError').classList.add('d-none');
    document.getElementById('qrisSuccess').classList.add('d-none');

    document.querySelectorAll('#modalQris .modal-footer button')
        .forEach(b => b.disabled = false);

    bootstrap.Modal.getOrCreateInstance(
        document.getElementById('modalQris')
    ).show();

    try {
        const formData = new URLSearchParams();
        formData.append('total', total);

        const res = await fetch('../api/buat-qris.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: formData.toString()
        });

        // Baca respons mentah terlebih dahulu
        const raw = await res.text();

        console.log('HTTP STATUS:', res.status);
        console.log('RESPONS BUAT QRIS:', raw);

        if (!res.ok) {
            throw new Error('HTTP Error ' + res.status + ': ' + raw);
        }

        let data;

        try {
            data = JSON.parse(raw);
        } catch (e) {
            throw new Error(
                'Respons PHP bukan JSON valid: ' + raw.substring(0, 500)
            );
        }

        if (data.status === 'success' && data.qr_url) {
            qrisOrderId = data.order_id;

            document.getElementById('qrisImage').src = data.qr_url;
            document.getElementById('qrisLoading').classList.add('d-none');
            document.getElementById('qrisResult').classList.remove('d-none');

            mulaiPollingStatus(data.order_id);

        } else {
            throw new Error(
                data.message || 'Gagal membuat QRIS'
            );
        }

    } catch (err) {
        console.error('QRIS ERROR:', err);

        document.getElementById('qrisLoading').classList.add('d-none');

        const errBox = document.getElementById('qrisError');
        errBox.classList.remove('d-none');
        errBox.innerText = '❌ ' + err.message;
    }
}

  
  function mulaiPollingStatus(order_id) {
    stopPolling();
    qrisPollTimer = setInterval(async () => {
      try {
        
        const r = await fetch(
            '../api/cek-status.php?order_id=' + encodeURIComponent(order_id)
        );
        
        const raw = await r.text();
        
        console.log('RESPONS CEK STATUS:', raw);
        
        if (!r.ok) {
            throw new Error('HTTP Error ' + r.status);
        }
        
        const d = JSON.parse(raw);

        if (d.transaction_status === 'settlement' || d.transaction_status === 'capture') {
          stopPolling();
          tampilkanSuksesQris();
          setTimeout(() => {
            bootstrap.Modal.getInstance(document.getElementById('modalQris'))?.hide();
            finalisasiBayar(order_id);
          }, 2000);
        } else if (['expire', 'cancel', 'deny'].includes(d.transaction_status)) {
          stopPolling();
          alert('❌ QRIS ' + d.transaction_status);
        }
      } catch (e) {}
    }, 2000);
  }
  
  function stopPolling() {
    if (qrisPollTimer) { clearInterval(qrisPollTimer); qrisPollTimer = null; }
  }

  function tampilkanSuksesQris() {
    document.getElementById('qrisResult').classList.add('d-none');
    document.getElementById('qrisLoading').classList.add('d-none');
    document.getElementById('qrisError').classList.add('d-none');
    document.getElementById('qrisSuccess').classList.remove('d-none');
  
    // Nonaktifkan tombol footer agar user tidak klik dobel
    document.querySelectorAll('#modalQris .modal-footer button')
      .forEach(b => b.disabled = true);
  }
  
  async function cekStatusQrisManual() {
    if (!qrisOrderId) return;
    
      const r = await fetch(
        '../api/cek-status.php?order_id=' + encodeURIComponent(order_id)
      );
      
      const raw = await r.text();
      
      console.log('RESPONS CEK STATUS:', raw);
      
      if (!r.ok) {
        throw new Error('HTTP Error ' + r.status);
      }
      
      const d = JSON.parse(raw);
    if (d.transaction_status === 'settlement' || d.transaction_status === 'capture') {
      stopPolling();
      tampilkanSuksesQris();
      setTimeout(() => {
        bootstrap.Modal.getInstance(document.getElementById('modalQris'))?.hide();
        finalisasiBayar(qrisOrderId);
      }, 2000);
    } else {
      alert('Status: ' + d.transaction_status);
    }
  }
  
  function finalisasiBayar(order_id) {
    const { total } = getTotal();
    document.getElementById('inputCart').value         = JSON.stringify(cart);
    document.getElementById('inputMember').value       = document.getElementById('selectMember').value;
    document.getElementById('inputDiskonHidden').value = document.getElementById('inputDiskon').value;
    document.getElementById('inputBayarHidden').value  = total;
    document.getElementById('inputMetodeHidden').value = 'qris';
  
    const f = document.getElementById('formSubmit');
    const inp = document.createElement('input');
    inp.type = 'hidden'; inp.name = 'midtrans_order_id'; inp.value = order_id;
    f.appendChild(inp);
    f.submit();
  }
  
  document.getElementById('modalQris')?.addEventListener('hidden.bs.modal', stopPolling);
    function salinUrlQris() {
    const url = document.getElementById('qrisImage').src;

    navigator.clipboard.writeText(url)
        .then(() => alert('URL QRIS berhasil disalin!'))
        .catch(() => alert('Gagal menyalin URL QRIS'));
    }
</script>

<!-- ============================================ -->
<!-- MODAL QRIS -->
<!-- ============================================ -->
<div class="modal fade" id="modalQris" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-qr-code"></i> Pembayaran QRIS</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body text-center">
        <div class="fw-bold fs-4 text-success mb-2">
          Rp <span id="qrisTotal">0</span>
        </div>
        <div id="qrisLoading" class="py-4">
          <div class="spinner-border text-success"></div>
          <div class="small text-muted mt-2">Membuat QRIS...</div>
        </div>
        <div id="qrisResult" class="d-none">
          <img id="qrisImage" src="" alt="QRIS"
               style="max-width: 280px; width: 100%; border: 1px solid #ddd; border-radius: 12px; padding: 12px;">
          <div class="small text-muted mt-2">
            <i class="bi bi-clock"></i> Menunggu pembayaran...
          </div>
            <button type="button"
        class="btn btn-outline-success btn-sm mt-2"
        onclick="salinUrlQris()">
    <i class="bi bi-clipboard"></i>
    Salin URL QRIS
            </button>
        </div>
        <div id="qrisError" class="alert alert-danger d-none mt-3"></div>
        <!-- STATE SUKSES -->
        <div id="qrisSuccess" class="d-none py-4">
          <div class="qris-success-icon">
            <i class="bi bi-check-circle-fill"></i>
          </div>
          <h4 class="text-success mt-3 mb-2 fw-bold">Pembayaran Berhasil!</h4>
          <p class="text-muted small mb-2">Mencetak struk...</p>
          <div class="spinner-border spinner-border-sm text-success"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-success" onclick="cekStatusQrisManual()">
          <i class="bi bi-arrow-clockwise"></i> Cek Status
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ============================================ -->
<!-- MODAL SCANNER KAMERA (KASIR) -->
<!-- ============================================ -->
<div class="modal fade" id="modalScannerKasir" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-camera"></i> Scan Barcode</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-0">
        <div id="readerKasir" style="width:100%; min-height:300px; background:#000; display:flex; align-items:center; justify-content:center; color:#fff; position:relative;">
          <div class="text-center">
            <i class="bi bi-camera fs-1"></i>
            <div class="mt-2 small">Kamera belum aktif</div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <div class="d-flex justify-content-between align-items-center w-100 gap-2 mb-2">
          <div class="d-flex align-items-center gap-2">
            <!-- FIELD QTY untuk scanner -->
            <div class="input-group input-group-sm" style="max-width: 130px;">
              <span class="input-group-text bg-primary text-white">Qty</span>
              <input type="number" id="inputQtyScan" class="form-control qty-input-kasir"
                     value="1" min="1" max="9999">
            </div>
            <span class="badge text-bg-success" id="scannerCounter">
              <i class="bi bi-cart-check"></i> <span id="counterText">0</span> item
            </span>
          </div>
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
            <i class="bi bi-x-circle"></i> Selesai Scan
          </button>
        </div>
        <div id="scannerStatusKasir" class="small text-muted w-100 text-center">
          Arahkan kamera ke barcode
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>