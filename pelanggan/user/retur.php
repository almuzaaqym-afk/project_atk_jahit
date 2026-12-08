<?php
// Pusat retur pelanggan: metode pengembalian baru dipilih setelah pengajuan disetujui admin.
date_default_timezone_set('Asia/Jakarta');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/koneksi.php';
if (!isset($_SESSION['id_pelanggan'])) {
    header('Location: ../login.php');
    exit;
}

$uid = (int) $_SESSION['id_pelanggan'];
$msg = '';
$isError = false;
if (empty($_SESSION['csrf_retur'])) $_SESSION['csrf_retur'] = bin2hex(random_bytes(24));

function rma_h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_retur'], (string) ($_POST['csrf_retur'] ?? ''))) {
        $msg = 'Sesi formulir tidak valid. Muat ulang halaman.';
        $isError = true;
    } else {
        $action = (string) ($_POST['aksi_retur'] ?? 'ajukan');
        $requestId = (int) ($_POST['id_retur'] ?? 0);

        if ($action === 'pilih_metode') {
            $method = (string) ($_POST['metode_pengembalian'] ?? '');
            if (!in_array($method, ['Toko', 'Kurir'], true) || $requestId < 1) {
                $msg = 'Pilihan metode pengembalian tidak valid.';
                $isError = true;
            } else {
                $st = mysqli_prepare($conn, "UPDATE pengajuan_retur SET metode_pengembalian=?, status='Menunggu Instruksi Admin', metode_dipilih_pada=NOW() WHERE id_retur=? AND id_pelanggan=? AND status='Disetujui' AND (metode_pengembalian IS NULL OR metode_pengembalian='')");
                if (!$st) {
                    $msg = 'Fitur retur belum siap. Jalankan migrasi RMA terlebih dahulu.';
                    $isError = true;
                } else {
                    mysqli_stmt_bind_param($st, 'sii', $method, $requestId, $uid);
                    mysqli_stmt_execute($st);
                    $changed = mysqli_stmt_affected_rows($st);
                    mysqli_stmt_close($st);
                    if ($changed > 0) $msg = 'Metode pengembalian tersimpan. Silakan menunggu instruksi dari admin.';
                    else { $msg = 'Pengajuan belum disetujui atau metode sudah pernah dipilih.'; $isError = true; }
                }
            }
        } elseif ($action === 'kirim_resi') {
            $receipt = trim((string) ($_POST['nomor_resi'] ?? ''));
            if ($requestId < 1 || $receipt === '' || strlen($receipt) > 100) {
                $msg = 'Masukkan nomor resi yang valid (maksimal 100 karakter).';
                $isError = true;
            } else {
                $st = mysqli_prepare($conn, "UPDATE pengajuan_retur SET nomor_resi=?, nomor_resi_dikirim_pada=NOW(), status='Barang Dalam Perjalanan' WHERE id_retur=? AND id_pelanggan=? AND status='Menunggu Pengembalian' AND metode_pengembalian='Kurir' AND instruksi_pengembalian IS NOT NULL AND instruksi_pengembalian<>''");
                if (!$st) {
                    $msg = 'Fitur nomor resi belum siap. Jalankan migrasi RMA terlebih dahulu.';
                    $isError = true;
                } else {
                    mysqli_stmt_bind_param($st, 'sii', $receipt, $requestId, $uid);
                    mysqli_stmt_execute($st);
                    $changed = mysqli_stmt_affected_rows($st);
                    mysqli_stmt_close($st);
                    if ($changed > 0) $msg = 'Nomor resi berhasil dikirim. Admin akan mengonfirmasi setelah barang diterima.';
                    else { $msg = 'Nomor resi belum dapat dikirim. Pastikan instruksi admin sudah tersedia.'; $isError = true; }
                }
            }
        } elseif ($action === 'ajukan') {
            $detailId = (int) ($_POST['id_detail_pesanan'] ?? 0);
            $qty = max(1, (int) ($_POST['jumlah'] ?? 1));
            $reason = trim((string) ($_POST['alasan'] ?? ''));
            $note = trim((string) ($_POST['keterangan'] ?? ''));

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
                    // Jumlah pada pengajuan yang tidak ditolak tetap dihitung agar tidak melebihi pembelian.
                    $stUsed = mysqli_prepare($conn, "SELECT COALESCE(SUM(rd.jumlah),0) AS sudah_diajukan FROM pengajuan_retur_detail rd JOIN pengajuan_retur r ON r.id_retur=rd.id_retur WHERE rd.id_detail_pesanan=? AND r.status<>'Ditolak'");
                    if (!$stUsed) {
                        $msg = 'Tidak dapat memeriksa pengajuan retur sebelumnya.';
                        $isError = true;
                    } else {
                        mysqli_stmt_bind_param($stUsed, 'i', $detailId);
                        mysqli_stmt_execute($stUsed);
                        $usedRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stUsed));
                        mysqli_stmt_close($stUsed);
                        $already = (int) ($usedRow['sudah_diajukan'] ?? 0);

                        if ($qty > ((int) $item['jumlah'] - $already)) {
                            $msg = 'Jumlah yang diajukan melebihi sisa item yang belum pernah diretur.';
                            $isError = true;
                        } else {
                            $photoName = null;
                            $upload = $_FILES['foto_bukti'] ?? null;
                            if (is_array($upload) && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                                if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                                    $msg = 'Foto bukti gagal diunggah. Coba pilih ulang file.';
                                    $isError = true;
                                } elseif ((int)($upload['size'] ?? 0) > 2 * 1024 * 1024) {
                                    $msg = 'Ukuran foto bukti maksimal 2 MB.';
                                    $isError = true;
                                } else {
                                    $tmp = (string)($upload['tmp_name'] ?? '');
                                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                                    $mime = $tmp !== '' ? $finfo->file($tmp) : false;
                                    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                                    if (!$mime || !isset($extensions[$mime]) || !is_uploaded_file($tmp)) {
                                        $msg = 'Format foto harus JPG, PNG, atau WEBP.';
                                        $isError = true;
                                    } else {
                                        $uploadDir = __DIR__ . '/../../uploads/retur';
                                        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                                            $msg = 'Folder penyimpanan foto retur belum tersedia.';
                                            $isError = true;
                                        } else {
                                            $photoName = 'retur_' . bin2hex(random_bytes(12)) . '.' . $extensions[$mime];
                                            if (!move_uploaded_file($tmp, $uploadDir . '/' . $photoName)) {
                                                $photoName = null;
                                                $msg = 'Foto bukti tidak dapat disimpan.';
                                                $isError = true;
                                            }
                                        }
                                    }
                                }
                            }
                            if (!$isError) {
                            mysqli_begin_transaction($conn);
                            try {
                                $st = mysqli_prepare($conn, 'INSERT INTO pengajuan_retur(id_pesanan,id_pelanggan,alasan,keterangan,foto_bukti) VALUES(?,?,?,?,?)');
                                if (!$st) throw new Exception('Gagal menyiapkan pengajuan retur. Pastikan migrasi foto bukti sudah dijalankan.');
                                mysqli_stmt_bind_param($st, 'iisss', $item['id_pesanan'], $uid, $reason, $note, $photoName);
                                if (!mysqli_stmt_execute($st)) throw new Exception('Gagal menyimpan pengajuan retur.');
                                $returId = mysqli_insert_id($conn);
                                mysqli_stmt_close($st);

                                $st = mysqli_prepare($conn, 'INSERT INTO pengajuan_retur_detail(id_retur,id_detail_pesanan,jumlah,alasan_item) VALUES(?,?,?,?)');
                                if (!$st) throw new Exception('Gagal menyiapkan detail pengajuan retur.');
                                mysqli_stmt_bind_param($st, 'iiis', $returId, $detailId, $qty, $reason);
                                if (!mysqli_stmt_execute($st)) throw new Exception('Gagal menyimpan detail retur.');
                                mysqli_stmt_close($st);
                                mysqli_commit($conn);
                                $msg = 'Pengajuan retur berhasil dikirim. Metode pengembalian baru dapat dipilih setelah admin menyetujuinya.';
                            } catch (Throwable $e) {
                                mysqli_rollback($conn);
                                if ($photoName) { $storedPhoto = __DIR__ . '/../../uploads/retur/' . basename($photoName); if (is_file($storedPhoto)) @unlink($storedPhoto); }
                                $msg = $e->getMessage();
                                $isError = true;
                            }
                            }
                        }
                    }
                }
            }
        } else {
            $msg = 'Aksi retur tidak dikenali.';
            $isError = true;
        }
    }
}

$items = [];
$st = mysqli_prepare($conn, "SELECT dp.id_detail,dp.jumlah,dp.nama_varian,p.nomor_pesanan,pr.nama_produk FROM detail_pesanan dp JOIN pesanan p ON p.id_pesanan=dp.id_pesanan JOIN produk pr ON pr.id_produk=dp.id_produk WHERE p.id_pelanggan=? AND p.status_pesanan='Selesai' ORDER BY p.tanggal_pesanan DESC,dp.id_detail DESC");
if ($st) {
    mysqli_stmt_bind_param($st, 'i', $uid);
    mysqli_stmt_execute($st);
    $rs = mysqli_stmt_get_result($st);
    while ($row = mysqli_fetch_assoc($rs)) $items[] = $row;
    mysqli_stmt_close($st);
}

$requests = [];
$st = mysqli_prepare($conn, "SELECT r.id_retur,r.alasan,r.keterangan,r.status,r.catatan_admin,r.metode_pengembalian,r.instruksi_pengembalian,r.nomor_resi,r.foto_bukti,r.dibuat_pada,p.nomor_pesanan,rd.jumlah,pr.nama_produk,dp.nama_varian FROM pengajuan_retur r JOIN pesanan p ON p.id_pesanan=r.id_pesanan LEFT JOIN pengajuan_retur_detail rd ON rd.id_retur=r.id_retur LEFT JOIN detail_pesanan dp ON dp.id_detail=rd.id_detail_pesanan LEFT JOIN produk pr ON pr.id_produk=dp.id_produk WHERE r.id_pelanggan=? ORDER BY r.dibuat_pada DESC,r.id_retur DESC");
if ($st) {
    mysqli_stmt_bind_param($st, 'i', $uid);
    mysqli_stmt_execute($st);
    $rs = mysqli_stmt_get_result($st);
    while ($row = mysqli_fetch_assoc($rs)) $requests[] = $row;
    mysqli_stmt_close($st);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pengajuan Retur - Ranita Jaya</title>
<link rel="stylesheet" href="/project_atk_jahit/pelanggan/assets/css/pelanggan.css">
<style>
.retur-wrap{max-width:980px;margin:34px auto;padding:18px;color:#243b53}.retur-hero{background:linear-gradient(135deg,#102a43,#24556a);color:#fff;border-radius:18px;padding:28px;margin-bottom:20px}.retur-hero h1{margin:0 0 10px;font-size:clamp(24px,4vw,32px)}.retur-hero p{margin:0;color:#e3edf3;line-height:1.7;max-width:760px}.retur-card{background:#fff;border:1px solid #e3eaf0;border-radius:16px;padding:clamp(18px,3vw,26px);margin:16px 0;box-shadow:0 7px 22px rgba(16,42,67,.045)}.retur-card h2{margin:0 0 14px;color:#102a43}.retur-card label{display:block;font-size:13px;font-weight:700;color:#486581;margin:13px 0 6px}.retur-card input:not([type=radio]):not([type=checkbox]),.retur-card select,.retur-card textarea{display:block;width:100%;padding:12px 13px;margin:7px 0 14px;box-sizing:border-box;border:1px solid #d5dee7;border-radius:9px;background:#fff;font:inherit;color:#243b53;min-width:0}.retur-card textarea{resize:vertical;line-height:1.65}.retur-card input[type=file]{width:100%;margin:8px 0 14px}.retur-btn{background:#102a43;color:#fff;border:0;padding:12px 18px;border-radius:9px;cursor:pointer;font-weight:700;min-height:44px}.retur-btn:hover{background:#1f506b}.retur-msg{padding:13px 15px;border-radius:10px;margin:14px 0;background:<?= $isError ? '#fff0f0' : '#eef8f2' ?>;color:<?= $isError ? '#a12d2d' : '#276749' ?>}.retur-request{border:1px solid #e2eaf0;border-radius:13px;padding:18px;margin:15px 0;background:#fcfdfe}.retur-request h3{margin:0 0 12px;color:#102a43;font-size:17px;overflow-wrap:anywhere}.retur-info{background:#f2f6f8;border:1px solid #e1eaf0;padding:14px;border-radius:10px;margin:13px 0;white-space:pre-wrap;line-height:1.65;overflow-wrap:anywhere}.retur-status{display:inline-flex;font-weight:700;color:#245d43;background:#eaf5ee;border-radius:20px;padding:6px 11px;font-size:12px}.retur-muted{color:#75889a;font-size:13px}.retur-choice{display:flex;gap:18px;flex-wrap:wrap;margin:10px 0 16px}.retur-choice label{display:flex;align-items:center;gap:8px;font-weight:600;margin:0}.retur-choice input{width:auto;margin:0}.retur-photo{display:block;max-width:220px;max-height:190px;object-fit:contain;border:1px solid #e3eaf0;border-radius:10px;margin:12px 0}.retur-help{font-size:12px;color:#75889a;margin-top:-8px;margin-bottom:14px}.retur-timeline{list-style:none;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;padding:0;margin:15px 0 18px}.retur-timeline li{font-size:11px;line-height:1.5;color:#94a3b2;display:flex;align-items:flex-start;gap:7px;min-width:0}.retur-timeline li span{flex:0 0 10px;width:10px;height:10px;border-radius:50%;background:#d6dee6;margin-top:3px}.retur-timeline li.done{color:#245d43;font-weight:700}.retur-timeline li.done span{background:#2f855a;box-shadow:0 0 0 3px #e6f4eb}@media(max-width:640px){.retur-wrap{margin:18px auto;padding:12px}.retur-hero{padding:22px}.retur-card{padding:17px}.retur-choice{display:grid;gap:12px}.retur-timeline{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
</head>
<body>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>
<main class="retur-wrap">
<section class="retur-hero">
<h1>Pusat Retur & Penukaran</h1>
<p>Ajukan pengembalian produk dengan langkah yang jelas. Admin akan memeriksa permohonan terlebih dahulu; metode dan instruksi pengembalian baru tersedia setelah pengajuan disetujui.</p>
</section>
<section class="retur-card">
<h2>Formulir Pengajuan</h2>
<?php if ($msg !== ''): ?><p class="retur-msg"><?= rma_h($msg) ?></p><?php endif; ?>
<?php if (!$items): ?><p>Belum ada item dari pesanan selesai yang dapat diajukan.</p><?php else: ?>
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf_retur" value="<?= rma_h($_SESSION['csrf_retur']) ?>"><input type="hidden" name="aksi_retur" value="ajukan">
<label>Produk dari pesanan selesai</label>
<select name="id_detail_pesanan" required><option value="">Pilih item pesanan</option><?php foreach ($items as $it): ?><option value="<?= (int) $it['id_detail'] ?>"><?= rma_h($it['nomor_pesanan'] . ' — ' . $it['nama_produk'] . ($it['nama_varian'] ? ' (' . $it['nama_varian'] . ')' : '')) ?> (dibeli <?= (int) $it['jumlah'] ?>)</option><?php endforeach; ?></select>
<label>Jumlah yang diajukan</label><input type="number" name="jumlah" min="1" value="1" required>
<label>Alasan</label><select name="alasan" required><option value="">Pilih alasan</option><option>Produk rusak</option><option>Produk tidak sesuai pesanan</option><option>Produk kurang / salah jumlah</option><option>Alasan lainnya</option></select>
<label>Keterangan tambahan</label><textarea name="keterangan" rows="4" maxlength="2000" placeholder="Jelaskan kondisi produk dan permintaan Anda"></textarea>
<label>Foto bukti (opsional)</label><input type="file" name="foto_bukti" accept="image/jpeg,image/png,image/webp"><p class="retur-help">Format JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
<button class="retur-btn" type="submit">Kirim Pengajuan</button>
</form>
<?php endif; ?>
</section>

<section class="retur-card">
<h2>Riwayat Pengajuan Retur</h2>
<?php if (!$requests): ?><p>Belum ada pengajuan retur.</p><?php else: foreach ($requests as $request): ?>
<article class="retur-request">
<h3><?= rma_h($request['nomor_pesanan']) ?> — <?= rma_h($request['nama_produk'] ?? 'Item pesanan') ?><?= !empty($request['nama_varian']) ? ' (' . rma_h($request['nama_varian']) . ')' : '' ?></h3>
<p class="retur-status">Status: <?= rma_h($request['status']) ?></p>
<p>Jumlah: <?= (int) $request['jumlah'] ?> · Alasan: <?= rma_h($request['alasan']) ?></p>
<p class="retur-muted">Diajukan pada <?= rma_h(date('d/m/Y H:i', strtotime($request['dibuat_pada']))) ?></p>
<?php if ($request['status'] !== 'Ditolak'): ?>
<?php
$returStages = ['Menunggu Review','Disetujui','Menunggu Pengembalian','Barang Dalam Perjalanan','Barang Diterima','Selesai'];
$returState = (string)$request['status'];
$returProgress = $returState === 'Menunggu Instruksi Admin' ? 1 : (array_search($returState, $returStages, true) ?: 0);
if ($returState === 'Barang Dalam Perjalanan') $returProgress = 3;
?>
<ol class="retur-timeline">
<?php foreach (['Pengajuan dikirim','Disetujui admin','Instruksi pengembalian tersedia','Barang dikembalikan','Barang diterima admin','Retur selesai'] as $stepIndex => $stepLabel): ?>
<li class="<?=$stepIndex <= $returProgress ? 'done' : ''?>"><span></span><?=rma_h($stepLabel)?></li>
<?php endforeach; ?>
</ol>
<?php else: ?><div class="retur-info">Pengajuan ditolak oleh admin. Periksa catatan admin untuk mengetahui alasannya.</div><?php endif; ?>
<?php if (!empty($request['keterangan'])): ?><p><?= nl2br(rma_h($request['keterangan'])) ?></p><?php endif; ?>
<?php if (!empty($request['foto_bukti'])): ?><img class="retur-photo" src="/project_atk_jahit/uploads/retur/<?=rawurlencode(basename($request['foto_bukti']))?>" alt="Foto bukti retur" loading="lazy"><?php endif; ?>

<?php if ($request['status'] === 'Disetujui' && empty($request['metode_pengembalian'])): ?>
<div class="retur-info">Pengajuan Anda disetujui. Silakan pilih cara mengembalikan barang. Setelah pilihan dikirim, admin akan memberikan instruksi pengembalian.</div>
<form method="post">
<input type="hidden" name="csrf_retur" value="<?= rma_h($_SESSION['csrf_retur']) ?>"><input type="hidden" name="aksi_retur" value="pilih_metode"><input type="hidden" name="id_retur" value="<?= (int) $request['id_retur'] ?>">
<div class="retur-choice"><label><input type="radio" name="metode_pengembalian" value="Toko" required> Datang langsung ke toko</label><label><input type="radio" name="metode_pengembalian" value="Kurir" required> Menggunakan kurir</label></div>
<button class="retur-btn" type="submit">Kirim Pilihan Metode</button>
</form>
<?php elseif (!empty($request['metode_pengembalian'])): ?>
<p><strong>Metode pengembalian:</strong> <?= $request['metode_pengembalian'] === 'Toko' ? 'Datang langsung ke toko' : 'Menggunakan kurir' ?></p>
<?php endif; ?>

<?php if ($request['status'] === 'Menunggu Instruksi Admin'): ?>
<div class="retur-info">Pilihan metode sudah diterima. Mohon tunggu instruksi pengembalian dari admin. Jangan mengirim atau menyerahkan barang sebelum instruksi tersedia.</div>
<?php endif; ?>

<?php if (!empty($request['instruksi_pengembalian'])): ?>
<div class="retur-info"><strong>Instruksi pengembalian dari admin:</strong>
<?= rma_h($request['instruksi_pengembalian']) ?></div>
<?php endif; ?>

<?php if ($request['status'] === 'Menunggu Pengembalian' && $request['metode_pengembalian'] === 'Kurir' && !empty($request['instruksi_pengembalian'])): ?>
<form method="post">
<input type="hidden" name="csrf_retur" value="<?= rma_h($_SESSION['csrf_retur']) ?>"><input type="hidden" name="aksi_retur" value="kirim_resi"><input type="hidden" name="id_retur" value="<?= (int) $request['id_retur'] ?>">
<label>Nomor resi pengiriman barang retur</label><input type="text" name="nomor_resi" maxlength="100" required placeholder="Masukkan nomor resi dari ekspedisi">
<button class="retur-btn" type="submit">Kirim Nomor Resi</button>
</form>
<?php elseif (!empty($request['nomor_resi'])): ?>
<p><strong>Nomor resi retur:</strong> <?= rma_h($request['nomor_resi']) ?></p>
<?php endif; ?>

<?php if ($request['status'] === 'Menunggu Pengembalian' && $request['metode_pengembalian'] === 'Toko'): ?>
<div class="retur-info">Silakan serahkan barang ke toko sesuai instruksi admin. Admin akan memperbarui status setelah barang diterima.</div>
<?php endif; ?>

<?php if (!empty($request['catatan_admin'])): ?><p><strong>Catatan admin:</strong> <?= nl2br(rma_h($request['catatan_admin'])) ?></p><?php endif; ?>
</article>
<?php endforeach; endif; ?>
</section>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
