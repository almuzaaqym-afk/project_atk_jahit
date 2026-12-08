
<?php
session_start();

date_default_timezone_set('Asia/Jakarta');

if (!isset($_SESSION['id_pelanggan'])) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../../config/koneksi.php';

$id_pelanggan = (int) $_SESSION['id_pelanggan'];
$pesanan = [];
$pesanan_error = false;

/*
 * Data pembayaran dan pengiriman diambil langsung dari tabel pesanan.
 * COUNT(DISTINCT id_produk) menghitung produk yang berbeda.
 * SUM(jumlah) menghitung seluruh unit yang dibeli.
 */
$sql = "SELECT
            p.id_pesanan,
            p.nomor_pesanan,
            p.tanggal_pesanan,
            p.total_harga,
            p.status_pesanan,
            p.status_pembayaran,
            p.status_pengiriman,
            p.metode_pembayaran,
            p.metode_pengiriman,
            p.kelurahan_pengiriman,
            p.alamat_pengiriman,
            p.ongkir,
            COALESCE((
                SELECT COUNT(DISTINCT dp.id_produk)
                FROM detail_pesanan dp
                WHERE dp.id_pesanan = p.id_pesanan
            ), 0) AS jumlah_produk_unik,
            COALESCE((
                SELECT SUM(dp.jumlah)
                FROM detail_pesanan dp
                WHERE dp.id_pesanan = p.id_pesanan
            ), 0) AS jumlah_unit
        FROM pesanan p
        WHERE p.id_pelanggan = ?
        ORDER BY p.tanggal_pesanan DESC, p.id_pesanan DESC";

$stmt = mysqli_prepare($conn, $sql);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'i', $id_pelanggan);

    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);

        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $pesanan[] = $row;
            }
        } else {
            $pesanan_error = true;
        }
    } else {
        $pesanan_error = true;
    }

    mysqli_stmt_close($stmt);
} else {
    $pesanan_error = true;
}

function pesanan_escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function pesanan_status_class($status)
{
    $status = strtolower(trim((string) $status));

    switch ($status) {
        case 'menunggu pembayaran':
            return 'status-menunggu';

        case 'menunggu verifikasi':
            return 'status-verifikasi';

        case 'diproses':
            return 'status-proses';

        case 'siap diambil':
        case 'siap dikirim':
        case 'menunggu pengiriman':
            return 'status-siap';

        case 'dalam pengiriman':
            return 'status-kirim';

        case 'selesai':
            return 'status-selesai';

        case 'dibatalkan':
        case 'dibatalkan otomatis':
            return 'status-batal';

        default:
            return 'status-default';
    }
}

/* FORMAT METODE PEMBAYARAN */
function pesanan_label_pembayaran($metode)
{
    $metode = trim((string) $metode);

    // Hilangkan nama penyedia apabila pernah tersimpan pada data lama.
    $metode = preg_replace(
        '/\s*(?:melalui\s+)?Xendit(?:\s+Sandbox)?\s*/iu',
        ' ',
        $metode
    );

    $metode = trim(preg_replace('/\s+/', ' ', (string) $metode));

    if ($metode === '') {
        return 'Belum ditentukan';
    }

    $normal = strtoupper($metode);

    if ($normal === 'COD') {
        return 'COD (Bayar di Tempat)';
    }

    if ($normal === 'QRIS') {
        return 'QRIS';
    }

    return $metode;
}

/* FORMAT METODE PENGIRIMAN */
function pesanan_label_pengiriman($metode)
{
    $metode = trim((string) $metode);

    if (
        $metode === '' ||
        strcasecmp($metode, 'Pickup') === 0 ||
        strcasecmp($metode, 'Pickup di Toko') === 0
    ) {
        return 'Pickup di Toko';
    }

    if (
        strcasecmp($metode, 'Kurir') === 0 ||
        strcasecmp($metode, 'Delivery') === 0
    ) {
        return 'Diantar Kurir';
    }

    return $metode;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#102a43">

    <title>Pesanan Saya | Toko ATK &amp; Alat Jahit</title>

    <style>
        * {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
        }

        body {
            min-width: 0;
            background: #f4f7fa;
        }

        .section {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 38px 20px 60px;
        }

        .section-heading {
            text-align: center;
            margin: 0 auto 28px;
            max-width: 650px;
        }

        .section-heading .eyebrow {
            display: inline-block;
            color: #627d98;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1.5px;
            margin-bottom: 8px;
        }

        .section-heading h1 {
            color: #102a43;
            font-size: 32px;
            line-height: 1.25;
            margin: 0 0 10px;
        }

        .section-heading p {
            color: #627d98;
            font-size: 14px;
            line-height: 1.6;
            margin: 0;
        }

        .order-list {
            width: 100%;
            max-width: 1050px;
            margin: 30px auto;
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .order-card {
            min-width: 0;
            background: #fff;
            border: 1px solid #e5eaf0;
            border-radius: 16px;
            padding: 22px;
            transition: box-shadow .2s, transform .2s;
        }

        .order-card:hover {
            box-shadow: 0 8px 25px rgba(16,42,67,.08);
            transform: translateY(-1px);
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            padding-bottom: 16px;
            border-bottom: 1px solid #edf0f2;
        }

        .order-number {
            color: #102a43;
            font-size: 17px;
            font-weight: 700;
            margin-bottom: 5px;
            overflow-wrap: anywhere;
        }

        .order-date {
            color: #7b8794;
            font-size: 12px;
            line-height: 1.5;
        }

        .order-status {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            max-width: 100%;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            line-height: 1.4;
            white-space: normal;
            text-align: center;
        }

        .status-menunggu {
            background: #fff4d6;
            color: #8a6500;
        }

        .status-verifikasi {
            background: #fff0d9;
            color: #9a5b00;
        }

        .status-proses {
            background: #e8f1ff;
            color: #245b9e;
        }

        .status-siap {
            background: #e8f8ef;
            color: #28734a;
        }

        .status-kirim {
            background: #e6f6ff;
            color: #075985;
        }

        .status-selesai {
            background: #dff6e8;
            color: #1f6b40;
        }

        .status-batal {
            background: #fde8e8;
            color: #b83232;
        }

        .status-default {
            background: #edf0f2;
            color: #52606d;
        }

        .order-info {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
            padding: 18px 0;
        }

        .order-info-item {
            min-width: 0;
        }

        .order-info-item span {
            display: block;
            color: #7b8794;
            font-size: 11px;
            line-height: 1.5;
            margin-bottom: 5px;
        }

        .order-info-item strong {
            display: block;
            color: #102a43;
            font-size: 14px;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .order-info-item small {
            display: block;
            margin-top: 4px;
            color: #829ab1;
            font-size: 11px;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .order-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            padding-top: 15px;
            border-top: 1px solid #edf0f2;
        }

        .order-items {
            color: #627d98;
            font-size: 12px;
            margin-bottom: 5px;
        }

        .order-total {
            color: #102a43;
            font-size: 19px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .btn-detail-order {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            min-height: 42px;
            padding: 10px 18px;
            background: #102a43;
            color: #fff;
            text-decoration: none;
            border: 0;
            border-radius: 9px;
            font-size: 12px;
            font-weight: 700;
            text-align: center;
            transition: background .2s;
        }

        .btn-detail-order:hover {
            background: #183b56;
        }

        .order-empty {
            width: 100%;
            max-width: 600px;
            margin: 40px auto;
            padding: 45px 25px;
            text-align: center;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
        }

        .order-empty h2 {
            color: #102a43;
            font-size: 23px;
            margin: 0 0 8px;
        }

        .order-empty p {
            color: #627d98;
            font-size: 14px;
            line-height: 1.7;
            margin: 0 0 20px;
        }

        .order-empty .btn-primary {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            min-height: 42px;
            padding: 12px 20px;
            background: #102a43;
            color: #fff;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 700;
            font-size: 13px;
        }

        .order-empty .btn-primary:hover {
            background: #183b56;
        }

        .order-success {
            width: 100%;
            max-width: 1050px;
            margin: 20px auto;
            padding: 14px 18px;
            background: #e9f8ef;
            color: #28734a;
            border: 1px solid #c8ead6;
            border-radius: 10px;
            font-size: 13px;
            line-height: 1.6;
        }

        .order-error {
            width: 100%;
            max-width: 1050px;
            margin: 20px auto;
            padding: 14px 18px;
            background: #fff0f0;
            color: #a12626;
            border: 1px solid #f1caca;
            border-radius: 10px;
            font-size: 13px;
            line-height: 1.6;
        }

        @media (max-width: 700px) {
            .section {
                padding: 28px 15px 45px;
            }

            .section-heading {
                margin-bottom: 22px;
            }

            .section-heading h1 {
                font-size: 27px;
            }

            .order-list {
                margin: 22px auto;
                gap: 14px;
            }

            .order-card {
                padding: 18px;
            }

            .order-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }

            .order-number {
                font-size: 16px;
            }

            .order-info {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 16px;
                padding: 16px 0;
            }

            .order-footer {
                align-items: flex-start;
            }

            .order-total {
                font-size: 18px;
            }

            .btn-detail-order {
                padding: 10px 13px;
            }
        }

        @media (max-width: 450px) {
            .section {
                padding: 24px 12px 35px;
            }

            .section-heading h1 {
                font-size: 24px;
            }

            .section-heading p {
                font-size: 13px;
            }

            .order-card {
                padding: 15px;
                border-radius: 12px;
            }

            .order-info {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 14px 10px;
            }

            .order-info-item strong {
                font-size: 13px;
            }

            .order-footer {
                flex-direction: column;
                align-items: stretch;
                gap: 14px;
            }

            .order-footer > div {
                width: 100%;
            }

            .order-total {
                font-size: 20px;
            }

            .btn-detail-order {
                width: 100%;
                min-height: 43px;
                font-size: 13px;
            }

            .order-empty {
                margin: 25px auto;
                padding: 30px 18px;
            }
        }
    </style>
</head>

<body>

    <?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <main>
        <section class="section">

            <div class="section-heading">
                <span class="eyebrow">PESANAN SAYA</span>
                <h1>Pesanan Saya</h1>
                <p>Lihat rincian pesanan, metode pembayaran, dan status pengiriman kamu.</p>
            </div>

            <?php if (isset($_GET['success']) && $_GET['success'] === '1'): ?>
                <div class="order-success">
                    Pesanan berhasil dibuat. Silakan lihat metode pembayaran dan status pengiriman pada rincian pesanan.
                </div>
            <?php endif; ?>

            <?php if ($pesanan_error): ?>
                <div class="order-error">
                    Data pesanan belum dapat dimuat. Silakan muat ulang halaman.
                    Jika masalah berlanjut, hubungi admin toko.
                </div>
            <?php endif; ?>

            <div id="orderLiveContent">

                <?php if (!$pesanan_error && empty($pesanan)): ?>

                    <div class="order-empty">
                        <h2>Belum Ada Pesanan</h2>
                        <p>Kamu belum memiliki pesanan. Yuk pilih produk yang ingin dibeli.</p>
                        <a href="../pages/katalog.php" class="btn-primary">Lihat Katalog</a>
                    </div>

                <?php elseif (!$pesanan_error): ?>

                    <div class="order-list">

                        <?php foreach ($pesanan as $order): ?>

                            <?php
                                $jumlahProdukUnik = (int) ($order['jumlah_produk_unik'] ?? 0);
                                $jumlahUnit = (int) ($order['jumlah_unit'] ?? 0);

                                $metodeBayar = pesanan_label_pembayaran(
                                    $order['metode_pembayaran'] ?? ''
                                );

                                $metodeKirimRaw = trim(
                                    (string) ($order['metode_pengiriman'] ?? '')
                                );

                                $metodeKirim = pesanan_label_pengiriman(
                                    $metodeKirimRaw
                                );

                                $isKurir = (
                                    strcasecmp($metodeKirimRaw, 'Kurir') === 0 ||
                                    strcasecmp($metodeKirimRaw, 'Delivery') === 0
                                );

                                $kelurahanKirim = trim(
                                    (string) ($order['kelurahan_pengiriman'] ?? '')
                                );

                                $statusBayar = trim(
                                    (string) ($order['status_pembayaran'] ?? '')
                                );

                                $statusKirim = trim(
                                    (string) ($order['status_pengiriman'] ?? '')
                                );
                            ?>

                            <article class="order-card">

                                <div class="order-header">

                                    <div>
                                        <div class="order-number">
                                            <?= pesanan_escape($order['nomor_pesanan'] ?? '-'); ?>
                                        </div>

                                        <div class="order-date">
                                            <?= !empty($order['tanggal_pesanan'])
                                                ? date('d M Y, H:i', strtotime($order['tanggal_pesanan'])) . ' WIB'
                                                : '-'; ?>
                                        </div>
                                    </div>

                                    <span class="order-status <?= pesanan_status_class($order['status_pesanan'] ?? ''); ?>">
                                        <?= pesanan_escape($order['status_pesanan'] ?? 'Status belum tersedia'); ?>
                                    </span>

                                </div>

                                <div class="order-info">

                                    <div class="order-info-item">
                                        <span>Produk Berbeda</span>
                                        <strong><?= $jumlahProdukUnik; ?> produk</strong>
                                        <small><?= $jumlahUnit; ?> unit seluruhnya</small>
                                    </div>

                                    <div class="order-info-item">
                                        <span>Metode Pembayaran</span>
                                        <strong><?= pesanan_escape($metodeBayar); ?></strong>

                                        <?php if ($statusBayar !== ''): ?>
                                            <small>Status: <?= pesanan_escape($statusBayar); ?></small>
                                        <?php endif; ?>
                                    </div>

                                    <div class="order-info-item">
                                        <span>Metode Pengiriman</span>
                                        <strong><?= pesanan_escape($metodeKirim); ?></strong>

                                        <?php if ($isKurir): ?>

                                            <?php if ($kelurahanKirim !== ''): ?>
                                                <small>
                                                    Tujuan: <?= pesanan_escape($kelurahanKirim); ?>
                                                </small>
                                            <?php endif; ?>

                                            <?php if ($statusKirim !== ''): ?>
                                                <small>
                                                    Status: <?= pesanan_escape($statusKirim); ?>
                                                </small>
                                            <?php endif; ?>

                                        <?php else: ?>

                                            <small>Barang diambil langsung di toko</small>

                                        <?php endif; ?>
                                    </div>

                                </div>

                                <div class="order-footer">

                                    <div>
                                        <div class="order-items">Total Pembayaran</div>

                                        <div class="order-total">
                                            Rp <?= number_format(
                                                (float) ($order['total_harga'] ?? 0),
                                                0,
                                                ',',
                                                '.'
                                            ); ?>
                                        </div>
                                    </div>

                                    <a
                                        href="detail_pesanan.php?id=<?= (int) $order['id_pesanan']; ?>"
                                        class="btn-detail-order"
                                    >
                                        Lihat Detail
                                    </a>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>

        </section>
    </main>

    <?php require_once __DIR__ . '/includes/footer.php'; ?>

    <script>
    /*
     * Sinkronkan status dan metode pesanan secara berkala.
     * Tidak perlu memuat ulang seluruh halaman.
     */
    (function () {

        const container = document.getElementById('orderLiveContent');

        if (!container) {
            return;
        }

        let sedangMemuat = false;

        async function sinkronPesanan() {

            if (
                sedangMemuat ||
                document.visibilityState !== 'visible'
            ) {
                return;
            }

            sedangMemuat = true;

            try {

                const url = new URL(window.location.href);

                url.searchParams.set(
                    '_live_orders',
                    Date.now().toString()
                );

                const response = await fetch(url.toString(), {
                    method: 'GET',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!response.ok) {
                    return;
                }

                const html = await response.text();

                const parser = new DOMParser();

                const page = parser.parseFromString(
                    html,
                    'text/html'
                );

                const newContainer = page.getElementById(
                    'orderLiveContent'
                );

                if (
                    newContainer &&
                    container.innerHTML.trim() !==
                    newContainer.innerHTML.trim()
                ) {
                    container.innerHTML = newContainer.innerHTML;
                }

            } catch (error) {

                console.error(
                    'Gagal menyinkronkan daftar pesanan:',
                    error
                );

            } finally {

                sedangMemuat = false;

            }
        }

        window.setInterval(sinkronPesanan, 10000);

    })();
    </script>

</body>
</html>