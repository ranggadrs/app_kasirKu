<?php
// api/buat-qris.php

require_once __DIR__ . '/../config/midtrans.php';

header('Content-Type: application/json; charset=utf-8');

$total = (int)($_POST['total'] ?? 0);

if ($total <= 0) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Total pembayaran tidak valid'
    ]);
    exit;
}

$order_id = 'QRIS-' . date('YmdHis') . '-' . rand(1000, 9999);

$payload = [
    'payment_type' => 'qris',
    'transaction_details' => [
        'order_id' => $order_id,
        'gross_amount' => $total
    ]
];

$result = midtrans_request('/charge', $payload);

// Periksa respons
if (!is_array($result)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Respons Midtrans tidak valid'
    ]);
    exit;
}

// Periksa keberhasilan
if (isset($result['actions']) && is_array($result['actions'])) {

    $qr_url = null;

    foreach ($result['actions'] as $action) {
        if (
            isset($action['name'], $action['url']) &&
            in_array($action['name'], [
                'generate-qr-code',
                'generate-qr-code-v2'
            ])
        ) {
            $qr_url = $action['url'];
            break;
        }
    }

    if ($qr_url) {
        echo json_encode([
            'status' => 'success',
            'order_id' => $order_id,
            'qr_url' => $qr_url
        ]);
        exit;
    }
}

// Ambil pesan error Midtrans
$message = 'Gagal membuat QRIS';

if (!empty($result['error_messages'])) {
    $message = implode(', ', $result['error_messages']);
} elseif (!empty($result['status_message'])) {
    $message = $result['status_message'];
}

echo json_encode([
    'status' => 'error',
    'message' => $message,
    'debug' => [
        'http_code' => $result['_http_code'] ?? null,
        'raw_response' => $result['raw_response'] ?? $result
    ]
], JSON_UNESCAPED_SLASHES);
