<?php
session_start();
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../includes/pembayaran_qris.php';
header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['id_pelanggan'])) {
    http_response_code(401); echo json_encode(['error' => 'Unauthorized']); exit;
}
$orderId = (int)($_GET['order_id'] ?? 0);
if ($orderId > 0) {
    try { ranita_batalkan_qris_kedaluwarsa($conn, $orderId); }
    catch (Throwable $e) { error_log('[QRIS EXPIRY CHECK] ' . $e->getMessage()); }
}
$stmt = mysqli_prepare($conn, "SELECT x.payment_status, x.expires_at, p.status_pesanan, p.status_pembayaran FROM pembayaran_xendit x INNER JOIN pesanan p ON p.id_pesanan = x.id_pesanan WHERE x.id_pesanan = ? AND p.id_pelanggan = ? LIMIT 1");
if (!$stmt) { http_response_code(500); echo json_encode(['error' => 'Database error']); exit; }
mysqli_stmt_bind_param($stmt, "ii", $orderId, $_SESSION['id_pelanggan']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);
if (!$row) { http_response_code(404); echo json_encode(['error' => 'Order not found']); exit; }
echo json_encode($row);
