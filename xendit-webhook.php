<?php
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/xendit_gateway.php';

function webhook_response(int $code, array $body): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') webhook_response(405, ['message' => 'Method not allowed']);

$cfg = xendit_config();
$expectedToken = trim((string)($cfg['callback_token'] ?? ''));
$receivedToken = $_SERVER['HTTP_X_CALLBACK_TOKEN'] ?? '';
if ($expectedToken === '' || !hash_equals($expectedToken, $receivedToken)) {
    webhook_response(401, ['message' => 'Invalid callback token']);
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);
if (!is_array($payload)) webhook_response(400, ['message' => 'Invalid JSON']);

$event = (string)($payload['event'] ?? '');
$data = $payload['data'] ?? [];
if (!is_array($data)) $data = [];
$referenceId = (string)($data['reference_id'] ?? $payload['reference_id'] ?? '');
$paymentRequestId = (string)($data['payment_request_id'] ?? '');

if ($referenceId === '' && $paymentRequestId !== '') {
    $stmtFind = mysqli_prepare($conn, "SELECT reference_id FROM pembayaran_xendit WHERE xendit_payment_request_id = ? LIMIT 1");
    if ($stmtFind) {
        mysqli_stmt_bind_param($stmtFind, "s", $paymentRequestId);
        mysqli_stmt_execute($stmtFind);
        $resFind = mysqli_stmt_get_result($stmtFind);
        $found = mysqli_fetch_assoc($resFind);
        mysqli_stmt_close($stmtFind);
        if ($found) $referenceId = $found['reference_id'];
    }
}
if ($referenceId === '') webhook_response(200, ['message' => 'Webhook ignored: reference_id not found']);

$status = strtoupper((string)($data['status'] ?? ''));
if ($event === 'payment.capture') $status = 'SUCCEEDED';
elseif ($event === 'payment.failure') $status = 'FAILED';
elseif ($event === 'payment_request.expiry') $status = 'EXPIRED';

$allowed = ['SUCCEEDED', 'FAILED', 'EXPIRED', 'CANCELED', 'PENDING', 'REQUIRES_ACTION'];
if (!in_array($status, $allowed, true)) webhook_response(200, ['message' => 'Webhook ignored: unsupported status']);

mysqli_begin_transaction($conn);
try {
    $stmt = mysqli_prepare($conn, "SELECT id_pembayaran, id_pesanan, payment_status, expires_at FROM pembayaran_xendit WHERE reference_id = ? LIMIT 1 FOR UPDATE");
    if (!$stmt) throw new Exception('Gagal membaca pembayaran.');
    mysqli_stmt_bind_param($stmt, "s", $referenceId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $payment = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
    if (!$payment) throw new Exception('Pembayaran tidak ditemukan.');

    $oldStatus = strtoupper((string)$payment['payment_status']);
    $idPesanan = (int)$payment['id_pesanan'];
    $payloadJson = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    // Status terminal tidak boleh ditimpa callback terlambat, terutama setelah pesanan dibatalkan.
    if (in_array($oldStatus, ['EXPIRED','FAILED','CANCELED'], true) && $status === 'SUCCEEDED') {
        $late = mysqli_prepare($conn, "UPDATE pembayaran_xendit SET callback_payload=? WHERE id_pembayaran=?");
        mysqli_stmt_bind_param($late, 'si', $payloadJson, $payment['id_pembayaran']);
        mysqli_stmt_execute($late); mysqli_stmt_close($late);
        mysqli_commit($conn);
        webhook_response(200, ['message' => 'Late success callback stored for manual review; cancelled order was not reactivated']);
    }

    $stmtUpdate = mysqli_prepare($conn, "UPDATE pembayaran_xendit SET payment_status = ?, callback_payload = ? WHERE id_pembayaran = ?");
    mysqli_stmt_bind_param($stmtUpdate, "ssi", $status, $payloadJson, $payment['id_pembayaran']);
    if (!mysqli_stmt_execute($stmtUpdate)) throw new Exception('Gagal memperbarui status pembayaran.');
    mysqli_stmt_close($stmtUpdate);

    // Proses hanya satu kali saat pembayaran masih menunggu, agar webhook duplikat aman.
    if ($oldStatus === 'PENDING' || $oldStatus === 'REQUIRES_ACTION') {
        if ($status === 'SUCCEEDED') {
            $stmtOrder = mysqli_prepare($conn, "UPDATE pesanan SET status_pesanan = 'Diproses', status_pembayaran='Lunas', catatan = CONCAT(COALESCE(catatan,''), ' Pembayaran QRIS berhasil dikonfirmasi.') WHERE id_pesanan = ?");
            mysqli_stmt_bind_param($stmtOrder, "i", $idPesanan);
            mysqli_stmt_execute($stmtOrder);
            mysqli_stmt_close($stmtOrder);

            $stmtVoucher = mysqli_prepare($conn, "UPDATE voucher v INNER JOIN pesanan p ON p.id_voucher = v.id_voucher SET v.jumlah_digunakan = v.jumlah_digunakan + 1 WHERE p.id_pesanan = ? AND p.id_voucher IS NOT NULL");
            mysqli_stmt_bind_param($stmtVoucher, "i", $idPesanan);
            mysqli_stmt_execute($stmtVoucher);
            mysqli_stmt_close($stmtVoucher);
            $stmtPaid = mysqli_prepare($conn, "UPDATE pembayaran_xendit SET paid_at = NOW() WHERE id_pembayaran = ?");
            mysqli_stmt_bind_param($stmtPaid, "i", $payment['id_pembayaran']);
            mysqli_stmt_execute($stmtPaid);
            mysqli_stmt_close($stmtPaid);
        } elseif (in_array($status, ['FAILED', 'EXPIRED', 'CANCELED'], true)) {
            // Kembalikan stok yang sebelumnya direservasi saat pesanan dibuat.
            $stmtItems = mysqli_prepare($conn, "SELECT id_produk, id_varian, jumlah FROM detail_pesanan WHERE id_pesanan = ?");
            mysqli_stmt_bind_param($stmtItems, "i", $idPesanan);
            mysqli_stmt_execute($stmtItems);
            $itemsResult = mysqli_stmt_get_result($stmtItems);
            $variantProducts = [];
            while ($item = mysqli_fetch_assoc($itemsResult)) {
                $qty = (int)$item['jumlah'];
                $productId = (int)$item['id_produk'];
                $variantId = (int)($item['id_varian'] ?? 0);
                if ($variantId > 0) {
                    $stmtRestore = mysqli_prepare($conn, "UPDATE produk_varian SET stok = stok + ? WHERE id_varian = ?");
                    mysqli_stmt_bind_param($stmtRestore, "ii", $qty, $variantId);
                    mysqli_stmt_execute($stmtRestore);
                    mysqli_stmt_close($stmtRestore);
                    $variantProducts[$productId] = true;
                } else {
                    $stmtRestore = mysqli_prepare($conn, "UPDATE produk SET stok = stok + ? WHERE id_produk = ?");
                    mysqli_stmt_bind_param($stmtRestore, "ii", $qty, $productId);
                    mysqli_stmt_execute($stmtRestore);
                    mysqli_stmt_close($stmtRestore);
                }
            }
            mysqli_stmt_close($stmtItems);

            foreach (array_keys($variantProducts) as $productId) {
                $stmtSync = mysqli_prepare($conn, "UPDATE produk SET stok = (SELECT COALESCE(SUM(stok),0) FROM produk_varian WHERE id_produk = ? AND status = 'Aktif'), stok_minimum = (SELECT COALESCE(SUM(stok_minimum),0) FROM produk_varian WHERE id_produk = ? AND status = 'Aktif'), lokasi_rak = NULL WHERE id_produk = ?");
                mysqli_stmt_bind_param($stmtSync, "iii", $productId, $productId, $productId);
                mysqli_stmt_execute($stmtSync);
                mysqli_stmt_close($stmtSync);
            }
            $stmtCancel = mysqli_prepare($conn, "UPDATE pesanan SET status_pesanan = 'Dibatalkan', status_pembayaran='Dibatalkan', status_pengiriman='Dibatalkan', catatan = CONCAT(COALESCE(catatan,''), ' Pembayaran QRIS ', ?, '.') WHERE id_pesanan = ?");
            mysqli_stmt_bind_param($stmtCancel, "si", $status, $idPesanan);
            mysqli_stmt_execute($stmtCancel);
            mysqli_stmt_close($stmtCancel);
        }
    }

    mysqli_commit($conn);
    webhook_response(200, ['message' => 'Webhook processed']);
} catch (Throwable $e) {
    mysqli_rollback($conn);
    error_log('[XENDIT WEBHOOK] ' . $e->getMessage());
    webhook_response(500, ['message' => 'Webhook processing failed']);
}
