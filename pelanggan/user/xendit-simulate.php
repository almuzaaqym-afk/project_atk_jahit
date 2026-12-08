<?php
session_start();
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../config/xendit_gateway.php';
header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['id_pelanggan'])) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['error'=>'Method not allowed']); exit; }
$orderId = (int)($_POST['order_id'] ?? 0);
$stmt = mysqli_prepare($conn, "SELECT x.xendit_payment_request_id, x.amount, x.payment_status FROM pembayaran_xendit x INNER JOIN pesanan p ON p.id_pesanan = x.id_pesanan WHERE x.id_pesanan = ? AND p.id_pelanggan = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "ii", $orderId, $_SESSION['id_pelanggan']);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);
if (!$row) { http_response_code(404); echo json_encode(['error'=>'Pembayaran tidak ditemukan']); exit; }
if (!in_array(strtoupper($row['payment_status']), ['PENDING','REQUIRES_ACTION'], true)) {
    echo json_encode(['message'=>'Status pembayaran sudah final','payment_status'=>$row['payment_status']]); exit;
}
try {
    $result = xendit_simulate_payment($row['xendit_payment_request_id'], (int)round((float)$row['amount']));
    echo json_encode(['message'=>'Uji pembayaran berhasil dikirim. Menunggu konfirmasi status.']);
} catch (Throwable $e) {
    http_response_code(502);
    error_log('[RANITA QRIS TEST] ' . $e->getMessage());
    echo json_encode(['error'=>'Uji pembayaran tidak dapat diproses. Silakan coba kembali.']);
}
