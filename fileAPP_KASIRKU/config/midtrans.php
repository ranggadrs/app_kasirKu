<?php
// GANTI bagian SB-Mid-server-xxx dengan Server Key kamu dari langkah 1.4
define('MIDTRANS_SERVER_KEY', 'Mid-server-hDYs7d1R4SeKZWeQp1QoKjG9');
define('MIDTRANS_BASE_URL', 'https://api.sandbox.midtrans.com/v2');

function midtrans_request($endpoint, $payload = null, $method = 'POST') {
    $url = MIDTRANS_BASE_URL . $endpoint;
    $ch  = curl_init();

    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_HTTPHEADER     => [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode(MIDTRANS_SERVER_KEY . ':'),
        ],
    ]);

    if ($method === 'POST' && $payload !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    } elseif ($method === 'GET') {
        curl_setopt($ch, CURLOPT_HTTPGET, true);
    }

    $response = curl_exec($ch);
    $err      = curl_error($ch);
    curl_close($ch);

    if ($err) {
        return ['status_message' => 'cURL error: ' . $err];
    }
    return json_decode($response, true) ?: ['status_message' => 'Invalid JSON response'];
}