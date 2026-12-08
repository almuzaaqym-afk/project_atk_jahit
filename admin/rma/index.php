<?php
require_once __DIR__ . '/../includes/hak_akses.php';
require_once __DIR__ . '/../../config/koneksi.php';
if (!isset($_SESSION['id_admin'])) { header('Location: ../login.php'); exit; }
cekAkses('pesanan');
if (empty($_SESSION['csrf_rma_admin'])) $_SESSION['csrf_rma_admin'] = bin2hex(random_bytes(24));
$csrf = $_SESSION['csrf_rma_admin'];
$msg = '';
$err = '';

function rma_admin_h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string)($_POST['csrf_rma_admin'] ?? ''))) {
        $err = 'Sesi formulir tidak valid. Muat ulang halaman.';
    } else {
        $id = (int)($_POST['id_retur'] ?? 0);
        $action = (string)($_POST['aksi'] ?? '');
        $note = trim((string)($_POST['catatan_admin'] ?? ''));
        if ($id <= 0) {
            $err = 'Pengajuan retur tidak valid.';
        } else {
            mysqli_begin_transaction($conn);
            try {
                $st = mysqli_prepare($conn, 'SELECT status,metode_pengembalian,instruksi_pengembalian FROM pengajuan_retur WHERE id_retur=? FOR UPDATE');
                if (!$st) throw new Exception('Tidak dapat membaca pengajuan retur. Pastikan migrasi RMA sudah dijalankan.');
                mysqli_stmt_bind_param($st, 'i', $id);
                mysqli_stmt_execute($st);
                $current = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
                mysqli_stmt_close($st);
                if (!$current) throw new Exception('Pengajuan retur tidak ditemukan.');

                if ($action === 'putusan_awal') {
                    $next = (string)($_POST['status'] ?? '');
                    if ($current['status'] !== 'Menunggu Review' || !in_array($next, ['Disetujui','Ditolak'], true)) {
                        throw new Exception('Keputusan hanya dapat diberikan pada pengajuan yang menunggu pemeriksaan.');
                    }
                    if ($next === 'Ditolak' && $note === '') throw new Exception('Isi alasan penolakan agar pelanggan mengetahui keputusan admin.');
                    $up = mysqli_prepare($conn, 'UPDATE pengajuan_retur SET status=?,catatan_admin=? WHERE id_retur=?');
                    if (!$up) throw new Exception('Tidak dapat menyiapkan keputusan retur.');
                    mysqli_stmt_bind_param($up, 'ssi', $next, $note, $id);
                    if (!mysqli_stmt_execute($up)) throw new Exception('Gagal menyimpan keputusan retur.');
                    mysqli_stmt_close($up);
                    $msg = $next === 'Disetujui' ? 'Pengajuan disetujui. Pelanggan sekarang dapat memilih metode pengembalian.' : 'Pengajuan ditolak dan alasan penolakan disimpan.';
                } elseif ($action === 'kirim_instruksi') {
                    $instructions = trim((string)($_POST['instruksi_pengembalian'] ?? ''));
                    if ($current['status'] !== 'Menunggu Instruksi Admin' || !in_array($current['metode_pengembalian'], ['Toko','Kurir'], true)) {
                        throw new Exception('Instruksi hanya dapat dikirim setelah pelanggan memilih metode pengembalian.');
                    }
                    if (mb_strlen($instructions) < 10) throw new Exception('Instruksi pengembalian minimal 10 karakter.');
                    $up = mysqli_prepare($conn, "UPDATE pengajuan_retur SET instruksi_pengembalian=?,catatan_admin=?,status='Menunggu Pengembalian' WHERE id_retur=?");
                    if (!$up) throw new Exception('Tidak dapat menyiapkan instruksi pengembalian.');
                    mysqli_stmt_bind_param($up, 'ssi', $instructions, $note, $id);
                    if (!mysqli_stmt_execute($up)) throw new Exception('Gagal menyimpan instruksi pengembalian.');
                    mysqli_stmt_close($up);
                    $msg = 'Instruksi pengembalian dikirim. Pelanggan dapat melihat petunjuk tersebut dari akun mereka.';
                } elseif ($action === 'konfirmasi_diterima') {
                    $validToko = $current['status'] === 'Menunggu Pengembalian' && $current['metode_pengembalian'] === 'Toko';
                    $validKurir = $current['status'] === 'Barang Dalam Perjalanan' && $current['metode_pengembalian'] === 'Kurir';
                    if (!$validToko && !$validKurir) throw new Exception('Barang belum berada pada tahap yang dapat dikonfirmasi diterima.');
                    $up = mysqli_prepare($conn, "UPDATE pengajuan_retur SET status='Barang Diterima',barang_diterima_pada=NOW(),catatan_admin=? WHERE id_retur=?");
                    if (!$up) throw new Exception('Tidak dapat menyiapkan konfirmasi penerimaan.');
                    mysqli_stmt_bind_param($up, 'si', $note, $id);
                    if (!mysqli_stmt_execute($up)) throw new Exception('Gagal mengonfirmasi barang diterima.');
                    mysqli_stmt_close($up);
                    $msg = 'Barang retur ditandai sudah diterima. Periksa kondisi barang sebelum menyelesaikan retur.';
                } elseif ($action === 'selesaikan') {
                    if ($current['status'] !== 'Barang Diterima') throw new Exception('Retur hanya dapat diselesaikan setelah barang diterima dan diperiksa.');
                    $restock = isset($_POST['kembalikan_stok']) && $_POST['kembalikan_stok'] === '1';
                    if ($restock) {
                        $st = mysqli_prepare($conn, 'SELECT rd.id_detail_pesanan,rd.jumlah,rd.stok_dikembalikan,dp.id_produk,dp.id_varian FROM pengajuan_retur_detail rd JOIN detail_pesanan dp ON dp.id_detail=rd.id_detail_pesanan WHERE rd.id_retur=? FOR UPDATE');
                        if (!$st) throw new Exception('Tidak dapat membaca detail barang retur.');
                        mysqli_stmt_bind_param($st, 'i', $id);
                        mysqli_stmt_execute($st);
                        $rs = mysqli_stmt_get_result($st);
                        $syncProducts = [];
                        $found = false;
                        while ($item = mysqli_fetch_assoc($rs)) {
                            $found = true;
                            if ((int)$item['stok_dikembalikan'] === 1) continue;
                            $productId = (int)$item['id_produk'];
                            $variantId = (int)($item['id_varian'] ?? 0);
                            $quantity = (int)$item['jumlah'];
                            if ($variantId > 0) {
                                $updateStock = mysqli_prepare($conn, 'UPDATE produk_varian SET stok=stok+? WHERE id_varian=?');
                                if (!$updateStock) throw new Exception('Tidak dapat menyiapkan pengembalian stok varian.');
                                mysqli_stmt_bind_param($updateStock, 'ii', $quantity, $variantId);
                                if (!mysqli_stmt_execute($updateStock)) throw new Exception('Gagal mengembalikan stok varian.');
                                mysqli_stmt_close($updateStock);
                                $syncProducts[$productId] = true;
                            } else {
                                $updateStock = mysqli_prepare($conn, 'UPDATE produk SET stok=stok+? WHERE id_produk=?');
                                if (!$updateStock) throw new Exception('Tidak dapat menyiapkan pengembalian stok produk.');
                                mysqli_stmt_bind_param($updateStock, 'ii', $quantity, $productId);
                                if (!mysqli_stmt_execute($updateStock)) throw new Exception('Gagal mengembalikan stok produk.');
                                mysqli_stmt_close($updateStock);
                            }
                            $mark = mysqli_prepare($conn, 'UPDATE pengajuan_retur_detail SET stok_dikembalikan=1 WHERE id_retur=? AND id_detail_pesanan=? AND stok_dikembalikan=0');
                            if (!$mark) throw new Exception('Tidak dapat menandai stok retur.');
                            mysqli_stmt_bind_param($mark, 'ii', $id, $item['id_detail_pesanan']);
                            if (!mysqli_stmt_execute($mark)) throw new Exception('Gagal menandai stok retur.');
                            mysqli_stmt_close($mark);
                        }
                        mysqli_stmt_close($st);
                        if (!$found) throw new Exception('Detail item retur tidak ditemukan.');
                        foreach (array_keys($syncProducts) as $productId) {
                            $sync = mysqli_prepare($conn, "UPDATE produk SET stok=(SELECT COALESCE(SUM(stok),0) FROM produk_varian WHERE id_produk=? AND status='Aktif'),stok_minimum=(SELECT COALESCE(SUM(stok_minimum),0) FROM produk_varian WHERE id_produk=? AND status='Aktif') WHERE id_produk=?");
                            if (!$sync) throw new Exception('Tidak dapat menyinkronkan stok induk.');
                            mysqli_stmt_bind_param($sync, 'iii', $productId, $productId, $productId);
                            if (!mysqli_stmt_execute($sync)) throw new Exception('Gagal menyinkronkan stok induk.');
                            mysqli_stmt_close($sync);
                        }
                    }
                    $up = mysqli_prepare($conn, "UPDATE pengajuan_retur SET status='Selesai',catatan_admin=? WHERE id_retur=?");
                    if (!$up) throw new Exception('Tidak dapat menyiapkan penyelesaian retur.');
                    mysqli_stmt_bind_param($up, 'si', $note, $id);
                    if (!mysqli_stmt_execute($up)) throw new Exception('Gagal menyelesaikan retur.');
                    mysqli_stmt_close($up);
                    $msg = $restock ? 'Retur selesai dan stok barang layak jual telah dikembalikan.' : 'Retur selesai. Stok tidak diubah karena barang tidak dipilih untuk masuk kembali ke stok.';
                } else {
                    throw new Exception('Aksi tidak dikenali.');
                }
                mysqli_commit($conn);
            } catch (Throwable $e) {
                mysqli_rollback($conn);
                $msg = '';
                $err = $e->getMessage();
            }
        }
    }
}

$rows = [];
$q = mysqli_query($conn, "SELECT r.*,p.nomor_pesanan,pl.nama AS nama_pelanggan FROM pengajuan_retur r JOIN pesanan p ON p.id_pesanan=r.id_pesanan JOIN pelanggan pl ON pl.id_pelanggan=r.id_pelanggan ORDER BY FIELD(r.status,'Menunggu Review','Menunggu Instruksi Admin','Menunggu Pengembalian','Barang Dalam Perjalanan','Barang Diterima','Disetujui','Ditolak','Selesai'),r.dibuat_pada DESC");
if ($q) while ($row = mysqli_fetch_assoc($q)) $rows[] = $row;
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manajemen Retur & Penukaran</title>
<link rel="stylesheet" href="../assets/css/admin.css">
<style>
.rma-wrap{max-width:1200px;padding:24px}.rma-intro{color:#65788a;line-height:1.7;max-width:820px}.rma-alert{padding:13px 16px;border-radius:10px;margin:14px 0;background:#edf8f1;color:#24633f}.rma-alert.error{background:#fff1f0;color:#a12d2d}.rma-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin-top:20px}.rma-card{background:#fff;border:1px solid #e3eaf0;border-radius:15px;padding:19px;box-shadow:0 6px 20px rgba(16,42,67,.045);min-width:0}.rma-card h2{font-size:17px;color:#102a43;margin:0 0 8px;overflow-wrap:anywhere}.rma-meta{font-size:12px;color:#8293a2;margin-bottom:13px}.rma-status{display:inline-flex;padding:6px 10px;border-radius:20px;background:#edf3f8;color:#355b78;font-size:12px;font-weight:700}.rma-copy{color:#526779;line-height:1.65;font-size:13px;overflow-wrap:anywhere}.rma-product{margin:12px 0;padding:12px;border-radius:10px;background:#f6f8fa;color:#334e68;font-size:13px;line-height:1.6}.rma-proof{display:block;max-width:100%;max-height:230px;object-fit:contain;border:1px solid #e3eaf0;border-radius:10px;margin:12px 0;background:#f6f8fa}.rma-form{border-top:1px solid #edf0f3;margin-top:15px;padding-top:14px}.rma-form label{display:block;font-size:12px;font-weight:700;color:#486581;margin:10px 0 5px}.rma-form input:not([type=checkbox]),.rma-form textarea{width:100%;box-sizing:border-box;border:1px solid #d5dee7;border-radius:8px;padding:10px;font:inherit}.rma-form textarea{min-height:95px;resize:vertical}.rma-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}.rma-btn{border:0;border-radius:8px;padding:10px 14px;background:#102a43;color:#fff;font-weight:700;cursor:pointer}.rma-btn.secondary{background:#eaf0f5;color:#243b53}.rma-empty{padding:25px;border-radius:12px;background:#f6f8fa;color:#627d98}.rma-check{display:flex!important;align-items:center;gap:8px}.rma-check input{width:auto}.rma-instruction{background:#f2f6f8;border-left:3px solid #c7a56a;border-radius:8px;padding:12px;color:#486581;white-space:pre-wrap;line-height:1.6;overflow-wrap:anywhere}
@media(max-width:900px){.rma-list{grid-template-columns:1fr}.rma-wrap{padding:16px}}
</style>
</head>
<body>
<div class="admin-layout">
<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
<main class="admin-main">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<section class="admin-content"><div class="rma-wrap">
<h1>Retur & Penukaran</h1>
<p class="rma-intro">Periksa bukti pengajuan, berikan keputusan, kirim instruksi pengembalian setelah pelanggan memilih metode, lalu konfirmasi penerimaan barang sebelum retur diselesaikan.</p>
<?php if ($msg): ?><div class="rma-alert"><?=rma_admin_h($msg)?></div><?php endif; ?>
<?php if ($err): ?><div class="rma-alert error"><?=rma_admin_h($err)?></div><?php endif; ?>
<?php if (!$rows): ?><div class="rma-empty">Belum ada pengajuan retur dari pelanggan.</div><?php else: ?>
<div class="rma-list">
<?php foreach ($rows as $row): ?>
<?php
$items = [];
$detail = mysqli_prepare($conn, 'SELECT pr.nama_produk,dp.nama_varian,rd.jumlah,rd.stok_dikembalikan FROM pengajuan_retur_detail rd JOIN detail_pesanan dp ON dp.id_detail=rd.id_detail_pesanan JOIN produk pr ON pr.id_produk=dp.id_produk WHERE rd.id_retur=?');
if ($detail) { mysqli_stmt_bind_param($detail, 'i', $row['id_retur']); mysqli_stmt_execute($detail); $result = mysqli_stmt_get_result($detail); while ($item = mysqli_fetch_assoc($result)) $items[] = $item; mysqli_stmt_close($detail); }
?>
<article class="rma-card">
<div style="display:flex;justify-content:space-between;gap:10px;align-items:flex-start;flex-wrap:wrap"><h2><?=rma_admin_h($row['nomor_pesanan'])?></h2><span class="rma-status"><?=rma_admin_h($row['status'])?></span></div>
<div class="rma-meta">Pelanggan: <?=rma_admin_h($row['nama_pelanggan'])?> · <?=rma_admin_h(date('d/m/Y H:i', strtotime($row['dibuat_pada'])))?></div>
<p class="rma-copy"><strong>Alasan:</strong> <?=rma_admin_h($row['alasan'])?></p>
<?php if (!empty($row['keterangan'])): ?><p class="rma-copy"><?=nl2br(rma_admin_h($row['keterangan']))?></p><?php endif; ?>
<?php if (!empty($row['foto_bukti'])): ?><a href="../../uploads/retur/<?=rawurlencode(basename($row['foto_bukti']))?>" target="_blank" rel="noopener"><img class="rma-proof" src="../../uploads/retur/<?=rawurlencode(basename($row['foto_bukti']))?>" alt="Foto bukti retur"></a><?php endif; ?>
<div class="rma-product"><strong>Produk yang diajukan:</strong><br><?php foreach ($items as $item): ?><?=rma_admin_h($item['nama_produk'].(!empty($item['nama_varian'])?' — '.$item['nama_varian']:'').' · '.$item['jumlah'].' item')?><?=!empty($item['stok_dikembalikan'])?' (stok sudah dikembalikan)':''?><br><?php endforeach; ?></div>
<?php if (!empty($row['metode_pengembalian'])): ?><p class="rma-copy"><strong>Metode:</strong> <?=$row['metode_pengembalian']==='Toko'?'Datang langsung ke toko':'Menggunakan kurir'?></p><?php endif; ?>
<?php if (!empty($row['nomor_resi'])): ?><p class="rma-copy"><strong>Nomor resi retur:</strong> <?=rma_admin_h($row['nomor_resi'])?></p><?php endif; ?>
<?php if (!empty($row['instruksi_pengembalian'])): ?><div class="rma-instruction"><strong>Instruksi yang dikirim:</strong><br><?=rma_admin_h($row['instruksi_pengembalian'])?></div><?php endif; ?>
<?php if (!empty($row['catatan_admin'])): ?><p class="rma-copy"><strong>Catatan admin:</strong> <?=nl2br(rma_admin_h($row['catatan_admin']))?></p><?php endif; ?>
<?php if ($row['status'] === 'Menunggu Review'): ?>
<form method="post" class="rma-form"><input type="hidden" name="csrf_rma_admin" value="<?=rma_admin_h($csrf)?>"><input type="hidden" name="id_retur" value="<?=(int)$row['id_retur']?>"><input type="hidden" name="aksi" value="putusan_awal"><label>Catatan keputusan / alasan penolakan</label><textarea name="catatan_admin" placeholder="Jelaskan hasil pemeriksaan agar pelanggan memahami keputusan."></textarea><div class="rma-actions"><button class="rma-btn" name="status" value="Disetujui">Setujui Retur</button><button class="rma-btn secondary" name="status" value="Ditolak">Tolak Retur</button></div></form>
<?php elseif ($row['status'] === 'Menunggu Instruksi Admin'): ?>
<form method="post" class="rma-form"><input type="hidden" name="csrf_rma_admin" value="<?=rma_admin_h($csrf)?>"><input type="hidden" name="id_retur" value="<?=(int)$row['id_retur']?>"><input type="hidden" name="aksi" value="kirim_instruksi"><label>Instruksi pengembalian untuk pelanggan</label><textarea name="instruksi_pengembalian" required minlength="10" placeholder="Contoh: Silakan kirim barang ke alamat toko ... dengan menyertakan nomor retur ..."></textarea><label>Catatan tambahan (opsional)</label><input name="catatan_admin" maxlength="500" placeholder="Catatan untuk pelanggan"><div class="rma-actions"><button class="rma-btn" type="submit">Kirim Instruksi</button></div></form>
<?php elseif (in_array($row['status'], ['Menunggu Pengembalian','Barang Dalam Perjalanan'], true)): ?>
<form method="post" class="rma-form"><input type="hidden" name="csrf_rma_admin" value="<?=rma_admin_h($csrf)?>"><input type="hidden" name="id_retur" value="<?=(int)$row['id_retur']?>"><input type="hidden" name="aksi" value="konfirmasi_diterima"><label>Catatan penerimaan (opsional)</label><input name="catatan_admin" maxlength="500" placeholder="Contoh: Barang diterima, menunggu pemeriksaan fisik"><div class="rma-actions"><button class="rma-btn" type="submit">Konfirmasi Barang Diterima</button></div></form>
<?php elseif ($row['status'] === 'Barang Diterima'): ?>
<form method="post" class="rma-form"><input type="hidden" name="csrf_rma_admin" value="<?=rma_admin_h($csrf)?>"><input type="hidden" name="id_retur" value="<?=(int)$row['id_retur']?>"><input type="hidden" name="aksi" value="selesaikan"><label>Catatan hasil pemeriksaan</label><textarea name="catatan_admin" placeholder="Tuliskan kondisi barang dan hasil penyelesaian."></textarea><label class="rma-check"><input type="checkbox" name="kembalikan_stok" value="1"> Barang layak jual dan boleh dikembalikan ke stok</label><div class="rma-actions"><button class="rma-btn" type="submit">Selesaikan Retur</button></div></form>
<?php else: ?><p class="rma-copy">Tidak ada tindakan lanjutan yang diperlukan untuk status ini.</p><?php endif; ?>
</article>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div></section>
</main>
</div>
<script src="../assets/js/admin.js"></script>
</body>
</html>
