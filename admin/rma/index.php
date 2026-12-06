<?php
require_once __DIR__ . '/../includes/hak_akses.php';
require_once __DIR__ . '/../../config/koneksi.php';
if (!isset($_SESSION['id_admin'])) { header('Location: ../login.php'); exit; }
cekAkses('pesanan');
if (empty($_SESSION['csrf_rma_admin'])) $_SESSION['csrf_rma_admin'] = bin2hex(random_bytes(24));

$msg = '';
$err = '';
function admin_rma_h($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_rma_admin'], (string) ($_POST['csrf_rma_admin'] ?? ''))) {
        $err = 'Sesi formulir tidak valid. Muat ulang halaman.';
    } else {
        $id = (int) ($_POST['id_retur'] ?? 0);
        $newStatus = (string) ($_POST['status'] ?? '');
        $note = trim((string) ($_POST['catatan_admin'] ?? ''));
        $instructions = trim((string) ($_POST['instruksi_pengembalian'] ?? ''));
        $restock = isset($_POST['tambahkan_stok']) && $_POST['tambahkan_stok'] === '1';

        $allowedStatuses = ['Menunggu Review', 'Disetujui', 'Ditolak', 'Menunggu Instruksi Admin', 'Menunggu Pengembalian', 'Barang Dalam Perjalanan', 'Barang Diterima', 'Sedang Diproses', 'Selesai'];
        if ($id < 1 || !in_array($newStatus, $allowedStatuses, true)) {
            $err = 'Data pengajuan tidak valid.';
        } else {
            mysqli_begin_transaction($conn);
            try {
                $st = mysqli_prepare($conn, 'SELECT status,metode_pengembalian FROM pengajuan_retur WHERE id_retur=? FOR UPDATE');
                if (!$st) throw new Exception('Tidak dapat membaca pengajuan retur. Jalankan migrasi RMA terbaru.');
                mysqli_stmt_bind_param($st, 'i', $id);
                mysqli_stmt_execute($st);
                $current = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
                mysqli_stmt_close($st);
                if (!$current) throw new Exception('Pengajuan retur tidak ditemukan.');

                $oldStatus = (string) $current['status'];
                $transitions = [
                    'Menunggu Review' => ['Disetujui', 'Ditolak'],
                    'Disetujui' => [], // Pelanggan memilih metode terlebih dahulu.
                    'Menunggu Instruksi Admin' => ['Menunggu Pengembalian'],
                    'Menunggu Pengembalian' => ['Barang Diterima'],
                    'Barang Dalam Perjalanan' => ['Barang Diterima'],
                    'Barang Diterima' => ['Sedang Diproses', 'Selesai'],
                    'Sedang Diproses' => ['Selesai'],
                    'Ditolak' => [],
                    'Selesai' => []
                ];

                if ($newStatus !== $oldStatus && !in_array($newStatus, $transitions[$oldStatus] ?? [], true)) {
                    throw new Exception('Urutan status tidak sesuai. Ikuti proses retur dari pelanggan hingga barang diterima.');
                }
                if ($newStatus === 'Ditolak' && $note === '') throw new Exception('Tuliskan alasan penolakan agar pelanggan mengetahui keputusan admin.');
                if ($newStatus === 'Menunggu Pengembalian' && $instructions === '') throw new Exception('Instruksi pengembalian wajib diisi sebelum dikirim kepada pelanggan.');
                if ($newStatus === 'Barang Diterima' && empty($current['metode_pengembalian'])) throw new Exception('Metode pengembalian belum dipilih pelanggan.');
                if ($restock && $newStatus !== 'Selesai') throw new Exception('Penambahan stok hanya dapat dilakukan saat retur diselesaikan.');

                if ($newStatus === 'Selesai' && $restock) {
                    $st = mysqli_prepare($conn, 'SELECT rd.id_detail_pesanan,rd.jumlah,rd.stok_dikembalikan,dp.id_produk,dp.id_varian FROM pengajuan_retur_detail rd JOIN detail_pesanan dp ON dp.id_detail=rd.id_detail_pesanan WHERE rd.id_retur=? FOR UPDATE');
                    if (!$st) throw new Exception('Tidak dapat membaca detail barang retur.');
                    mysqli_stmt_bind_param($st, 'i', $id);
                    mysqli_stmt_execute($st);
                    $rs = mysqli_stmt_get_result($st);
                    $variantProducts = [];
                    $found = false;
                    while ($item = mysqli_fetch_assoc($rs)) {
                        $found = true;
                        if ((int) $item['stok_dikembalikan'] === 1) continue;
                        $productId = (int) $item['id_produk'];
                        $variantId = (int) ($item['id_varian'] ?? 0);
                        $qty = (int) $item['jumlah'];
                        if ($variantId > 0) {
                            $update = mysqli_prepare($conn, 'UPDATE produk_varian SET stok=stok+? WHERE id_varian=?');
                            if (!$update) throw new Exception('Gagal menambahkan stok varian.');
                            mysqli_stmt_bind_param($update, 'ii', $qty, $variantId);
                            if (!mysqli_stmt_execute($update)) throw new Exception('Gagal memperbarui stok varian.');
                            mysqli_stmt_close($update);
                            $variantProducts[$productId] = true;
                        } else {
                            $update = mysqli_prepare($conn, 'UPDATE produk SET stok=stok+? WHERE id_produk=?');
                            if (!$update) throw new Exception('Gagal menambahkan stok produk.');
                            mysqli_stmt_bind_param($update, 'ii', $qty, $productId);
                            if (!mysqli_stmt_execute($update)) throw new Exception('Gagal memperbarui stok produk.');
                            mysqli_stmt_close($update);
                        }
                        $mark = mysqli_prepare($conn, 'UPDATE pengajuan_retur_detail SET stok_dikembalikan=1 WHERE id_retur=? AND id_detail_pesanan=? AND stok_dikembalikan=0');
                        if (!$mark) throw new Exception('Gagal menandai pengembalian stok.');
                        mysqli_stmt_bind_param($mark, 'ii', $id, $item['id_detail_pesanan']);
                        mysqli_stmt_execute($mark);
                        mysqli_stmt_close($mark);
                    }
                    mysqli_stmt_close($st);
                    if (!$found) throw new Exception('Detail item retur tidak ditemukan.');
                    foreach (array_keys($variantProducts) as $productId) {
                        $sync = mysqli_prepare($conn, "UPDATE produk SET stok=(SELECT COALESCE(SUM(stok),0) FROM produk_varian WHERE id_produk=? AND status='Aktif'),stok_minimum=(SELECT COALESCE(SUM(stok_minimum),0) FROM produk_varian WHERE id_produk=? AND status='Aktif') WHERE id_produk=?");
                        if (!$sync) throw new Exception('Gagal menyinkronkan stok produk varian.');
                        mysqli_stmt_bind_param($sync, 'iii', $productId, $productId, $productId);
                        mysqli_stmt_execute($sync);
                        mysqli_stmt_close($sync);
                    }
                }

                if ($newStatus === 'Barang Diterima') {
                    $up = mysqli_prepare($conn, "UPDATE pengajuan_retur SET status=?,catatan_admin=?,instruksi_pengembalian=?,barang_diterima_pada=NOW() WHERE id_retur=?");
                } else {
                    $up = mysqli_prepare($conn, 'UPDATE pengajuan_retur SET status=?,catatan_admin=?,instruksi_pengembalian=? WHERE id_retur=?');
                }
                if (!$up) throw new Exception('Gagal menyiapkan pembaruan status retur.');
                mysqli_stmt_bind_param($up, 'sssi', $newStatus, $note, $instructions, $id);
                if (!mysqli_stmt_execute($up)) throw new Exception('Gagal memperbarui pengajuan retur.');
                mysqli_stmt_close($up);
                mysqli_commit($conn);
                $msg = 'Perubahan retur berhasil disimpan dan dapat dilihat pelanggan dari akun mereka.';
            } catch (Throwable $e) {
                mysqli_rollback($conn);
                $err = $e->getMessage();
            }
        }
    }
}

$rows = [];
$q = mysqli_query($conn, "SELECT r.*,p.nomor_pesanan,pl.nama AS nama_pelanggan FROM pengajuan_retur r JOIN pesanan p ON p.id_pesanan=r.id_pesanan JOIN pelanggan pl ON pl.id_pelanggan=r.id_pelanggan ORDER BY r.dibuat_pada DESC,r.id_retur DESC");
if ($q) while ($row = mysqli_fetch_assoc($q)) $rows[] = $row;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manajemen Retur</title>
<link rel="stylesheet" href="../assets/css/admin.css">
<style>
.rma-wrap{padding:24px}.rma-card{background:#fff;border:1px solid #ddd;border-radius:10px;padding:18px;margin:14px 0}.rma-card input,.rma-card select,.rma-card textarea{padding:9px;margin:6px 0 12px;max-width:100%;box-sizing:border-box}.rma-card textarea{width:100%;min-height:90px}.rma-field{display:block;font-weight:600;margin-top:10px}.rma-btn{padding:9px 16px;border:0;border-radius:7px;background:#236b4b;color:#fff;cursor:pointer}.rma-notice{padding:12px;background:#eef8f2;border-radius:8px}.rma-error{background:#fff0f0;color:#a12d2d}.rma-meta{background:#f5f7f5;padding:12px;border-radius:8px;margin:12px 0;white-space:pre-wrap}.rma-status{font-weight:700;color:#236b4b}.rma-help{font-size:13px;color:#66716a}
</style>
</head>
<body>
<div class="admin-layout">
<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
<main class="admin-main">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<section class="admin-content"><div class="rma-wrap">
<h1>Pengajuan Retur & Penukaran</h1>
<p>Admin meninjau pengajuan terlebih dahulu. Setelah disetujui, pelanggan memilih metode pengembalian. Admin kemudian mengirim instruksi sebelum barang dikirim atau diserahkan.</p>
<?php if ($msg !== ''): ?><p class="rma-notice"><?= admin_rma_h($msg) ?></p><?php endif; ?>
<?php if ($err !== ''): ?><p class="rma-notice rma-error"><?= admin_rma_h($err) ?></p><?php endif; ?>
<?php if (!$rows): ?><p>Belum ada pengajuan retur.</p><?php endif; ?>

<?php foreach ($rows as $row): ?>
<section class="rma-card">
<h3><?= admin_rma_h($row['nomor_pesanan']) ?> — <?= admin_rma_h($row['nama_pelanggan']) ?></h3>
<p class="rma-status">Status: <?= admin_rma_h($row['status']) ?></p>
<p><strong>Alasan:</strong> <?= admin_rma_h($row['alasan']) ?></p>
<?php if (!empty($row['keterangan'])): ?><p><?= nl2br(admin_rma_h($row['keterangan'])) ?></p><?php endif; ?>
<?php
$details = [];
$dr = mysqli_prepare($conn, "SELECT pr.nama_produk,dp.nama_varian,rd.jumlah,rd.stok_dikembalikan FROM pengajuan_retur_detail rd JOIN detail_pesanan dp ON dp.id_detail=rd.id_detail_pesanan JOIN produk pr ON pr.id_produk=dp.id_produk WHERE rd.id_retur=?");
if ($dr) {
    mysqli_stmt_bind_param($dr, 'i', $row['id_retur']);
    mysqli_stmt_execute($dr);
    $rr = mysqli_stmt_get_result($dr);
    while ($detail = mysqli_fetch_assoc($rr)) $details[] = $detail;
    mysqli_stmt_close($dr);
}
?>
<p><strong>Item retur:</strong>
<?php foreach ($details as $index => $detail): ?><?= $index > 0 ? '; ' : '' ?><?= admin_rma_h($detail['nama_produk'] . (!empty($detail['nama_varian']) ? ' - ' . $detail['nama_varian'] : '') . ' (' . $detail['jumlah'] . ' item)') ?><?= (int) $detail['stok_dikembalikan'] === 1 ? ' — stok telah ditambahkan' : '' ?><?php endforeach; ?>
</p>
<?php if (!empty($row['metode_pengembalian'])): ?><p><strong>Metode pilihan pelanggan:</strong> <?= $row['metode_pengembalian'] === 'Toko' ? 'Datang langsung ke toko' : 'Menggunakan kurir' ?></p><?php endif; ?>
<?php if (!empty($row['nomor_resi'])): ?><p><strong>Nomor resi pelanggan:</strong> <?= admin_rma_h($row['nomor_resi']) ?></p><?php endif; ?>
<?php if (!empty($row['instruksi_pengembalian'])): ?><div class="rma-meta"><strong>Instruksi yang dikirim ke pelanggan:</strong>
<?= admin_rma_h($row['instruksi_pengembalian']) ?></div><?php endif; ?>
<?php if (!empty($row['barang_diterima_pada'])): ?><p><strong>Barang diterima:</strong> <?= admin_rma_h(date('d/m/Y H:i', strtotime($row['barang_diterima_pada']))) ?></p><?php endif; ?>

<form method="post">
<input type="hidden" name="csrf_rma_admin" value="<?= admin_rma_h($_SESSION['csrf_rma_admin']) ?>">
<input type="hidden" name="id_retur" value="<?= (int) $row['id_retur'] ?>">
<label class="rma-field">Perbarui status</label>
<select name="status">
<?php
$currentStatus = (string) $row['status'];
$nextStatuses = [
    'Menunggu Review' => ['Disetujui', 'Ditolak'],
    'Disetujui' => [],
    'Menunggu Instruksi Admin' => ['Menunggu Pengembalian'],
    'Menunggu Pengembalian' => ['Barang Diterima'],
    'Barang Dalam Perjalanan' => ['Barang Diterima'],
    'Barang Diterima' => ['Sedang Diproses', 'Selesai'],
    'Sedang Diproses' => ['Selesai'],
    'Ditolak' => [],
    'Selesai' => []
];
$options = array_merge([$currentStatus], $nextStatuses[$currentStatus] ?? []);
foreach ($options as $option): ?>
<option value="<?= admin_rma_h($option) ?>"><?= admin_rma_h($option) ?></option>
<?php endforeach; ?>
</select>
<label class="rma-field">Instruksi pengembalian untuk pelanggan</label>
<textarea name="instruksi_pengembalian" placeholder="Isi setelah pelanggan memilih metode. Contoh: alamat toko, nama penerima, jam layanan, atau petunjuk pengiriman."><?= admin_rma_h($row['instruksi_pengembalian'] ?? '') ?></textarea>
<p class="rma-help">Saat mengubah status menjadi “Menunggu Pengembalian”, instruksi wajib diisi. Pelanggan baru boleh mengirim/menyerahkan barang setelah instruksi tersedia.</p>
<label class="rma-field">Catatan admin / alasan keputusan</label>
<textarea name="catatan_admin" placeholder="Alasan penolakan, hasil pemeriksaan, atau informasi tambahan."><?= admin_rma_h($row['catatan_admin'] ?? '') ?></textarea>
<?php if (in_array($currentStatus, ['Barang Diterima', 'Sedang Diproses'], true)): ?>
<label><input type="checkbox" name="tambahkan_stok" value="1"> Barang layak dijual kembali; tambahkan jumlah retur ke stok saat status diselesaikan.</label>
<?php endif; ?>
<br><button class="rma-btn" type="submit">Simpan Perubahan</button>
</form>
</section>
<?php endforeach; ?>
</div></section>
</main>
</div>
<script src="../assets/js/admin.js"></script>
</body>
</html>
