<?php
/**
 * Helper Xendit Payments API v3 - QRIS only.
 * API version 2024-11-11.
 */
function xendit_config(): array
{
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/xendit.php';
        $local = __DIR__ . '/xendit.local.php';
        if (is_file($local)) {
            $override = require $local;
            if (is_array($override)) $config = array_merge($config, $override);
        }
    }
    return $config;
}

function xendit_api_request(string $method, string $path, ?array $payload = null): array
{
    $cfg = xendit_config();
    $secret = trim((string)($cfg['secret_api_key'] ?? ''));
    if ($secret === '') {
        throw new RuntimeException('Secret API Key Xendit Test Mode belum diisi di config/xendit.php.');
    }
    if (!function_exists('curl_init')) {
        throw new RuntimeException('Ekstensi PHP cURL belum aktif. Aktifkan extension=curl di php.ini XAMPP.');
    }

    $url = rtrim((string)$cfg['base_url'], '/') . $path;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Content-Type: application/json',
            'api-version: 2024-11-11',
        ],
        CURLOPT_USERPWD => $secret . ':',
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 45,
    ]);
    if ($payload !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_SLASHES));
    }
    $raw = curl_exec($ch);
    $curlError = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false) {
        throw new RuntimeException('Koneksi ke Xendit gagal: ' . $curlError);
    }
    $decoded = json_decode($raw, true);
    if ($httpCode < 200 || $httpCode >= 300 || !is_array($decoded)) {
        $message = is_array($decoded)
            ? ($decoded['message'] ?? $decoded['errors'][0]['message'] ?? $raw)
            : $raw;
        throw new RuntimeException('Xendit API HTTP ' . $httpCode . ': ' . (string)$message);
    }
    return $decoded;
}

function xendit_create_dynamic_qr(string $referenceId, int $amount): array
{
    if ($amount <= 0) {
        throw new RuntimeException('Total pembayaran harus lebih dari Rp0.');
    }
    // QRIS berlaku sampai akhir hari berjalan menurut zona waktu toko (Asia/Jakarta).
    // API menerima waktu UTC, sedangkan database menyimpan waktu lokal Jakarta.
    $tzJakarta = new DateTimeZone('Asia/Jakarta');
    $expiryLocal = (new DateTimeImmutable('tomorrow 00:00:00', $tzJakarta))->modify('-1 second');
    $expiresAt = $expiryLocal->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');

    $response = xendit_api_request('POST', '/v3/payment_requests', [
        'reference_id' => $referenceId,
        'type' => 'PAY',
        'country' => 'ID',
        'currency' => 'IDR',
        'request_amount' => $amount,
        'capture_method' => 'AUTOMATIC',
        'channel_code' => 'QRIS',
        'channel_properties' => [
            'expires_at' => $expiresAt,
        ],
        'description' => 'Pembayaran pesanan ' . $referenceId,
    ]);

    $qrString = '';
    foreach (($response['actions'] ?? []) as $action) {
        if (($action['descriptor'] ?? '') === 'QR_STRING' && !empty($action['value'])) {
            $qrString = $action['value'];
            break;
        }
    }
    if (empty($response['payment_request_id']) || $qrString === '') {
        throw new RuntimeException('Xendit tidak mengembalikan Payment Request ID atau QR String. Periksa channel QRIS pada Test Mode.');
    }
    $response['qr_string'] = $qrString;
    $response['local_expires_at'] = $expiryLocal->format('Y-m-d H:i:s');
    return $response;
}

function xendit_simulate_payment(string $paymentRequestId, int $amount): array
{
    return xendit_api_request(
        'POST',
        '/v3/payment_requests/' . rawurlencode($paymentRequestId) . '/simulate',
        ['amount' => $amount]
    );
}
