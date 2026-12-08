<?php
require_once __DIR__ . '/../config/midtrans.php';
header('Content-Type: application/json');

$order_id = $_GET['order_id'] ?? '';
if (!$order_id) {
    echo json_encode(['status' => 'error', 'message' => 'order_id kosong']);
    exit;
}

$result = midtrans_request('/' . $order_id . '/status', null, 'GET');

echo json_encode([
    'status'             => 'success',
    'transaction_status' => $result['transaction_status'] ?? 'unknown',
]);