<?php
/**
 * Pembatalan otomatis pesanan QRIS yang melewati batas akhir hari Jakarta.
 * Dipakai oleh cron dan halaman pembayaran agar status tetap konsisten.
 */
if (!function_exists('ranita_batalkan_qris_kedaluwarsa')) {
    function ranita_batalkan_qris_kedaluwarsa(mysqli $conn, ?int $orderId = null): int
    {
        date_default_timezone_set('Asia/Jakarta');
        $nowJakarta = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
        $cancelled = 0;
        mysqli_begin_transaction($conn);
        try {
            $sql = "SELECT x.id_pembayaran, x.id_pesanan, p.id_voucher
                    FROM pembayaran_xendit x
                    INNER JOIN pesanan p ON p.id_pesanan=x.id_pesanan
                    WHERE x.payment_status IN ('PENDING','REQUIRES_ACTION')
                      AND x.expires_at IS NOT NULL AND x.expires_at<=?
                      AND p.metode_pembayaran='QRIS'
                      AND p.status_pesanan='Menunggu Pembayaran'";
            if ($orderId !== null && $orderId > 0) $sql .= " AND p.id_pesanan=?";
            $sql .= " ORDER BY p.id_pesanan ASC FOR UPDATE";
            $st = mysqli_prepare($conn, $sql);
            if (!$st) throw new RuntimeException('Tidak dapat memeriksa masa berlaku QRIS.');
            if ($orderId !== null && $orderId > 0) mysqli_stmt_bind_param($st, 'si', $nowJakarta, $orderId);
            else mysqli_stmt_bind_param($st, 's', $nowJakarta);
            mysqli_stmt_execute($st);
            $rs = mysqli_stmt_get_result($st);
            $expiredOrders = [];
            while ($row = mysqli_fetch_assoc($rs)) $expiredOrders[] = $row;
            mysqli_stmt_close($st);

            foreach ($expiredOrders as $row) {
                $idPayment = (int)$row['id_pembayaran'];
                $idOrder = (int)$row['id_pesanan'];

                // Tandai status terminal terlebih dahulu dalam transaksi yang sama.
                // Jika proses stok gagal, seluruh perubahan akan rollback.
                $upPayment = mysqli_prepare($conn, "UPDATE pembayaran_xendit SET payment_status='EXPIRED' WHERE id_pembayaran=? AND payment_status IN ('PENDING','REQUIRES_ACTION')");
                if (!$upPayment) throw new RuntimeException('Tidak dapat memperbarui status pembayaran.');
                mysqli_stmt_bind_param($upPayment, 'i', $idPayment);
                mysqli_stmt_execute($upPayment);
                $paymentChanged = mysqli_stmt_affected_rows($upPayment) === 1;
                mysqli_stmt_close($upPayment);
                if (!$paymentChanged) continue;

                $upOrder = mysqli_prepare($conn, "UPDATE pesanan SET status_pesanan='Dibatalkan',status_pembayaran='Dibatalkan',status_pengiriman='Dibatalkan',catatan=CONCAT(COALESCE(catatan,''),' Pesanan QRIS dibatalkan otomatis karena belum dibayar sampai akhir hari.') WHERE id_pesanan=? AND status_pesanan='Menunggu Pembayaran' AND metode_pembayaran='QRIS'");
                if (!$upOrder) throw new RuntimeException('Tidak dapat membatalkan pesanan yang kedaluwarsa.');
                mysqli_stmt_bind_param($upOrder, 'i', $idOrder);
                mysqli_stmt_execute($upOrder);
                $orderChanged = mysqli_stmt_affected_rows($upOrder) === 1;
                mysqli_stmt_close($upOrder);
                if (!$orderChanged) continue;

                // Kembalikan stok satu kali karena status pembayaran sudah dikunci dan diubah.
                $items = mysqli_prepare($conn, 'SELECT id_produk,id_varian,jumlah FROM detail_pesanan WHERE id_pesanan=? FOR UPDATE');
                if (!$items) throw new RuntimeException('Tidak dapat membaca detail pesanan untuk mengembalikan stok.');
                mysqli_stmt_bind_param($items, 'i', $idOrder);
                mysqli_stmt_execute($items);
                $itemRows = mysqli_stmt_get_result($items);
                $variantProducts = [];
                while ($it = mysqli_fetch_assoc($itemRows)) {
                    $productId = (int)$it['id_produk'];
                    $variantId = (int)($it['id_varian'] ?? 0);
                    $qty = (int)$it['jumlah'];
                    if ($qty <= 0) continue;
                    if ($variantId > 0) {
                        $restore = mysqli_prepare($conn, 'UPDATE produk_varian SET stok=stok+? WHERE id_varian=?');
                        if (!$restore) throw new RuntimeException('Tidak dapat mengembalikan stok varian.');
                        mysqli_stmt_bind_param($restore, 'ii', $qty, $variantId);
                        mysqli_stmt_execute($restore);
                        mysqli_stmt_close($restore);
                        $variantProducts[$productId] = true;
                    } else {
                        $restore = mysqli_prepare($conn, 'UPDATE produk SET stok=stok+? WHERE id_produk=?');
                        if (!$restore) throw new RuntimeException('Tidak dapat mengembalikan stok produk.');
                        mysqli_stmt_bind_param($restore, 'ii', $qty, $productId);
                        mysqli_stmt_execute($restore);
                        mysqli_stmt_close($restore);
                    }
                }
                mysqli_stmt_close($items);

                foreach (array_keys($variantProducts) as $productId) {
                    $sync = mysqli_prepare($conn, "UPDATE produk SET stok=(SELECT COALESCE(SUM(stok),0) FROM produk_varian WHERE id_produk=? AND status='Aktif'),stok_minimum=(SELECT COALESCE(SUM(stok_minimum),0) FROM produk_varian WHERE id_produk=? AND status='Aktif') WHERE id_produk=?");
                    if (!$sync) throw new RuntimeException('Tidak dapat menyinkronkan stok varian.');
                    mysqli_stmt_bind_param($sync, 'iii', $productId, $productId, $productId);
                    mysqli_stmt_execute($sync);
                    mysqli_stmt_close($sync);
                }
                $cancelled++;
            }
            mysqli_commit($conn);
            return $cancelled;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            throw $e;
        }
    }
}
