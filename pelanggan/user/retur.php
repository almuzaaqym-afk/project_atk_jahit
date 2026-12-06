<?php
date_default_timezone_set('Asia/Jakarta');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/koneksi.php';
if (!isset($_SESSION['id_pelanggan'])) { header('Location: ../login.php'); exit; }

$uid = (int)$_SESSION['id_pelanggan'];
$msg = '';
$isError = false;
if (empty($_SESSION['csrf_retur'])) $_SESSION['csrf_retur'] = bin2hex(random_bytes(24));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_retur'], (string)($_POST['csrf_retur'] ?? ''))) {
        $msg = 'Sesi formulir tidak valid. Muat ulang halaman.';
        $isError = true;
    } else {
        $detailId = (int)($_POST['id_detail_pesanan'] ?? 0);
        $qty = max(1, (int)($_POST['jumlah'] ?? 1));
        $reason = trim((string)($_POST['alasan'] ?? ''));
        $note = trim((string)($_POST['keterangan'] ?? ''));

        $st = mysqli_prepare($conn, "SELECT dp.id_detail,dp.id_pesanan,dp.jumlah,p.nomor_pesanan FROM detail_pesanan dp JOIN pesanan p ON p.id_pesanan=dp.id_pesanan WHERE dp.id_detail=? AND p.id_pelanggan=? AND p.status_pesanan='Selesai' LIMIT 1");
        if (!$st) {
            $msg = 'Fitur retur belum siap. Jalankan migrasi database terlebih dahulu.';
            $isError = true;
        } else {
            mysqli_stmt_bind_param($st, 'ii', $detailId, $uid);
            mysqli_stmt_execute($st);
            $item = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
            mysqli_stmt_close($st);

            if (!$item || $reason === '') {
                $msg = 'Pilih item dari pesanan selesai dan isi alasan pengajuan.';
                $isError = true;
            } else {
                // Satu item pesanan tidak boleh diajukan lebih dari jumlah pembelian
                // ketika masih menunggu review, telah disetujui, atau sudah selesai.
                $stUsed = mysqli_prepare($conn, "SELECT COALESCE(SUM(rd.jumlah),0) AS sudah_diajukan FROM pengajuan_retur_detail rd JOIN pengajuan_retur r ON r.id_retur=rd.id_retur WHERE rd.id_detail_pesanan=? AND r.status<>'Ditolak'");
                if (!$stUsed) {
                    $msg = 'Tidak dapat memeriksa pengajuan retur sebelumnya.';
                    $isError = true;
                } else {
                    mysqli_stmt_bind_param($stUsed, 'i', $detailId);
                    mysqli_stmt_execute($stUsed);
                    $usedRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stUsed));
                    mysqli_stmt_close($stUsed);
                    $sudah = (int)($usedRow['sudah_diajukan'] ?? 0);
                    if ($qty > ((int)$item['jumlah'] - $sudah)) {
                        $msg = 'Jumlah yang diajukan melebihi sisa item yang belum pernah diretur.';
                        $isError = true;
                    } else {
                        mysqli_begin_transaction($conn);
                        try {
                            $st = mysqli_prepare($conn, 'INSERT INTO pengajuan_retur(id_pesanan,id_pelanggan,alasan,keterangan) VALUES(?,?,?,?)');
                            if (!$st) throw new Exception('Gagal menyiapkan pengajuan retur.');
                            mysqli_stmt_bind_param($st, 'iiss', $item['id_pesanan'], $uid, $reason, $note);
                            if (!mysqli_stmt_execute($st)) throw new Exception('Gagal menyimpan pengajuan.');
                            $returId = mysqli_insert_id($conn);
                            mysqli_stmt_close($st);

                            $st = mysqli_prepare($conn, 'INSERT INTO pengajuan_retur_detail(id_retur,id_detail_pesanan,jumlah,alasan_item) VALUES(?,?,?,?)');
                            if (!$st) throw new Exception('Gagal menyiapkan detail pengajuan retur.');
                            mysqli_stmt_bind_param($st, 'iiis', $returId, $detailId, $qty, $reason);
                            if (!mysqli_stmt_execute($st)) throw new Exception('Gagal menyimpan detail retur.');
                            mysqli_stmt_close($st);
                            mysqli_commit($conn);
                            $msg = 'Pengajuan retur berhasil dikirim dan menunggu peninjauan admin.';
                        } catch (Throwable $e) {
                            mysqli_rollback($conn);
                            $msg = $e->getMessage();
                            $isError = true;
                        }
                    }
                }
            }
        }
    }
}

$items = [];
$st = mysqli_prepare($conn, "SELECT dp.id_detail,dp.jumlah,dp.nama_varian,p.nomor_pesanan,pr.nama_produk FROM detail_pesanan dp JOIN pesanan p ON p.id_pesanan=dp.id_pesanan JOIN produk pr ON pr.id_produk=dp.id_produk WHERE p.id_pelanggan=? AND p.status_pesanan='Selesai' ORDER BY p.tanggal_pesanan DESC,dp.id_detail DESC");
if ($st) {
    mysqli_stmt_bind_param($st, 'i', $uid);
    mysqli_stmt_execute($st);
    $rs = mysqli_stmt_get_result($st);
    while ($x = mysqli_fetch_assoc($rs)) $items[] = $x;
    mysqli_stmt_close($st);
}
$requests = [];
$st = mysqli_prepare($conn, "SELECT r.id_retur,r.alasan,r.status,r.dibuat_pada,p.nomor_pesanan,rd.jumlah,pr.nama_produk FROM pengajuan_retur r JOIN pesanan p ON p.id_pesanan=r.id_pesanan LEFT JOIN pengajuan_retur_detail rd ON rd.id_retur=r.id_retur LEFT JOIN detail_pesanan d ON d.id_detail=rd.id_detail_pesanan LEFT JOIN produk pr ON pr.id_produk=d.id_produk WHERE r.id_pelanggan=? ORDER BY r.dibuat_pada DESC");
if ($st) {
    mysqli_stmt_bind_param($st, 'i', $uid);
    mysqli_stmt_execute($st);
    $rs = mysqli_stmt_get_result($st);
    while ($x = mysqli_fetch_assoc($rs)) $requests[] = $x;
    mysqli_stmt_close($st);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pengajuan Retur - Ranita Jaya</title>
<link rel="stylesheet" href="/project_atk_jahit/pelanggan/assets/css/pelanggan.css">
<style>.retur-wrap{max-width:900px;margin:35px auto;padding:18px}.retur-card{background:#fff;border:1px solid #ddd;border-radius:12px;padding:20px;margin:14px 0}.retur-card input,.retur-card select,.retur-card textarea{width:100%;padding:10px;margin:7px 0 14px;box-sizing:border-box}.retur-btn{background:#236b4b;color:#fff;border:0;padding:11px 18px;border-radius:8px;cursor:pointer}.retur-msg{padding:12px;border-radius:8px;background:<?= $isError ? '#fff0f0' : '#eef8f2' ?>;color:<?= $isError ? '#a12d2d' : '#276749' ?>}</style>
</head>
<body>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>
<main class="retur-wrap">
<section class="retur-card">
<h1>Pengajuan Retur / Penukaran</h1>
<p>Ajukan retur untuk item dari pesanan yang sudah selesai. Admin akan meninjau permintaan dan menghubungi pelanggan jika diperlukan.</p>
<?php if ($msg): ?><p class="retur-msg"><?= htmlspecialchars($msg) ?></p><?php endif; ?>
<?php if (!$items): ?><p>Belum ada item dari pesanan selesai yang dapat diajukan.</p><?php else: ?>
<form method="post">
<input type="hidden" name="csrf_retur" value="<?= htmlspecialchars($_SESSION['csrf_retur']) ?>">
<label>Produk dari pesanan selesai</label>
<select name="id_detail_pesanan" required><option value="">Pilih item pesanan</option><?php foreach ($items as $it): ?><option value="<?= (int)$it['id_detail'] ?>"><?= htmlspecialchars($it['nomor_pesanan'] . ' — ' . $it['nama_produk'] . ($it['nama_varian'] ? ' (' . $it['nama_varian'] . ')' : '')) ?> (dibeli <?= (int)$it['jumlah'] ?>)</option><?php endforeach; ?></select>
<label>Jumlah yang diajukan</label><input type="number" name="jumlah" min="1" value="1" required>
<label>Alasan</label><select name="alasan" required><option value="">Pilih alasan</option><option>Produk rusak</option><option>Produk tidak sesuai pesanan</option><option>Produk kurang / salah jumlah</option><option>Alasan lainnya</option></select>
<label>Keterangan tambahan</label><textarea name="keterangan" rows="4" maxlength="2000" placeholder="Jelaskan kondisi produk dan permintaan Anda"></textarea>
<button class="retur-btn" type="submit">Kirim Pengajuan</button>
</form>
<?php endif; ?>
</section>
<section class="retur-card"><h2>Riwayat Pengajuan</h2>
<?php if (!$requests): ?><p>Belum ada pengajuan retur.</p><?php else: foreach ($requests as $q): ?><p><strong><?= htmlspecialchars($q['nomor_pesanan']) ?></strong> — <?= htmlspecialchars($q['nama_produk'] ?? 'Item pesanan') ?> — <?= htmlspecialchars($q['status']) ?><br><?= htmlspecialchars($q['alasan']) ?> · <?= date('d/m/Y H:i', strtotime($q['dibuat_pada'])) ?></p><hr><?php endforeach; endif; ?>
</section>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
</body></html>
