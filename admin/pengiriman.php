<?php
require_once __DIR__ . '/includes/hak_akses.php';
require_once __DIR__ . '/../config/koneksi.php';
if (!isset($_SESSION['id_admin'])) { header('Location: login.php'); exit; }
cekAkses('pengiriman');

if (empty($_SESSION['csrf_pengiriman'])) $_SESSION['csrf_pengiriman'] = bin2hex(random_bytes(24));
$csrf = $_SESSION['csrf_pengiriman'];
$adminId = (int)$_SESSION['id_admin'];
$role = getRoleAdmin();
$isOwner = $role === 'owner';
$msg = '';
$error = '';
function pengiriman_h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'simpan_tarif' && $isOwner) {
            $tarifPost = $_POST['tarif'] ?? [];
            $aktifPost = $_POST['aktif'] ?? [];
            mysqli_begin_transaction($conn);
            try {
                foreach ($tarifPost as $idTarif => $value) {
                    $idTarif = (int)$idTarif;
                    $tarif = max(0, (float)$value);
                    $aktif = (isset($aktifPost[$idTarif]) && $tarif > 0) ? 1 : 0;
                    if ($idTarif < 1) continue;
                    $st = mysqli_prepare($conn, 'UPDATE tarif_pengiriman_kelurahan SET tarif=?,aktif=? WHERE id_tarif=?');
                    if (!$st) throw new RuntimeException('Tidak dapat menyiapkan pembaruan tarif.');
                    mysqli_stmt_bind_param($st, 'dii', $tarif, $aktif, $idTarif);
                    if (!mysqli_stmt_execute($st)) throw new RuntimeException('Gagal menyimpan tarif.');
                    mysqli_stmt_close($st);
                }
                mysqli_commit($conn);
                $msg = 'Tarif pengiriman berhasil disimpan.';
            } catch (Throwable $e) {
                mysqli_rollback($conn);
                $error = $e->getMessage();
            }
        } elseif ($action === 'assign_kurir' && $isOwner) {
            $orderId = (int)($_POST['id_pesanan'] ?? 0);
            $courierId = (int)($_POST['kurir_admin_id'] ?? 0);
            mysqli_begin_transaction($conn);
            try {
                $st = mysqli_prepare($conn, "SELECT id_pesanan,kurir_admin_id,status_pengiriman,status_pesanan FROM pesanan WHERE id_pesanan=? AND metode_pengiriman='Kurir' FOR UPDATE");
                if (!$st) throw new RuntimeException('Tidak dapat membaca pesanan.');
                mysqli_stmt_bind_param($st, 'i', $orderId);
                mysqli_stmt_execute($st);
                $order = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
                mysqli_stmt_close($st);
                if (!$order) throw new RuntimeException('Pesanan kurir tidak ditemukan.');
                if ($order['status_pesanan'] === 'Dibatalkan' || $order['status_pengiriman'] === 'Terkirim') throw new RuntimeException('Pesanan yang sudah dibatalkan atau terkirim tidak dapat ditugaskan ulang.');

                $courierName = '';
                if ($courierId > 0) {
                    $st = mysqli_prepare($conn, "SELECT nama FROM admin WHERE id_admin=? AND LOWER(role)='kurir' LIMIT 1");
                    if (!$st) throw new RuntimeException('Tidak dapat memeriksa akun kurir.');
                    mysqli_stmt_bind_param($st, 'i', $courierId);
                    mysqli_stmt_execute($st);
                    $courier = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
                    mysqli_stmt_close($st);
                    if (!$courier) throw new RuntimeException('Akun kurir tidak ditemukan atau role-nya bukan Kurir.');
                    $courierName = (string)$courier['nama'];
                }

                $oldCourier = (int)($order['kurir_admin_id'] ?? 0);
                $newStatus = $courierId > 0
                    ? (($oldCourier === 0) ? 'Menunggu Pengiriman' : (string)$order['status_pengiriman'])
                    : 'Menunggu Pengiriman';
                $st = mysqli_prepare($conn, 'UPDATE pesanan SET kurir_admin_id=NULLIF(?,0),status_pengiriman=? WHERE id_pesanan=?');
                if (!$st) throw new RuntimeException('Tidak dapat menyiapkan penugasan kurir.');
                mysqli_stmt_bind_param($st, 'isi', $courierId, $newStatus, $orderId);
                if (!mysqli_stmt_execute($st)) throw new RuntimeException('Gagal menyimpan penugasan kurir.');
                mysqli_stmt_close($st);

                if ($courierId > 0 && $courierId !== $oldCourier) {
                    $note = 'Pesanan ditugaskan kepada kurir ' . $courierName . '.';
                    $location = 'Toko Ranita Jaya';
                    $statusLog = $newStatus;
                    $st = mysqli_prepare($conn, 'INSERT INTO pesanan_tracking(id_pesanan,id_admin,status_pengiriman,lokasi_text,keterangan,created_at) VALUES(?,?,?,?,?,NOW())');
                    if (!$st) throw new RuntimeException('Tidak dapat menyimpan riwayat penugasan. Pastikan migrasi tracking sudah dijalankan.');
                    mysqli_stmt_bind_param($st, 'iisss', $orderId, $adminId, $statusLog, $location, $note);
                    if (!mysqli_stmt_execute($st)) throw new RuntimeException('Gagal menyimpan riwayat penugasan.');
                    mysqli_stmt_close($st);
                }
                mysqli_commit($conn);
                $msg = $courierId > 0 ? 'Kurir berhasil ditugaskan. Kurir sekarang dapat memperbarui perjalanan pesanan.' : 'Penugasan kurir berhasil dilepas.';
            } catch (Throwable $e) {
                mysqli_rollback($conn);
                $error = $e->getMessage();
            }
        } elseif ($action === 'update_tracking') {
            $orderId = (int)($_POST['id_pesanan'] ?? 0);
            $status = trim((string)($_POST['status_pengiriman'] ?? ''));
            $location = trim((string)($_POST['lokasi_text'] ?? ''));
            $note = trim((string)($_POST['keterangan'] ?? ''));
            $resi = trim((string)($_POST['nomor_resi'] ?? ''));
            $allowed = ['Menunggu Pengiriman','Siap Dikirim','Dalam Pengiriman','Terkirim'];
            if ($orderId < 1 || !in_array($status, $allowed, true) || $location === '') {
                $error = 'Pilih status dan isi lokasi perjalanan terlebih dahulu.';
            } else {
                mysqli_begin_transaction($conn);
                try {
                    $st = mysqli_prepare($conn, "SELECT status_pengiriman,metode_pembayaran,status_pembayaran,kurir_admin_id,status_pesanan FROM pesanan WHERE id_pesanan=? AND metode_pengiriman='Kurir' FOR UPDATE");
                    if (!$st) throw new RuntimeException('Tidak dapat membaca pesanan.');
                    mysqli_stmt_bind_param($st, 'i', $orderId);
                    mysqli_stmt_execute($st);
                    $current = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
                    mysqli_stmt_close($st);
                    if (!$current) throw new RuntimeException('Pesanan kurir tidak ditemukan.');
                    $assignedCourier = (int)($current['kurir_admin_id'] ?? 0);
                    if ($assignedCourier < 1) throw new RuntimeException('Tugaskan kurir terlebih dahulu sebelum memperbarui perjalanan.');
                    if (!$isOwner && $assignedCourier !== $adminId) throw new RuntimeException('Pesanan ini tidak ditugaskan kepada akun kurir Anda.');
                    if ($current['status_pesanan'] === 'Dibatalkan') throw new RuntimeException('Pesanan yang dibatalkan tidak dapat diperbarui.');

                    $oldStatus = (string)($current['status_pengiriman'] ?? 'Menunggu Pengiriman');
                    if ($oldStatus === 'Menunggu Diambil' || $oldStatus === '') $oldStatus = 'Menunggu Pengiriman';
                    $transitions = [
                        'Menunggu Pengiriman' => ['Menunggu Pengiriman','Siap Dikirim'],
                        'Siap Dikirim' => ['Siap Dikirim','Dalam Pengiriman'],
                        'Dalam Pengiriman' => ['Dalam Pengiriman','Terkirim'],
                        'Terkirim' => ['Terkirim']
                    ];
                    if (!in_array($status, $transitions[$oldStatus] ?? [], true)) throw new RuntimeException('Urutan status tidak sesuai. Perbarui status secara bertahap.');
                    if (in_array($status, ['Siap Dikirim','Dalam Pengiriman','Terkirim'], true) && $current['metode_pembayaran'] === 'QRIS' && $current['status_pembayaran'] !== 'Lunas') {
                        throw new RuntimeException('Pesanan QRIS harus lunas sebelum barang dikirim.');
                    }

                    $st = mysqli_prepare($conn, "UPDATE pesanan SET status_pengiriman=?,nomor_resi=COALESCE(NULLIF(?,''),nomor_resi),tanggal_dikirim=IF(?='Dalam Pengiriman',COALESCE(tanggal_dikirim,NOW()),tanggal_dikirim),status_pesanan=IF(?='Terkirim','Selesai',status_pesanan),status_pembayaran=IF(?='Terkirim' AND metode_pembayaran='COD','Lunas',status_pembayaran),tanggal_selesai=IF(?='Terkirim',NOW(),tanggal_selesai) WHERE id_pesanan=? AND metode_pengiriman='Kurir'");
                    if (!$st) throw new RuntimeException('Tidak dapat menyiapkan pembaruan pesanan.');
                    mysqli_stmt_bind_param($st, 'ssssssi', $status, $resi, $status, $status, $status, $status, $orderId);
                    if (!mysqli_stmt_execute($st)) throw new RuntimeException('Gagal memperbarui status pesanan.');
                    mysqli_stmt_close($st);

                    $st = mysqli_prepare($conn, 'INSERT INTO pesanan_tracking(id_pesanan,id_admin,status_pengiriman,lokasi_text,keterangan,created_at) VALUES(?,?,?,?,?,NOW())');
                    if (!$st) throw new RuntimeException('Tidak dapat menyimpan riwayat perjalanan. Pastikan migrasi tracking sudah dijalankan.');
                    mysqli_stmt_bind_param($st, 'iisss', $orderId, $adminId, $status, $location, $note);
                    if (!mysqli_stmt_execute($st)) throw new RuntimeException('Gagal menyimpan riwayat perjalanan.');
                    mysqli_stmt_close($st);

                    mysqli_commit($conn);
                    $msg = 'Pembaruan perjalanan berhasil disimpan dan dapat dilihat pelanggan.';
                } catch (Throwable $e) {
                    mysqli_rollback($conn);
                    $error = $e->getMessage();
                }
            }
        } else {
            $error = 'Aksi tidak diizinkan.';
        }
    }
}

$tarifRows = [];
if ($isOwner) {
    $q = mysqli_query($conn, "SELECT * FROM tarif_pengiriman_kelurahan ORDER BY FIELD(kelurahan,'Kramat Jati','Batu Ampar','Balekambang','Kampung Tengah','Cililitan','Cawang')");
    if ($q) while ($r = mysqli_fetch_assoc($q)) $tarifRows[] = $r;
}
$couriers = [];
if ($isOwner) {
    $q = mysqli_query($conn, "SELECT id_admin,nama,email FROM admin WHERE LOWER(role)='kurir' ORDER BY nama");
    if ($q) while ($r = mysqli_fetch_assoc($q)) $couriers[] = $r;
}

if ($isOwner) {
    $sql = "SELECT p.id_pesanan,p.nomor_pesanan,p.tanggal_pesanan,p.total_harga,p.status_pesanan,p.status_pengiriman,p.status_pembayaran,p.kelurahan_pengiriman,p.alamat_pengiriman,p.metode_pembayaran,p.nomor_resi,p.kurir_admin_id,a.nama AS nama_kurir FROM pesanan p LEFT JOIN admin a ON a.id_admin=p.kurir_admin_id WHERE p.metode_pengiriman='Kurir' AND p.status_pesanan<>'Dibatalkan' ORDER BY (p.kurir_admin_id IS NULL) DESC,p.id_pesanan DESC LIMIT 150";
    $q = mysqli_query($conn, $sql);
    $orders = [];
    if ($q) while ($r = mysqli_fetch_assoc($q)) $orders[] = $r;
} else {
    $sql = "SELECT p.id_pesanan,p.nomor_pesanan,p.tanggal_pesanan,p.total_harga,p.status_pesanan,p.status_pengiriman,p.status_pembayaran,p.kelurahan_pengiriman,p.alamat_pengiriman,p.metode_pembayaran,p.nomor_resi,p.kurir_admin_id,a.nama AS nama_kurir FROM pesanan p LEFT JOIN admin a ON a.id_admin=p.kurir_admin_id WHERE p.metode_pengiriman='Kurir' AND p.kurir_admin_id=? AND p.status_pesanan<>'Dibatalkan' ORDER BY p.id_pesanan DESC LIMIT 150";
    $orders = [];
    $st = mysqli_prepare($conn, $sql);
    if ($st) {
        mysqli_stmt_bind_param($st, 'i', $adminId);
        mysqli_stmt_execute($st);
        $rs = mysqli_stmt_get_result($st);
        while ($r = mysqli_fetch_assoc($rs)) $orders[] = $r;
        mysqli_stmt_close($st);
    }
}

$totalOrders = count($orders);
$unassignedCount = 0;
$activeCount = 0;
$deliveredCount = 0;
foreach ($orders as $o) {
    if (empty($o['kurir_admin_id'])) $unassignedCount++;
    elseif (($o['status_pengiriman'] ?? '') === 'Terkirim') $deliveredCount++;
    else $activeCount++;
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pengiriman - Ranita Jaya</title>
<link rel="stylesheet" href="assets/css/admin.css">
<style>
.delivery-wrap{max-width:1280px;padding:24px}.delivery-head{display:flex;justify-content:space-between;align-items:flex-start;gap:18px;flex-wrap:wrap;margin-bottom:18px}.delivery-head h1{margin:0;color:#102a43}.delivery-intro{max-width:760px;color:#65788a;line-height:1.7;margin:8px 0 0}.delivery-steps{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin:18px 0}.delivery-step{display:flex;gap:12px;align-items:flex-start;padding:14px 16px;background:#f7f9fb;border:1px solid #e3e9ef;border-radius:12px;color:#486581;line-height:1.5;font-size:13px}.delivery-step b{display:block;color:#102a43;margin-bottom:3px}.delivery-step-no{width:28px;height:28px;flex:0 0 28px;display:grid;place-items:center;background:#102a43;color:#fff;border-radius:50%;font-weight:700}.delivery-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:18px 0}.delivery-stat{background:#fff;border:1px solid #e3e8ee;border-radius:12px;padding:15px 17px;box-shadow:0 3px 12px rgba(16,42,67,.035)}.delivery-stat span{display:block;color:#718397;font-size:12px}.delivery-stat strong{display:block;margin-top:5px;color:#102a43;font-size:25px}.delivery-panel{background:#fff;border:1px solid #e3e8ee;border-radius:15px;padding:20px;margin:18px 0;box-shadow:0 4px 15px rgba(16,42,67,.04)}.delivery-panel-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px}.delivery-panel h2{margin:0;color:#102a43;font-size:19px}.delivery-row{display:grid;grid-template-columns:1.2fr 1fr 130px;gap:12px;padding:12px 0;border-bottom:1px solid #edf0f3;align-items:center}.delivery-row:last-child{border-bottom:0}.delivery-row input{width:100%;box-sizing:border-box;padding:10px;border:1px solid #d5dee7;border-radius:8px}.delivery-row label{font-size:12px;color:#486581;font-weight:700}.delivery-filter{display:flex;gap:10px;flex-wrap:wrap;margin:14px 0}.delivery-filter input,.delivery-filter select{min-height:42px;padding:9px 12px;border:1px solid #d5dee7;border-radius:9px;font:inherit;color:#243b53;background:#fff}.delivery-filter input{flex:1 1 260px}.delivery-filter select{min-width:190px}.delivery-order{border:1px solid #e1e8ef;border-radius:14px;padding:18px;margin:13px 0;background:#fff}.delivery-order[hidden]{display:none!important}.delivery-order-top{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap}.delivery-order-top strong{font-size:15px;color:#102a43}.delivery-status{display:inline-flex;align-items:center;gap:6px;font-size:12px;padding:6px 11px;background:#eef4f8;color:#355b78;border-radius:20px;font-weight:700}.delivery-status.pending{background:#fff6e5;color:#946200}.delivery-status.done{background:#eaf7ef;color:#276749}.delivery-details{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:14px 0}.delivery-detail{padding:11px 13px;border-radius:10px;background:#f7f9fb;min-width:0}.delivery-detail span{display:block;font-size:11px;color:#8293a2;margin-bottom:5px}.delivery-detail strong{display:block;color:#334e68;font-size:13px;line-height:1.5;overflow-wrap:anywhere}.delivery-address{padding:12px 14px;border:1px solid #edf0f3;border-radius:10px;color:#526779;line-height:1.6;font-size:13px}.delivery-order p{margin:8px 0;line-height:1.6;color:#526779}.delivery-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-top:15px;padding-top:15px;border-top:1px solid #edf0f3}.delivery-form label{display:block;font-size:12px;color:#486581;font-weight:700}.delivery-form input,.delivery-form select,.delivery-form textarea{display:block;width:100%;box-sizing:border-box;padding:11px 12px;margin-top:6px;border:1px solid #d5dee7;border-radius:9px;font:inherit;color:#243b53;background:#fff}.delivery-form textarea{min-height:78px;resize:vertical}.delivery-form .full{grid-column:1/-1}.delivery-form .inline-check{display:flex;gap:8px;align-items:center}.delivery-form .inline-check input{width:auto;margin:0}.delivery-btn{min-height:42px;padding:10px 16px;background:#102a43;color:#fff;border:0;border-radius:9px;cursor:pointer;font:inherit;font-weight:700}.delivery-btn:hover{background:#1b4967}.delivery-btn.secondary{background:#edf2f7;color:#243b53}.delivery-alert{padding:13px 15px;border-radius:10px;background:#edf8f1;color:#24633f;margin:12px 0;line-height:1.6}.delivery-alert.error{background:#fff1f0;color:#a12d2d}.delivery-alert.warning{background:#fff8e8;color:#795b24;border:1px solid #f0dfb8}.delivery-alert a{color:inherit;font-weight:700}.delivery-muted{font-size:12px;color:#8293a2}.delivery-empty{padding:24px;background:#f6f8fa;border:1px dashed #ccd7e1;border-radius:11px;color:#627d98;text-align:center;line-height:1.6}.delivery-assignment-note{margin-top:13px;padding:13px 15px;background:#fff8e8;border:1px solid #f0dfb8;color:#795b24;border-radius:10px;font-size:13px;line-height:1.6}.delivery-actions{display:flex;gap:9px;flex-wrap:wrap;align-items:center}.delivery-no-couriers{margin:14px 0 0}.delivery-no-couriers a{display:inline-flex;margin-top:7px;padding:9px 13px;border-radius:8px;background:#102a43;color:#fff;text-decoration:none;font-weight:700;font-size:13px}
@media(max-width:900px){.delivery-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.delivery-steps{grid-template-columns:1fr}.delivery-details{grid-template-columns:1fr 1fr}}
@media(max-width:650px){.delivery-wrap{padding:14px}.delivery-panel{padding:15px}.delivery-row,.delivery-form{grid-template-columns:1fr}.delivery-form .full{grid-column:auto}.delivery-details{grid-template-columns:1fr}.delivery-stats{gap:8px}.delivery-stat{padding:12px}.delivery-stat strong{font-size:21px}.delivery-head h1{font-size:23px}}
</style>
</head>
<body>
<div class="admin-layout">
<?php require_once __DIR__.'/includes/sidebar.php'; ?>
<main class="admin-main">
<?php require_once __DIR__.'/includes/navbar.php'; ?>
<section class="admin-content">
<div class="delivery-wrap">
    <header class="delivery-head">
        <div>
            <h1><?= $isOwner ? 'Pengiriman & Tarif' : 'Tugas Pengiriman Saya' ?></h1>
            <p class="delivery-intro">Kelola penugasan kurir dan perjalanan paket. Pelanggan akan melihat setiap pembaruan sebagai riwayat status di detail pesanan, tanpa peta.</p>
        </div>
    </header>

    <div class="delivery-steps">
        <div class="delivery-step"><span class="delivery-step-no">1</span><div><b>Tugaskan kurir</b><?= $isOwner ? 'Pilih petugas yang akan membawa pesanan.' : 'Lihat pesanan yang ditugaskan kepada akun Anda.' ?></div></div>
        <div class="delivery-step"><span class="delivery-step-no">2</span><div><b>Perbarui perjalanan</b>Ubah status dan isi lokasi/keterangan paket.</div></div>
        <div class="delivery-step"><span class="delivery-step-no">3</span><div><b>Selesaikan pengiriman</b>Pilih Terkirim setelah barang diterima pelanggan.</div></div>
    </div>

    <?php if ($msg): ?><div class="delivery-alert"><?=pengiriman_h($msg)?></div><?php endif; ?>
    <?php if ($error): ?><div class="delivery-alert error"><?=pengiriman_h($error)?></div><?php endif; ?>

    <div class="delivery-stats">
        <div class="delivery-stat"><span>Total pesanan kurir</span><strong><?= $totalOrders ?></strong></div>
        <div class="delivery-stat"><span>Perlu ditugaskan</span><strong><?= $unassignedCount ?></strong></div>
        <div class="delivery-stat"><span>Sedang diproses</span><strong><?= $activeCount ?></strong></div>
        <div class="delivery-stat"><span>Terkirim</span><strong><?= $deliveredCount ?></strong></div>
    </div>

    <?php if ($isOwner): ?>
    <section class="delivery-panel">
        <div class="delivery-panel-head"><h2>Tarif Kurir per Kelurahan</h2><span class="delivery-muted">Atur tarif layanan untuk wilayah yang dilayani.</span></div>
        <?php if (!$tarifRows): ?><div class="delivery-alert warning">Data tarif belum tersedia. Pastikan migrasi pengiriman sudah dijalankan.</div><?php else: ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?=pengiriman_h($csrf)?>"><input type="hidden" name="action" value="simpan_tarif">
            <?php foreach ($tarifRows as $t): ?>
            <div class="delivery-row">
                <strong><?=pengiriman_h($t['kelurahan'])?></strong>
                <label>Tarif (Rp)<input type="number" min="0" step="500" name="tarif[<?=(int)$t['id_tarif']?>]" value="<?=pengiriman_h($t['tarif'])?>" required></label>
                <label class="inline-check"><input type="checkbox" name="aktif[<?=(int)$t['id_tarif']?>]" value="1" <?=$t['aktif']?'checked':''?>> Aktif</label>
            </div>
            <?php endforeach; ?>
            <p><button class="delivery-btn" type="submit">Simpan Semua Tarif</button></p>
        </form>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <section class="delivery-panel">
        <div class="delivery-panel-head"><h2><?= $isOwner ? 'Daftar Pesanan Kurir' : 'Pesanan yang Ditugaskan kepada Anda' ?></h2><span class="delivery-muted"><?=count($orders)?> pesanan ditampilkan</span></div>
        <?php if ($isOwner && !$couriers): ?>
            <div class="delivery-alert warning delivery-no-couriers">Belum ada akun dengan role <strong>Kurir</strong>. Buat akun petugas terlebih dahulu melalui menu Admin & Hak Akses, lalu pilih role Kurir. Setelah akun tersedia, nama kurir akan muncul pada pilihan penugasan.<br><a href="admin/tambah.php">Tambah Akun Kurir</a></div>
        <?php endif; ?>
        <?php if ($orders): ?>
        <div class="delivery-filter">
            <input type="search" id="deliverySearch" placeholder="Cari nomor pesanan, nama kurir, kelurahan..." autocomplete="off">
            <select id="deliveryStatusFilter"><option value="all">Semua status</option><option value="unassigned">Perlu ditugaskan</option><option value="assigned">Sudah ditugaskan</option><option value="Menunggu Pengiriman">Menunggu Pengiriman</option><option value="Siap Dikirim">Siap Dikirim</option><option value="Dalam Pengiriman">Dalam Pengiriman</option><option value="Terkirim">Terkirim</option></select>
        </div>
        <?php endif; ?>
        <div id="deliveryOrderList">
        <?php if (!$orders): ?>
            <div class="delivery-empty">Belum ada pesanan pengiriman yang perlu ditampilkan.</div>
        <?php else: foreach ($orders as $o):
            $assigned = (int)($o['kurir_admin_id'] ?? 0) > 0;
            $currentStatus = (string)($o['status_pengiriman'] ?? 'Menunggu Pengiriman');
            if ($currentStatus === '' || $currentStatus === 'Menunggu Diambil') $currentStatus = 'Menunggu Pengiriman';
            $visualStatus = !$assigned ? 'Perlu Ditugaskan' : $currentStatus;
            $statusClass = !$assigned ? 'pending' : ($currentStatus === 'Terkirim' ? 'done' : '');
        ?>
            <article class="delivery-order" data-delivery-card data-order="<?=pengiriman_h($o['nomor_pesanan'])?>" data-courier="<?=pengiriman_h($o['nama_kurir'] ?? '')?>" data-area="<?=pengiriman_h($o['kelurahan_pengiriman'] ?? '')?>" data-status="<?=pengiriman_h($currentStatus)?>" data-assigned="<?=$assigned?'yes':'no'?>">
                <div class="delivery-order-top"><strong><?=pengiriman_h($o['nomor_pesanan'])?></strong><span class="delivery-status <?=$statusClass?>"><?=pengiriman_h($visualStatus)?></span></div>
                <div class="delivery-details">
                    <div class="delivery-detail"><span>Waktu pesanan</span><strong><?=!empty($o['tanggal_pesanan'])?pengiriman_h(date('d/m/Y H:i',strtotime($o['tanggal_pesanan']))):'-'?></strong></div>
                    <div class="delivery-detail"><span>Total pembayaran</span><strong>Rp <?=number_format((float)$o['total_harga'],0,',','.')?> · <?=pengiriman_h($o['metode_pembayaran'])?> (<?=pengiriman_h($o['status_pembayaran'])?>)</strong></div>
                    <div class="delivery-detail"><span>Petugas kurir</span><strong><?=$assigned?pengiriman_h($o['nama_kurir']??'Kurir ditugaskan'):'Belum ada kurir'?></strong></div>
                </div>
                <div class="delivery-address"><strong>Alamat tujuan</strong><br><?=pengiriman_h($o['kelurahan_pengiriman']??'-')?> · <?=nl2br(pengiriman_h($o['alamat_pengiriman']??'-'))?></div>

                <?php if ($isOwner): ?>
                <form method="post" class="delivery-form">
                    <input type="hidden" name="csrf" value="<?=pengiriman_h($csrf)?>"><input type="hidden" name="action" value="assign_kurir"><input type="hidden" name="id_pesanan" value="<?=(int)$o['id_pesanan']?>">
                    <label class="full">Pilih petugas kurir
                        <select name="kurir_admin_id" required>
                            <option value="" disabled <?=!$assigned?'selected':''?>>Pilih akun Kurir</option>
                            <?php foreach ($couriers as $c): ?><option value="<?=(int)$c['id_admin']?>" <?=(int)($o['kurir_admin_id']??0)===(int)$c['id_admin']?'selected':''?>><?=pengiriman_h($c['nama'])?> · <?=pengiriman_h($c['email'])?></option><?php endforeach; ?>
                        </select>
                    </label>
                    <div class="full delivery-actions"><button class="delivery-btn" type="submit" <?=$couriers?'':'disabled'?>><?=$assigned?'Simpan Perubahan Kurir':'Tetapkan Kurir'?></button><?php if($assigned):?><span class="delivery-muted">Penugasan saat ini: <?=pengiriman_h($o['nama_kurir']??'-')?></span><?php endif;?></div>
                </form>
                <?php endif; ?>

                <?php if (!$assigned): ?>
                    <div class="delivery-assignment-note">Perjalanan belum bisa diperbarui karena kurir belum ditugaskan. <?= $isOwner ? 'Pilih petugas kurir pada bagian di atas, lalu tekan Tetapkan Kurir.' : 'Hubungi admin toko untuk menetapkan kurir.' ?></div>
                <?php else: ?>
                <form method="post" class="delivery-form">
                    <input type="hidden" name="csrf" value="<?=pengiriman_h($csrf)?>"><input type="hidden" name="action" value="update_tracking"><input type="hidden" name="id_pesanan" value="<?=(int)$o['id_pesanan']?>">
                    <label>Status perjalanan
                        <select name="status_pengiriman" required>
                            <?php foreach (['Menunggu Pengiriman','Siap Dikirim','Dalam Pengiriman','Terkirim'] as $status): ?><option value="<?=pengiriman_h($status)?>" <?=$currentStatus===$status?'selected':''?>><?=pengiriman_h($status)?></option><?php endforeach; ?>
                        </select>
                    </label>
                    <label>Nomor resi (opsional)<input name="nomor_resi" maxlength="100" value="<?=pengiriman_h($o['nomor_resi']??'')?>" placeholder="Masukkan nomor resi bila ada"></label>
                    <label class="full">Lokasi / titik perjalanan<input name="lokasi_text" maxlength="180" required placeholder="Contoh: Paket berada di Kelurahan Cawang"></label>
                    <label class="full">Keterangan untuk pelanggan<textarea name="keterangan" maxlength="1000" placeholder="Contoh: Paket sedang dibawa kurir menuju alamat penerima."></textarea></label>
                    <div class="full"><button class="delivery-btn" type="submit">Simpan Pembaruan Perjalanan</button></div>
                </form>
                <?php endif; ?>
            </article>
        <?php endforeach; endif; ?>
        </div>
        <p id="deliveryNoResult" class="delivery-empty" hidden>Pesanan tidak ditemukan. Ubah kata kunci atau filter status.</p>
    </section>
</div>
</section>
</main>
</div>
<script src="assets/js/admin.js"></script>
<script>
(function(){
 const search=document.getElementById('deliverySearch');
 const filter=document.getElementById('deliveryStatusFilter');
 const cards=[...document.querySelectorAll('[data-delivery-card]')];
 const no=document.getElementById('deliveryNoResult');
 function apply(){const q=(search?.value||'').trim().toLocaleLowerCase('id');const f=filter?.value||'all';let visible=0;cards.forEach(card=>{const matchText=card.textContent.toLocaleLowerCase('id').includes(q);const assigned=card.dataset.assigned==='yes';let matchStatus=f==='all'||(f==='unassigned'&&!assigned)||(f==='assigned'&&assigned)||card.dataset.status===f;const show=matchText&&matchStatus;card.hidden=!show;if(show)visible++;});if(no)no.hidden=visible!==0;}
 search?.addEventListener('input',apply);filter?.addEventListener('change',apply);
})();
</script>
</body>
</html>
