<?php
date_default_timezone_set('Asia/Jakarta');
session_start();
require_once __DIR__ . "/../../config/koneksi.php";
require_once __DIR__ . "/../../config/xendit_gateway.php";
require_once __DIR__ . "/../../includes/pembayaran_qris.php";

/* CEK LOGIN */
if (!isset($_SESSION['id_pelanggan'])) {
    header("Location: ../login.php");
    exit;
}
$error = '';
$existing_qris = false;
$qris_data = null;
$order_data = null;

/* BUKA ULANG QRIS PESANAN YANG SUDAH DIBUAT */
if (isset($_GET['order_id'])) {
    $order_id_view = (int)$_GET['order_id'];
    // Jika sudah melewati akhir hari, batalkan sebelum QR ditampilkan kembali.
    ranita_batalkan_qris_kedaluwarsa($conn, $order_id_view);
    $stmt_existing = mysqli_prepare($conn, "SELECT p.id_pesanan, p.nomor_pesanan, p.total_harga, p.status_pesanan, p.status_pembayaran, x.reference_id, x.xendit_payment_request_id, x.qr_string, x.payment_status, x.expires_at FROM pesanan p INNER JOIN pembayaran_xendit x ON x.id_pesanan = p.id_pesanan WHERE p.id_pesanan = ? AND p.id_pelanggan = ? LIMIT 1");
    if ($stmt_existing) {
        mysqli_stmt_bind_param($stmt_existing, "ii", $order_id_view, $_SESSION['id_pelanggan']);
        mysqli_stmt_execute($stmt_existing);
        $res_existing = mysqli_stmt_get_result($stmt_existing);
        $existing_row = mysqli_fetch_assoc($res_existing);
        mysqli_stmt_close($stmt_existing);
        if ($existing_row) {
            $existing_qris = true;
            $qris_data = $existing_row;
            $order_data = $existing_row;
        }
    }
    if (!$existing_qris) {
        header("Location: pesanan.php");
        exit;
    }
}

/* PROSES PEMBAYARAN */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['konfirmasi_pembayaran'])) {
    $checkout_items = $_SESSION['checkout_items'] ?? [];
    if (empty($checkout_items)) {
        header("Location: ../pages/katalog.php");
        exit;
    }

    $id_pelanggan = (int)$_SESSION['id_pelanggan'];
    mysqli_begin_transaction($conn);

    try {
        $items_valid = [];
        $subtotal_pesanan = 0;
        $produk_varian_sync = [];

        /* VALIDASI PRODUK DAN STOK */
        foreach ($checkout_items as $item) {
            $id_produk = (int)($item['id_produk'] ?? 0);
            $id_varian = (int)($item['id_varian'] ?? 0);
            $jumlah = (int)($item['jumlah'] ?? 0);

            if ($id_produk <= 0 || $jumlah <= 0) {
                continue;
            }

            /* PRODUK DENGAN VARIAN */
            if ($id_varian > 0) {
                $stmt = mysqli_prepare($conn, "SELECT p.id_produk, p.nama_produk, p.gambar, k.nama_kategori, v.id_varian, v.nama_varian, v.harga, v.stok FROM produk p INNER JOIN produk_varian v ON v.id_produk = p.id_produk LEFT JOIN kategori k ON p.id_kategori = k.id_kategori WHERE p.id_produk = ? AND v.id_varian = ? AND v.status = 'Aktif' LIMIT 1 FOR UPDATE");

                if (!$stmt) {
                    throw new Exception("Gagal menyiapkan pemeriksaan varian.");
                }

                mysqli_stmt_bind_param($stmt, "ii", $id_produk, $id_varian);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $varian = mysqli_fetch_assoc($result);
                mysqli_stmt_close($stmt);

                if (!$varian) {
                    throw new Exception("Varian produk tidak ditemukan atau sudah tidak aktif.");
                }

                $stok = (int)$varian['stok'];
                if ($stok < $jumlah) {
                    throw new Exception("Stok varian " . $varian['nama_produk'] . " - " . $varian['nama_varian'] . " tidak mencukupi.");
                }

                $harga = (float)$varian['harga'];
                $subtotal = $harga * $jumlah;
                $items_valid[] = [
                    'id_produk' => $id_produk,
                    'id_varian' => $id_varian,
                    'nama_varian' => $varian['nama_varian'],
                    'jumlah' => $jumlah,
                    'harga' => $harga,
                    'subtotal' => $subtotal,
                    'catatan_produk' => mb_substr(trim((string)($item['catatan_produk'] ?? '')), 0, 500)
                ];
                $subtotal_pesanan += $subtotal;
                $produk_varian_sync[$id_produk] = true;
            } else {
                /* PRODUK TANPA VARIAN */
                $stmt = mysqli_prepare($conn, "SELECT id_produk, nama_produk, harga, stok FROM produk WHERE id_produk = ? LIMIT 1 FOR UPDATE");

                if (!$stmt) {
                    throw new Exception("Gagal menyiapkan pemeriksaan produk.");
                }

                mysqli_stmt_bind_param($stmt, "i", $id_produk);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $produk = mysqli_fetch_assoc($result);
                mysqli_stmt_close($stmt);

                if (!$produk) {
                    throw new Exception("Produk tidak ditemukan.");
                }

                $stok = (int)$produk['stok'];
                if ($stok < $jumlah) {
                    throw new Exception("Stok produk " . $produk['nama_produk'] . " tidak mencukupi.");
                }

                $harga = (float)$produk['harga'];
                $subtotal = $harga * $jumlah;
                $items_valid[] = [
                    'id_produk' => $id_produk,
                    'id_varian' => 0,
                    'nama_varian' => '',
                    'jumlah' => $jumlah,
                    'harga' => $harga,
                    'subtotal' => $subtotal,
                    'catatan_produk' => mb_substr(trim((string)($item['catatan_produk'] ?? '')), 0, 500)
                ];
                $subtotal_pesanan += $subtotal;
            }
        }

        if (empty($items_valid)) {
            throw new Exception("Tidak ada produk yang dapat diproses.");
        }

        /* VALIDASI VOUCHER */
        $id_voucher = null;
        $kode_voucher = null;
        $diskon_voucher = 0;
        $voucher_session = $_SESSION['voucher_checkout'] ?? null;

        if (is_array($voucher_session) && !empty($voucher_session['id_voucher'])) {
            $id_voucher_session = (int)$voucher_session['id_voucher'];

            if ($id_voucher_session <= 0) {
                throw new Exception("Data voucher tidak valid.");
            }

            $stmt_voucher = mysqli_prepare($conn, "SELECT id_voucher, kode_voucher, nama_voucher, jenis_diskon, nilai_diskon, minimal_belanja, maksimal_diskon, tanggal_mulai, tanggal_berakhir, kuota, jumlah_digunakan, status FROM voucher WHERE id_voucher = ? LIMIT 1 FOR UPDATE");

            if (!$stmt_voucher) {
                throw new Exception("Gagal menyiapkan pemeriksaan voucher.");
            }

            mysqli_stmt_bind_param($stmt_voucher, "i", $id_voucher_session);
            mysqli_stmt_execute($stmt_voucher);
            $result_voucher = mysqli_stmt_get_result($stmt_voucher);
            $voucher = mysqli_fetch_assoc($result_voucher);
            mysqli_stmt_close($stmt_voucher);

            if (!$voucher) {
                throw new Exception("Voucher tidak ditemukan.");
            }
            if ($voucher['status'] !== 'Aktif') {
                throw new Exception("Voucher sudah tidak aktif.");
            }

            $sekarang = time();
            $tanggal_mulai = strtotime($voucher['tanggal_mulai']);
            $tanggal_berakhir = strtotime($voucher['tanggal_berakhir']);

            if ($sekarang < $tanggal_mulai) {
                throw new Exception("Voucher belum dapat digunakan.");
            }
            if ($sekarang > $tanggal_berakhir) {
                throw new Exception("Voucher sudah kedaluwarsa.");
            }
            if ((int)$voucher['kuota'] > 0 && (int)$voucher['jumlah_digunakan'] >= (int)$voucher['kuota']) {
                throw new Exception("Kuota voucher sudah habis.");
            }
            if ($subtotal_pesanan < (float)$voucher['minimal_belanja']) {
                throw new Exception("Minimal belanja untuk voucher ini adalah Rp " . number_format($voucher['minimal_belanja'], 0, ',', '.') . ".");
            }

            if ($voucher['jenis_diskon'] === 'Persen') {
                $diskon_voucher = $subtotal_pesanan * ((float)$voucher['nilai_diskon'] / 100);
                if ($voucher['maksimal_diskon'] !== null && $voucher['maksimal_diskon'] !== '' && (float)$voucher['maksimal_diskon'] > 0) {
                    $diskon_voucher = min($diskon_voucher, (float)$voucher['maksimal_diskon']);
                }
            } else {
                $diskon_voucher = (float)$voucher['nilai_diskon'];
            }

            $diskon_voucher = max(0, min($diskon_voucher, $subtotal_pesanan));
            $id_voucher = (int)$voucher['id_voucher'];
            $kode_voucher = $voucher['kode_voucher'];
        }

        /* VALIDASI ULANG METODE PENGIRIMAN DAN ONGKIR DARI DATABASE */
        $pilihan_checkout = $_SESSION['pengiriman_checkout'] ?? [
            'metode_pengiriman' => 'Pickup', 'metode_pembayaran' => 'QRIS', 'kelurahan' => '', 'alamat' => ''
        ];
        $metode_pengiriman = (string)($pilihan_checkout['metode_pengiriman'] ?? 'Pickup');
        $metode_pembayaran = (string)($pilihan_checkout['metode_pembayaran'] ?? 'QRIS');
        $kelurahan_pengiriman = trim((string)($pilihan_checkout['kelurahan'] ?? ''));
        $alamat_pengiriman = trim((string)($pilihan_checkout['alamat'] ?? ''));
        if (!in_array($metode_pengiriman, ['Pickup', 'Kurir'], true) || !in_array($metode_pembayaran, ['QRIS', 'COD'], true)) {
            throw new Exception('Pilihan pengiriman atau pembayaran tidak valid. Silakan ulangi checkout.');
        }
        $ongkir = 0.0;
        if ($metode_pengiriman === 'Kurir') {
            $kelurahan_valid = ['Kramat Jati','Batu Ampar','Balekambang','Kampung Tengah','Cililitan','Cawang'];
            if (!in_array($kelurahan_pengiriman, $kelurahan_valid, true)) throw new Exception('Kurir hanya tersedia untuk enam kelurahan di Kecamatan Kramat Jati.');
            if ($alamat_pengiriman === '' || mb_strlen($alamat_pengiriman) < 10) throw new Exception('Alamat kurir belum lengkap.');
            $stmt_tarif_order = mysqli_prepare($conn, "SELECT tarif FROM tarif_pengiriman_kelurahan WHERE kelurahan = ? AND aktif = 1 AND tarif > 0 LIMIT 1 FOR UPDATE");
            if (!$stmt_tarif_order) throw new Exception('Pengaturan tarif kurir belum tersedia. Jalankan migrasi database.');
            mysqli_stmt_bind_param($stmt_tarif_order, 's', $kelurahan_pengiriman);
            mysqli_stmt_execute($stmt_tarif_order);
            $tarif_order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_tarif_order));
            mysqli_stmt_close($stmt_tarif_order);
            if (!$tarif_order) throw new Exception('Kelurahan tujuan belum diaktifkan oleh admin.');
            $ongkir = (float)$tarif_order['tarif'];
        } else {
            $kelurahan_pengiriman = '';
            $alamat_pengiriman = '';
        }

        /* TOTAL AKHIR SUDAH TERMASUK ONGKIR */
        $total_harga = max(0, $subtotal_pesanan - $diskon_voucher) + $ongkir;

        /* NOMOR DAN STATUS PESANAN */
        $nomor_pesanan = 'PS-' . date('YmdHis') . '-' . rand(10, 99);
        $status_pesanan = $metode_pembayaran === 'COD' ? 'Diproses' : 'Menunggu Pembayaran';
        $status_pembayaran = $metode_pembayaran === 'COD' ? 'Belum Dibayar' : 'Menunggu Pembayaran';
        $status_pengiriman = $metode_pengiriman === 'Kurir' ? 'Menunggu Pengiriman' : 'Menunggu Diambil';
        $batas_ambil = ($metode_pembayaran === 'COD' && $metode_pengiriman === 'Pickup')
            ? date('Y-m-d 00:00:00', strtotime('tomorrow')) : '';

        if ($metode_pembayaran === 'COD') {
            $catatan = $metode_pengiriman === 'Pickup'
                ? 'Pesanan COD Pickup. Pembayaran dilakukan saat pengambilan pada hari pemesanan.'
                : 'Pesanan COD Kurir. Pembayaran dilakukan kepada kurir saat barang diterima.';
        } else {
            $catatan = 'Menunggu pembayaran QRIS.';
        }
        if ($id_voucher !== null) $catatan .= ' Voucher ' . $kode_voucher . ' diterapkan pada pesanan.';

        /* INSERT PESANAN DENGAN DATA KIRIM DAN COD */
        $stmt_pesanan = mysqli_prepare($conn, "INSERT INTO pesanan (nomor_pesanan,id_pelanggan,id_voucher,kode_voucher,diskon_voucher,tanggal_pesanan,total_harga,status_pesanan,catatan,metode_pengiriman,metode_pembayaran,kelurahan_pengiriman,alamat_pengiriman,ongkir,batas_ambil,status_pembayaran,status_pengiriman) VALUES (?, ?, NULLIF(?,0), NULLIF(?,''), ?, NOW(), ?, ?, ?, ?, ?, NULLIF(?,''), NULLIF(?,''), ?, NULLIF(?,''), ?, ?)");
        if (!$stmt_pesanan) throw new Exception('Gagal menyiapkan pesanan: ' . mysqli_error($conn));
        $id_voucher_param = (int)($id_voucher ?? 0);
        $kode_voucher_param = (string)($kode_voucher ?? '');
        mysqli_stmt_bind_param($stmt_pesanan, 'siisddssssssdsss', $nomor_pesanan, $id_pelanggan, $id_voucher_param, $kode_voucher_param, $diskon_voucher, $total_harga, $status_pesanan, $catatan, $metode_pengiriman, $metode_pembayaran, $kelurahan_pengiriman, $alamat_pengiriman, $ongkir, $batas_ambil, $status_pembayaran, $status_pengiriman);

        if (!mysqli_stmt_execute($stmt_pesanan)) {
            throw new Exception("Gagal membuat pesanan: " . mysqli_stmt_error($stmt_pesanan));
        }

        $id_pesanan = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt_pesanan);

        /* PREPARE DETAIL NON VARIAN */
        $stmt_detail_produk = mysqli_prepare($conn, "INSERT INTO detail_pesanan (id_pesanan, id_produk, id_varian, nama_varian, jumlah, harga, subtotal, catatan_produk) VALUES (?, ?, NULL, NULL, ?, ?, ?, ?)");

        if (!$stmt_detail_produk) {
            throw new Exception("Gagal menyiapkan detail pesanan produk.");
        }

        /* PREPARE DETAIL VARIAN */
        $stmt_detail_varian = mysqli_prepare($conn, "INSERT INTO detail_pesanan (id_pesanan, id_produk, id_varian, nama_varian, jumlah, harga, subtotal, catatan_produk) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

        if (!$stmt_detail_varian) {
            throw new Exception("Gagal menyiapkan detail pesanan varian.");
        }

        /* PREPARE STOK PRODUK */
        $stmt_stok_produk = mysqli_prepare($conn, "UPDATE produk SET stok = stok - ? WHERE id_produk = ? AND stok >= ?");

        if (!$stmt_stok_produk) {
            throw new Exception("Gagal menyiapkan update stok produk.");
        }

        /* PREPARE STOK VARIAN */
        $stmt_stok_varian = mysqli_prepare($conn, "UPDATE produk_varian SET stok = stok - ? WHERE id_varian = ? AND stok >= ?");

        if (!$stmt_stok_varian) {
            throw new Exception("Gagal menyiapkan update stok varian.");
        }

        /* DETAIL PESANAN DAN KURANGI STOK */
        foreach ($items_valid as $item) {
            $id_produk_item = (int)$item['id_produk'];
            $id_varian_item = (int)$item['id_varian'];
            $nama_varian_item = $item['nama_varian'];
            $jumlah_item = (int)$item['jumlah'];
            $harga_item = (float)$item['harga'];
            $subtotal_item = (float)$item['subtotal'];
            $note_key = $id_produk_item . ':' . $id_varian_item;
            $catatan_item = mb_substr(trim((string)($item['catatan_produk'] ?? ($_SESSION['catatan_checkout'][$note_key] ?? ''))), 0, 500);

            if ($id_varian_item > 0) {
                mysqli_stmt_bind_param($stmt_detail_varian, "iiisidds", $id_pesanan, $id_produk_item, $id_varian_item, $nama_varian_item, $jumlah_item, $harga_item, $subtotal_item, $catatan_item);

                if (!mysqli_stmt_execute($stmt_detail_varian)) {
                    throw new Exception("Gagal menyimpan detail pesanan varian.");
                }

                mysqli_stmt_bind_param($stmt_stok_varian, "iii", $jumlah_item, $id_varian_item, $jumlah_item);

                if (!mysqli_stmt_execute($stmt_stok_varian)) {
                    throw new Exception("Gagal memperbarui stok varian.");
                }
                if (mysqli_stmt_affected_rows($stmt_stok_varian) <= 0) {
                    throw new Exception("Stok varian tidak mencukupi.");
                }

                $produk_varian_sync[$id_produk_item] = true;
            } else {
                mysqli_stmt_bind_param($stmt_detail_produk, "iiidds", $id_pesanan, $id_produk_item, $jumlah_item, $harga_item, $subtotal_item, $catatan_item);

                if (!mysqli_stmt_execute($stmt_detail_produk)) {
                    throw new Exception("Gagal menyimpan detail pesanan.");
                }

                mysqli_stmt_bind_param($stmt_stok_produk, "iii", $jumlah_item, $id_produk_item, $jumlah_item);

                if (!mysqli_stmt_execute($stmt_stok_produk)) {
                    throw new Exception("Gagal memperbarui stok produk.");
                }
                if (mysqli_stmt_affected_rows($stmt_stok_produk) <= 0) {
                    throw new Exception("Stok produk tidak mencukupi.");
                }
            }
        }

        mysqli_stmt_close($stmt_detail_produk);
        mysqli_stmt_close($stmt_detail_varian);
        mysqli_stmt_close($stmt_stok_produk);
        mysqli_stmt_close($stmt_stok_varian);

        /* SINKRON STOK PRODUK BERVARIAN */
        if (!empty($produk_varian_sync)) {
            foreach (array_keys($produk_varian_sync) as $id_produk_sync) {
                $id_produk_sync = (int)$id_produk_sync;
                $stmt_sync = mysqli_prepare($conn, "UPDATE produk SET stok = (SELECT COALESCE(SUM(stok), 0) FROM produk_varian WHERE id_produk = ? AND status = 'Aktif'), stok_minimum = (SELECT COALESCE(SUM(stok_minimum), 0) FROM produk_varian WHERE id_produk = ? AND status = 'Aktif'), lokasi_rak = NULL WHERE id_produk = ?");

                if (!$stmt_sync) {
                    throw new Exception("Gagal menyiapkan sinkronisasi stok produk.");
                }

                mysqli_stmt_bind_param($stmt_sync, "iii", $id_produk_sync, $id_produk_sync, $id_produk_sync);

                if (!mysqli_stmt_execute($stmt_sync)) {
                    mysqli_stmt_close($stmt_sync);
                    throw new Exception("Gagal menyinkronkan stok produk.");
                }

                mysqli_stmt_close($stmt_sync);
            }
        }

        if ($metode_pembayaran === 'QRIS') {
            /* HANYA PESANAN QRIS YANG MEMANGGIL XENDIT */
            $xendit_qr = xendit_create_dynamic_qr($nomor_pesanan, (int)round($total_harga));
            $xendit_expiry = $xendit_qr['local_expires_at'] ?? null;
            if (!$xendit_expiry && !empty($xendit_qr['channel_properties']['expires_at'])) {
                $expiry_timestamp = strtotime($xendit_qr['channel_properties']['expires_at']);
                if ($expiry_timestamp) $xendit_expiry = date('Y-m-d H:i:s', $expiry_timestamp);
            }
            $payment_status_initial = 'PENDING';
            $stmt_payment = mysqli_prepare($conn, "INSERT INTO pembayaran_xendit (id_pesanan, reference_id, xendit_payment_request_id, qr_string, amount, payment_status, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if (!$stmt_payment) throw new Exception('Gagal menyiapkan penyimpanan data QRIS: ' . mysqli_error($conn));
            mysqli_stmt_bind_param($stmt_payment, 'isssdss', $id_pesanan, $nomor_pesanan, $xendit_qr['payment_request_id'], $xendit_qr['qr_string'], $total_harga, $payment_status_initial, $xendit_expiry);
            if (!mysqli_stmt_execute($stmt_payment)) throw new Exception('Gagal menyimpan data QRIS: ' . mysqli_stmt_error($stmt_payment));
            mysqli_stmt_close($stmt_payment);
        } elseif ($id_voucher !== null) {
            /* COD tidak menunggu webhook; kuota voucher dicatat saat pesanan dibuat. */
            $stmt_voucher_use = mysqli_prepare($conn, "UPDATE voucher SET jumlah_digunakan = jumlah_digunakan + 1 WHERE id_voucher = ? AND status = 'Aktif'");
            if (!$stmt_voucher_use) throw new Exception('Gagal memperbarui kuota voucher COD.');
            mysqli_stmt_bind_param($stmt_voucher_use, 'i', $id_voucher);
            if (!mysqli_stmt_execute($stmt_voucher_use)) throw new Exception('Gagal memperbarui kuota voucher COD.');
            mysqli_stmt_close($stmt_voucher_use);
        }

        /* COMMIT */
        if (!mysqli_commit($conn)) throw new Exception('Gagal menyelesaikan transaksi pesanan.');

        /* KOSONGKAN SESSION */
        $mode = $_SESSION['checkout_mode'] ?? 'langsung';
        if ($mode === 'keranjang') {
            $_SESSION['keranjang'] = [];
            $_SESSION['keranjang_varian'] = [];
        }
        unset($_SESSION['checkout_items'], $_SESSION['checkout_mode'], $_SESSION['voucher_checkout'], $_SESSION['catatan_checkout'], $_SESSION['pengiriman_checkout']);
        if ($metode_pembayaran === 'COD') {
            header('Location: detail_pesanan.php?id=' . (int)$id_pesanan . '&created=1');
        } else {
            header('Location: pembayaran.php?order_id=' . (int)$id_pesanan . '&created=1');
        }
        exit;
    } catch (Exception $e) {
        mysqli_rollback($conn);
        error_log('[RANITA QRIS] ' . $e->getMessage());
        $error = 'Pembayaran QRIS belum dapat diproses. Silakan coba kembali beberapa saat lagi atau hubungi admin.';
    }
}

if (!$existing_qris) {
/* AMBIL CHECKOUT */
$checkout_items = $_SESSION['checkout_items'] ?? [];
if (empty($checkout_items)) {
    header("Location: ../pages/katalog.php");
    exit;
}

/* DATA PRODUK CHECKOUT */
$produk_checkout = [];
$total = 0;

foreach ($checkout_items as $item) {
    $id_produk = (int)($item['id_produk'] ?? 0);
    $id_varian = (int)($item['id_varian'] ?? 0);
    $jumlah = (int)($item['jumlah'] ?? 0);

    if ($id_produk <= 0 || $jumlah <= 0) {
        continue;
    }

    /* PRODUK VARIAN */
    if ($id_varian > 0) {
        $stmt = mysqli_prepare($conn, "SELECT p.id_produk, p.nama_produk, p.gambar, k.nama_kategori, v.id_varian, v.nama_varian, v.harga, v.stok, (SELECT g.nama_gambar FROM produk_varian_gambar g WHERE g.id_varian = v.id_varian ORDER BY g.urutan ASC, g.id_gambar_varian ASC LIMIT 1) AS gambar_varian FROM produk p INNER JOIN produk_varian v ON v.id_produk = p.id_produk LEFT JOIN kategori k ON p.id_kategori = k.id_kategori WHERE p.id_produk = ? AND v.id_varian = ? AND v.status = 'Aktif' LIMIT 1");

        if (!$stmt) {
            continue;
        }

        mysqli_stmt_bind_param($stmt, "ii", $id_produk, $id_varian);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $produk = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if (!$produk) {
            continue;
        }

        $stok = (int)$produk['stok'];
        if ($stok <= 0) {
            continue;
        }
        if ($jumlah > $stok) {
            $jumlah = $stok;
        }
        if ($jumlah < 1) {
            continue;
        }

        $harga = (float)$produk['harga'];
        $subtotal = $harga * $jumlah;
        $produk['id_varian'] = (int)$produk['id_varian'];
        $produk['nama_varian'] = $produk['nama_varian'];
        $produk['gambar_checkout'] = !empty($produk['gambar_varian']) ? $produk['gambar_varian'] : $produk['gambar'];
        $produk['jumlah'] = $jumlah;
        $produk['harga'] = $harga;
        $produk['stok'] = $stok;
        $produk['subtotal'] = $subtotal;
        $produk_checkout[] = $produk;
        $total += $subtotal;
    } else {
        /* PRODUK TANPA VARIAN */
        $stmt = mysqli_prepare($conn, "SELECT produk.id_produk, produk.nama_produk, produk.harga, produk.stok, produk.gambar, kategori.nama_kategori FROM produk LEFT JOIN kategori ON produk.id_kategori = kategori.id_kategori WHERE produk.id_produk = ? LIMIT 1");

        if (!$stmt) {
            continue;
        }

        mysqli_stmt_bind_param($stmt, "i", $id_produk);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $produk = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if (!$produk) {
            continue;
        }

        $stok = (int)$produk['stok'];
        if ($stok <= 0) {
            continue;
        }
        if ($jumlah > $stok) {
            $jumlah = $stok;
        }
        if ($jumlah < 1) {
            continue;
        }

        $harga = (float)$produk['harga'];
        $subtotal = $harga * $jumlah;
        $produk['id_varian'] = 0;
        $produk['nama_varian'] = '';
        $produk['gambar_checkout'] = $produk['gambar'];
        $produk['jumlah'] = $jumlah;
        $produk['harga'] = $harga;
        $produk['stok'] = $stok;
        $produk['subtotal'] = $subtotal;
        $produk_checkout[] = $produk;
        $total += $subtotal;
    }
}

if (empty($produk_checkout)) {
    header("Location: ../pages/katalog.php");
    exit;
}

/* VOUCHER UNTUK TAMPILAN */
$diskon_voucher = 0;
$voucher_data = $_SESSION['voucher_checkout'] ?? null;

if (is_array($voucher_data) && !empty($voucher_data['id_voucher'])) {
    $id_voucher_tampilan = (int)$voucher_data['id_voucher'];
    $stmt_voucher_tampilan = mysqli_prepare($conn, "SELECT id_voucher, kode_voucher, nama_voucher, jenis_diskon, nilai_diskon, minimal_belanja, maksimal_diskon, tanggal_mulai, tanggal_berakhir, kuota, jumlah_digunakan, status FROM voucher WHERE id_voucher = ? LIMIT 1");

    $voucher_valid_tampilan = false;
    $voucher_tampilan = null;

    if ($stmt_voucher_tampilan) {
        mysqli_stmt_bind_param($stmt_voucher_tampilan, "i", $id_voucher_tampilan);
        mysqli_stmt_execute($stmt_voucher_tampilan);
        $result_voucher_tampilan = mysqli_stmt_get_result($stmt_voucher_tampilan);
        $voucher_tampilan = mysqli_fetch_assoc($result_voucher_tampilan);
        mysqli_stmt_close($stmt_voucher_tampilan);

        if ($voucher_tampilan) {
            $voucher_valid_tampilan = true;

            if ($voucher_tampilan['status'] !== 'Aktif') {
                $voucher_valid_tampilan = false;
            }
            if (time() < strtotime($voucher_tampilan['tanggal_mulai'])) {
                $voucher_valid_tampilan = false;
            }
            if (time() > strtotime($voucher_tampilan['tanggal_berakhir'])) {
                $voucher_valid_tampilan = false;
            }
            if ((int)$voucher_tampilan['kuota'] > 0 && (int)$voucher_tampilan['jumlah_digunakan'] >= (int)$voucher_tampilan['kuota']) {
                $voucher_valid_tampilan = false;
            }
            if ($total < (float)$voucher_tampilan['minimal_belanja']) {
                $voucher_valid_tampilan = false;
            }

            if ($voucher_valid_tampilan) {
                if ($voucher_tampilan['jenis_diskon'] === 'Persen') {
                    $diskon_voucher = $total * ((float)$voucher_tampilan['nilai_diskon'] / 100);

                    if ($voucher_tampilan['maksimal_diskon'] !== null && $voucher_tampilan['maksimal_diskon'] !== '' && (float)$voucher_tampilan['maksimal_diskon'] > 0) {
                        $diskon_voucher = min($diskon_voucher, (float)$voucher_tampilan['maksimal_diskon']);
                    }
                } else {
                    $diskon_voucher = (float)$voucher_tampilan['nilai_diskon'];
                }

                $diskon_voucher = min($diskon_voucher, $total);
            } else {
                $voucher_data = null;
                $diskon_voucher = 0;
                unset($_SESSION['voucher_checkout']);
            }
        }
    } else {
        $voucher_data = null;
        $diskon_voucher = 0;
        unset($_SESSION['voucher_checkout']);
    }
}

/* PILIHAN PENGIRIMAN UNTUK TAMPILAN DAN REKALKULASI ONGKIR */
$pengiriman_checkout = $_SESSION['pengiriman_checkout'] ?? ['metode_pengiriman'=>'Pickup','metode_pembayaran'=>'QRIS','kelurahan'=>'','alamat'=>''];
$metode_pengiriman_tampilan = $pengiriman_checkout['metode_pengiriman'] ?? 'Pickup';
$metode_pembayaran_tampilan = $pengiriman_checkout['metode_pembayaran'] ?? 'QRIS';
$kelurahan_tampilan = (string)($pengiriman_checkout['kelurahan'] ?? '');
$alamat_tampilan = (string)($pengiriman_checkout['alamat'] ?? '');
$ongkir_tampilan = 0.0;
if ($metode_pengiriman_tampilan === 'Kurir') {
    $st_tarif_tampilan = mysqli_prepare($conn, "SELECT tarif FROM tarif_pengiriman_kelurahan WHERE kelurahan = ? AND aktif = 1 AND tarif > 0 LIMIT 1");
    if ($st_tarif_tampilan) {
        mysqli_stmt_bind_param($st_tarif_tampilan, 's', $kelurahan_tampilan);
        mysqli_stmt_execute($st_tarif_tampilan);
        $rate_tampilan = mysqli_fetch_assoc(mysqli_stmt_get_result($st_tarif_tampilan));
        mysqli_stmt_close($st_tarif_tampilan);
        if ($rate_tampilan) $ongkir_tampilan = (float)$rate_tampilan['tarif'];
        else $error = 'Tarif untuk kelurahan tersebut tidak lagi aktif. Kembali ke checkout dan pilih alamat lain.';
    } else $error = 'Tabel tarif pengiriman belum tersedia. Jalankan migrasi database terlebih dahulu.';
}
$total_setelah_diskon = max(0, $total - $diskon_voucher) + $ongkir_tampilan;
} else {
    $checkout_items = [];
    $produk_checkout = [];
    $total = (float)$order_data['total_harga'];
    $diskon_voucher = 0;
    $voucher_data = null;
    $total_setelah_diskon = $total;
}
$payment_expired = $existing_qris && (strtoupper((string)($qris_data['payment_status'] ?? '')) === 'EXPIRED' || (!empty($qris_data['expires_at']) && strtotime($qris_data['expires_at']) <= time()));
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#123451">
<title>Pembayaran | Toko ATK &amp; Alat Jahit</title>
<style>
*{box-sizing:border-box}
html{width:100%;max-width:100%;overflow-x:hidden}
body{margin:0;min-width:0;width:100%;overflow-x:hidden}
.section{width:100%;max-width:1200px;margin:0 auto;padding:45px 20px 65px}
.section-heading{text-align:center;margin-bottom:25px}
.section-heading h1{color:#123451;margin:8px 0;font-size:32px}
.section-heading p{color:#66788a}
.muted{color:#66788a}
</style>
</head>
<body>
<?php require_once __DIR__ . "/includes/navbar.php"; ?>
<main>
<section class="section">
    <div class="section-heading">
        <span class="eyebrow">PEMBAYARAN</span>
        <h1>Pembayaran</h1>
        <p class="muted"><?= $existing_qris ? "Selesaikan pembayaran pesanan melalui QRIS." : (($metode_pembayaran_tampilan ?? "QRIS") === "COD" ? "Periksa ringkasan dan konfirmasi pesanan dengan pembayaran di tempat." : "Periksa pesanan dan lanjutkan pembayaran melalui QRIS.") ?></p>
    </div>

    <?php if ($error !== ''): ?>
    <div class="payment-error"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="payment-card">
        <?php foreach ($produk_checkout as $produk): ?>
        <div class="payment-product">
            <?php if (!empty($produk['gambar_checkout'])): ?>
                <?php
                $gambar_produk_checkout = !empty($produk['id_varian'])
                    ? "../../admin/assets/images/products/variants/" . $produk['gambar_checkout']
                    : "../../admin/assets/images/products/" . $produk['gambar_checkout'];
                ?>
                <img src="<?= htmlspecialchars($gambar_produk_checkout); ?>" alt="<?= htmlspecialchars($produk['nama_produk']); ?>">
            <?php endif; ?>

            <div>
                <span class="muted"><?= htmlspecialchars($produk['nama_kategori'] ?? 'Produk'); ?></span>
                <h2><?= htmlspecialchars($produk['nama_produk']); ?></h2>

                <?php if (!empty($produk['nama_varian'])): ?>
                <p class="variant-checkout">Varian: <strong><?= htmlspecialchars($produk['nama_varian']); ?></strong></p>
                <?php endif; ?>

                <p>Harga: <strong>Rp <?= number_format($produk['harga'], 0, ',', '.'); ?></strong></p>
                <p>Jumlah: <strong><?= (int)$produk['jumlah']; ?></strong></p>
                <p>Subtotal: <strong>Rp <?= number_format($produk['subtotal'], 0, ',', '.'); ?></strong></p>
                <?php if (!empty($produk['catatan_produk'])): ?><p>Catatan: <?= htmlspecialchars($produk['catatan_produk']); ?></p><?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if ($existing_qris): ?>
        <div class="payment-order-info">
            <div><span>Nomor Pesanan</span><strong><?= htmlspecialchars($qris_data['nomor_pesanan']); ?></strong></div>
            <?php if (!$payment_expired && !empty($qris_data['expires_at'])): ?>
            <div class="payment-deadline"><span>Batas pembayaran</span><strong><?= htmlspecialchars(date('d/m/Y', strtotime($qris_data['expires_at']))); ?> pukul <?= htmlspecialchars(date('H:i', strtotime($qris_data['expires_at']))); ?> WIB</strong></div>
            <?php endif; ?>
        </div>
        <?php if ($payment_expired): ?>
        <div class="payment-expired-alert"><strong>Masa pembayaran telah berakhir.</strong><span>Pesanan ini dibatalkan otomatis karena belum dibayar sampai akhir hari.</span></div>
        <?php else: ?>
        <div class="payment-deadline-note">Selesaikan pembayaran sebelum pukul 23.59 WIB hari ini. Pesanan yang belum dibayar sampai batas waktu akan dibatalkan otomatis.</div>
        <?php endif; ?>
        <?php endif; ?>

        <hr>

        <div class="payment-summary">
            <div class="payment-summary-row">
                <span><?= $existing_qris ? 'Jumlah Tagihan' : 'Subtotal Produk'; ?></span>
                <strong>Rp <?= number_format($total, 0, ',', '.'); ?></strong>
            </div>
            <?php if (!$existing_qris): ?>
            <div class="payment-summary-row"><span>Pengiriman</span><strong><?= $metode_pengiriman_tampilan === 'Kurir' ? 'Kurir — '.htmlspecialchars($kelurahan_tampilan) : 'Pickup di Toko'; ?></strong></div>
            <?php if ($metode_pengiriman_tampilan === 'Kurir'): ?><div class="payment-summary-row"><span>Ongkir</span><strong>Rp <?= number_format($ongkir_tampilan,0,',','.'); ?></strong></div><?php endif; ?>
            <div class="payment-summary-row"><span>Metode bayar</span><strong><?= htmlspecialchars($metode_pembayaran_tampilan); ?></strong></div>
            <?php if ($metode_pengiriman_tampilan === 'Kurir'): ?><div class="payment-summary-row"><span>Alamat tujuan</span><strong><?= htmlspecialchars($kelurahan_tampilan . ' — ' . $alamat_tampilan); ?></strong></div><?php endif; ?>
            <?php endif; ?>

            <?php if ($diskon_voucher > 0): ?>
            <div class="payment-summary-row discount">
                <span>
                    Diskon Voucher
                    <?php if (is_array($voucher_data) && !empty($voucher_data['kode_voucher'])): ?>
                    <small>(<?= htmlspecialchars($voucher_data['kode_voucher']); ?>)</small>
                    <?php endif; ?>
                </span>
                <strong>- Rp <?= number_format($diskon_voucher, 0, ',', '.'); ?></strong>
            </div>
            <?php endif; ?>

            <div class="payment-summary-divider"></div>
            <div class="payment-total">
                <span>Total Pembayaran</span>
                <strong>Rp <?= number_format($total_setelah_diskon, 0, ',', '.'); ?></strong>
            </div>
        </div>

        <div class="payment-method">
            <h2>Metode Pembayaran</h2>
            <div class="payment-box">
                <div class="qris-icon"><?= (!$existing_qris && $metode_pembayaran_tampilan === 'COD') ? 'COD' : 'QRIS'; ?></div>
                <div>
                    <?php if (!$existing_qris && $metode_pembayaran_tampilan === 'COD'): ?>
                    <strong>Bayar di Tempat (COD)</strong>
                    <p><?= $metode_pengiriman_tampilan === 'Kurir' ? 'Bayar langsung kepada kurir saat pesanan diterima.' : 'Bayar ketika mengambil pesanan di toko pada hari pemesanan. Pesanan yang tidak diambil sampai akhir hari akan dibatalkan otomatis.'; ?></p>
                    <?php else: ?>
                    <strong>Bayar dengan QRIS</strong>
                    <p>Scan QRIS menggunakan aplikasi mobile banking atau e-wallet yang mendukung QRIS.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="payment-actions">
            <a href="<?= $existing_qris ? 'pesanan.php' : ((($_SESSION['checkout_mode'] ?? '') === 'keranjang') ? 'keranjang.php' : '../pages/detail_produk.php?id=' . (int)($produk_checkout[0]['id_produk'] ?? 0)); ?>" class="btn-secondary">Kembali</a>
            <?php if ($existing_qris): ?>
                <?php if (!$payment_expired): ?>
                <button type="button" class="btn-primary" onclick="bukaQRIS()">Tampilkan QRIS</button>
                <?php else: ?>
                <a href="pesanan.php" class="btn-primary">Lihat Pesanan</a>
                <?php endif; ?>
            <?php else: ?>
                <form method="POST" class="create-qris-form">
                    <button type="submit" name="konfirmasi_pembayaran" value="1" class="btn-primary"><?= $metode_pembayaran_tampilan === 'COD' ? 'Buat Pesanan COD' : 'Bayar Sekarang'; ?></button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>
</main>

<div id="qrisModal" class="qris-modal">
    <div class="qris-modal-content">
        <button type="button" class="qris-close" onclick="tutupQRIS()">&times;</button>
        <h2>Scan QRIS</h2>
        <p class="qris-total">Total Pembayaran</p>
        <strong class="qris-price">Rp <?= number_format($total_setelah_diskon, 0, ',', '.'); ?></strong>

        <div class="qris-image">
            <?php if ($existing_qris && !$payment_expired && !empty($qris_data['qr_string'])): ?>
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=280x280&amp;data=<?= rawurlencode($qris_data['qr_string']); ?>" alt="Kode QR Pembayaran">
            <?php else: ?>
            <div style="padding:25px;color:#66788a"><?= $payment_expired ? 'Kode QR sudah kedaluwarsa.' : 'Kode QR belum tersedia.' ?></div>
            <?php endif; ?>
        </div>

        <p class="qris-info">Scan QRIS menggunakan aplikasi mobile banking atau e-wallet yang mendukung QRIS. Jangan tutup halaman sebelum status pembayaran diperbarui.</p>
        <?php if ($existing_qris && !$payment_expired): ?>
        <p style="font-size:12px;color:#66788a">Nomor pesanan: <?= htmlspecialchars($qris_data['reference_id']); ?></p>
        <p id="qrisStatusText" style="font-weight:700;color:#a66a00">Status: <?= htmlspecialchars($qris_data['payment_status']); ?></p>
        <button type="button" id="simulateXenditButton" class="btn-primary" style="margin:8px auto 18px;padding:12px 16px;display:block" onclick="simulasikanPembayaran()">Uji Pembayaran (Mode Pengembangan)</button>
        <p id="simulateMessage" style="font-size:12px;color:#66788a"></p>
        <?php endif; ?>

        <div id="paymentLoading" class="payment-loading">
            <div class="loading-spinner"></div>
            <strong>Menunggu pembayaran...</strong>
            <p>Sistem sedang memproses pembayaran.</p>
        </div>

        <div id="paymentSuccess" class="payment-success">
            <div class="success-icon">✓</div>
            <h3>Pembayaran Berhasil</h3>
            <p>Pembayaran telah berhasil dikonfirmasi.</p>
            <p class="success-redirect">Mengarahkan ke pesanan...</p>
        </div>


    </div>
</div>

<style>
.payment-card{max-width:900px;margin:30px auto;background:#fff;padding:35px;border-radius:18px;box-shadow:0 10px 30px rgba(0,0,0,.08)}
.payment-error{max-width:900px;margin:20px auto;padding:15px 20px;border-radius:10px;background:#fde7e7;color:#b23b3b}
.payment-product{display:flex;gap:25px;align-items:center;padding:20px 0;border-bottom:1px solid #e5e9ed}
.payment-product img{width:150px;height:150px;object-fit:contain;border-radius:12px;background:#f5f7fa}
.payment-product h2{color:#123451;margin:8px 0 12px}
.payment-product p{margin:6px 0}
.variant-checkout{color:#627d98}
.variant-checkout strong{color:#123451}
.payment-summary{margin-top:10px;margin-bottom:30px}
.payment-summary-row{display:flex;justify-content:space-between;align-items:center;gap:20px;padding:7px 0;font-size:15px}
.payment-summary-row span{color:#66788a}
.payment-summary-row strong{color:#123451}
.payment-summary-row small{color:#829ab1;font-size:12px}
.payment-summary-row.discount strong{color:#26734d}
.payment-summary-divider{height:1px;background:#e5e9ed;margin:12px 0}
.payment-card hr{margin:25px 0;border:0;border-top:1px solid #ddd}
.payment-total{display:flex;justify-content:space-between;align-items:center;gap:20px;font-size:20px;margin-bottom:30px}
.payment-total strong{color:#123451;font-size:27px}
.payment-method h2{color:#123451;margin-bottom:15px}
.payment-box{display:flex;align-items:center;gap:20px;padding:20px;background:#f5f7fa;border-radius:12px;border:1px solid #ddd}
.payment-box p{margin-top:8px;color:#66788a;line-height:1.5}
.qris-icon{background:#123451;color:#fff;font-weight:bold;font-size:20px;padding:15px 18px;border-radius:10px}
.payment-order-info{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:4px 0 16px}.payment-order-info>div{padding:14px 16px;border:1px solid #e6ebf0;border-radius:10px;background:#fbfcfd;min-width:0}.payment-order-info span{display:block;font-size:12px;color:#718397;margin-bottom:5px}.payment-order-info strong{display:block;color:#123451;overflow-wrap:anywhere}.payment-deadline-note{padding:13px 15px;background:#fff8e8;border:1px solid #f0dfb8;border-radius:10px;color:#795b24;line-height:1.6;font-size:13px;margin:12px 0 18px}.payment-expired-alert{display:flex;flex-direction:column;gap:5px;padding:14px 16px;background:#fff1f0;border:1px solid #f5c6c3;border-radius:10px;color:#9c2f2a;line-height:1.55;margin:12px 0 18px}.payment-actions{display:grid!important;grid-template-columns:minmax(120px,.8fr) minmax(180px,1.2fr);gap:14px;margin-top:28px;align-items:stretch;width:100%}.payment-actions>a,.payment-actions>form{display:flex!important;align-items:stretch!important;justify-content:stretch!important;min-width:0!important;width:100%!important;max-width:none!important;margin:0!important;float:none!important}.payment-actions a,.payment-actions button{appearance:none!important;-webkit-appearance:none!important;width:100%!important;min-width:0!important;max-width:none!important;min-height:54px!important;height:54px!important;box-sizing:border-box!important;display:flex!important;align-items:center!important;justify-content:center!important;text-align:center!important;padding:14px 18px!important;margin:0!important;border-radius:10px!important;text-decoration:none!important;font-weight:700!important;cursor:pointer!important;font-size:15px!important;line-height:1.2!important;white-space:normal!important}.create-qris-form{margin:0!important;padding:0!important;border:0!important}.create-qris-form button{width:100%!important}
.btn-secondary{background:#eef1f5;color:#123451;border:none}
.btn-primary{background:#123451;color:#fff;border:none}
.qris-modal{display:none;position:fixed;z-index:9999;inset:0;background:rgba(0,0,0,.65);justify-content:center;align-items:center;padding:20px}
.qris-modal-content{position:relative;width:100%;max-width:430px;max-height:95vh;overflow-y:auto;background:#fff;border-radius:18px;padding:30px;text-align:center;box-shadow:0 10px 40px rgba(0,0,0,.25)}
.qris-modal-content h2{color:#123451;margin-bottom:10px}
.qris-total{color:#66788a;margin-bottom:5px}
.qris-price{display:block;color:#123451;font-size:25px;margin-bottom:20px}
.qris-image{width:280px;height:280px;margin:0 auto 20px;display:flex;justify-content:center;align-items:center;background:#fff;border:1px solid #ddd;border-radius:12px;overflow:hidden}
.qris-image img{width:100%;height:100%;object-fit:contain}
.qris-info{color:#66788a;font-size:14px;line-height:1.5;margin-bottom:20px}
.qris-close{position:absolute;top:12px;right:15px;width:35px;height:35px;border:none;background:transparent;font-size:28px;color:#555;cursor:pointer}
.payment-loading{padding:15px 10px;color:#123451}
.payment-loading strong{display:block;margin-top:12px;font-size:15px}
.payment-loading p{margin-top:5px;color:#66788a;font-size:13px}
.loading-spinner{width:42px;height:42px;margin:auto;border:4px solid #e5e9ed;border-top:4px solid #123451;border-radius:50%;animation:spin 1s linear infinite}
@keyframes spin{from{transform:rotate(0deg)}to{transform:rotate(360deg)}}
.payment-success{display:none;padding:10px}
.success-icon{width:65px;height:65px;margin:0 auto 15px;display:flex;align-items:center;justify-content:center;border-radius:50%;background:#123451;color:#fff;font-size:35px;font-weight:bold}
.payment-success h3{color:#123451;margin-bottom:8px;font-size:21px}
.payment-success p{color:#66788a;font-size:14px}
.success-redirect{margin-top:8px;font-size:12px!important}
@media(max-width:768px){
    .section{padding:30px 14px 45px}
    .payment-card{width:100%;padding:22px;margin:20px auto}
    .payment-product{gap:16px}
    .payment-product img{max-width:100%}
    .payment-total strong{font-size:23px}
    .qris-modal{padding:12px}
    .qris-modal-content{padding:24px 16px;max-height:calc(100dvh - 24px)}
    .qris-image{max-width:100%;height:auto;aspect-ratio:1}
    .qris-image img{object-fit:contain}
}
@media(max-width:600px){
    .payment-card{padding:20px}
    .payment-product{flex-direction:column;align-items:flex-start}
    .payment-product img{width:100%;height:220px}
    .payment-summary-row{align-items:flex-start}
    .payment-total{flex-direction:column;align-items:flex-start}
    .payment-actions{grid-template-columns:1fr!important;gap:10px}.payment-actions>a,.payment-actions>form{width:100%!important}.payment-order-info{grid-template-columns:1fr}
    .payment-box{flex-direction:column;align-items:flex-start}
    .qris-image{width:250px;height:250px}
}
</style>

<script>
function bukaQRIS(){
    const modal=document.getElementById("qrisModal");
    if(modal) modal.style.display="flex";
}
function tutupQRIS(){
    const modal=document.getElementById("qrisModal");
    if(modal) modal.style.display="none";
}
<?php if ($existing_qris): ?>
const xenditOrderId = <?= (int)$order_data['id_pesanan']; ?>;
let xenditPollTimer = null;
async function simulasikanPembayaran(){
    const button = document.getElementById('simulateXenditButton');
    const message = document.getElementById('simulateMessage');
    if (button) button.disabled = true;
    if (message) message.textContent = 'Mengirim uji pembayaran...';
    try {
        const body = new URLSearchParams({order_id: String(xenditOrderId)});
        const response = await fetch('xendit-simulate.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body});
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'Simulasi gagal');
        if (message) message.textContent = data.message || 'Simulasi terkirim. Menunggu webhook.';
        cekStatusPembayaran();
    } catch (error) {
        if (message) message.textContent = error.message;
        if (button) button.disabled = false;
    }
}
async function cekStatusPembayaran(){
    try {
        const response = await fetch('xendit-status.php?order_id=' + encodeURIComponent(xenditOrderId), {cache:'no-store'});
        const data = await response.json();
        const statusText = document.getElementById('qrisStatusText');
        const loading = document.getElementById('paymentLoading');
        const success = document.getElementById('paymentSuccess');
        if (statusText && data.payment_status) statusText.textContent = 'Status: ' + data.payment_status;
        if (data.payment_status === 'SUCCEEDED' || data.payment_status === 'COMPLETED') {
            if (loading) loading.style.display = 'none';
            if (success) success.style.display = 'block';
            if (statusText) statusText.textContent = 'Pembayaran berhasil dikonfirmasi.';
            if (xenditPollTimer) clearInterval(xenditPollTimer);
            setTimeout(() => { window.location.href = 'pesanan.php?success=1'; }, 2200);
        } else if (data.payment_status === 'EXPIRED' || data.payment_status === 'FAILED') {
            if (loading) loading.style.display = 'none';
            if (statusText) statusText.textContent = 'Pembayaran ' + data.payment_status + '. Silakan buat pesanan baru.';
            if (xenditPollTimer) clearInterval(xenditPollTimer);
        }
    } catch (e) {
        // Polling akan mencoba kembali pada interval berikutnya.
    }
}
document.addEventListener('DOMContentLoaded', function(){
    <?php if (!$payment_expired): ?>
    bukaQRIS();
    cekStatusPembayaran();
    xenditPollTimer = setInterval(cekStatusPembayaran, 5000);
    <?php endif; ?>
});
<?php endif; ?>
const modalNode = document.getElementById("qrisModal");
if(modalNode) modalNode.addEventListener("click",function(event){
    if(event.target===this) tutupQRIS();
});
</script>
<?php require_once __DIR__ . "/includes/footer.php"; ?>
</body>
</html>