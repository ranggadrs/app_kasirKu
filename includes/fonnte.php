<?php
// includes/fonnte.php

/**
 * Kirim pesan WhatsApp via Fonnte API
 */
function kirim_wa($target, $message, $token) {
    // Format nomor
    $target = preg_replace('/[^0-9]/', '', $target);
    if (substr($target, 0, 1) === '0') {
        $target = '62' . substr($target, 1);
    }
    if (substr($target, 0, 1) === '8') {
        $target = '62' . $target;
    }

    $curl = curl_init();

    curl_setopt_array($curl, [
        CURLOPT_URL => 'https://api.fonnte.com/send',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => [
            'target'  => $target,
            'message' => $message,
        ],
        CURLOPT_HTTPHEADER => [
            'Authorization: ' . $token,
        ],
        // ↓↓↓ INI KUNCI MASALAHNYA ↓↓↓
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
    ]);

    $response = curl_exec($curl);
    $err      = curl_error($curl);
    curl_close($curl);

    // Log debug
    file_put_contents(
        __DIR__ . '/../fonnte_debug.log',
        date('Y-m-d H:i:s') . ' | target: ' . $target . ' | response: ' . $response . ' | err: ' . $err . PHP_EOL,
        FILE_APPEND
    );

    if ($err) {
        return ['status' => false, 'response' => 'cURL Error: ' . $err];
    }

    return ['status' => true, 'response' => $response];
}

function get_fonnte_token($koneksi) {
    $q = mysqli_query($koneksi, "SELECT fonnte_token FROM pengaturan LIMIT 1");
    $row = mysqli_fetch_assoc($q);
    return $row['fonnte_token'] ?? '';
}

function pesan_member_baru($nama, $kode, $poin, $nama_toko) {
    return "Halo *{$nama}*! 🎉\n\n"
         . "Selamat, kamu berhasil menjadi member *{$nama_toko}*!\n\n"
         . "🆔 Kode Member: *{$kode}*\n"
         . "⭐ Poin Awal: *{$poin}*\n\n"
         . "Simpan kode ini untuk transaksi selanjutnya ya!\n"
         . "Terima kasih 🙏";
}

/**
 * Format pesan WA untuk transaksi selesai (dengan detail barang)
 */
/**
 * Format pesan WA untuk transaksi selesai (dengan detail barang + metode bayar)
 */
function pesan_transaksi($nama, $kode_trx, $total, $poin_didapat, $total_poin, $nama_toko, $items = [], $metode = 'cash') {
    // Label metode bayar
    $label_metode = [
        'cash'     => '💵 Cash',
        'transfer' => '🏦 Transfer',
        'qris'     => '📱 QRIS',
    ];
    $metode_text = $label_metode[$metode] ?? strtoupper($metode);

    $pesan  = "Halo *{$nama}*! 🛒\n\n";
    $pesan .= "Transaksi berhasil di *{$nama_toko}*:\n";
    $pesan .= "🧾 Kode: *{$kode_trx}*\n";
    $pesan .= "━━━━━━━━━━━━━━━\n";
    $pesan .= "📦 *Detail Barang:*\n";

    foreach ($items as $it) {
        $sub = $it['harga'] * $it['qty'];
        $pesan .= "• {$it['nama']}\n";
        $pesan .= "   {$it['qty']} x Rp " . number_format($it['harga'], 0, ',', '.') . " = Rp " . number_format($sub, 0, ',', '.') . "\n";
    }

    $pesan .= "━━━━━━━━━━━━━━━\n";
    $pesan .= "💰 Total: *Rp " . number_format($total, 0, ',', '.') . "*\n";
    $pesan .= "💳 Metode: *{$metode_text}*\n";
    $pesan .= "⭐ Poin didapat: *+{$poin_didapat}*\n";
    $pesan .= "⭐ Total poin: *{$total_poin}*\n\n";
    $pesan .= "Terima kasih sudah belanja! 🙏";

    return $pesan;
}
?>