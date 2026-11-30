# Integrasi Xendit QRIS Sandbox

Project ini menggunakan **Xendit Payments API v3** dan metode **QRIS saja**.

## 1. Import database
- Buka phpMyAdmin.
- Pilih database `project_atk_jahit`.
- Import file `database/project_atk_jahit.sql`.
- Jika database lama sudah terlanjur di-import, jalankan sekali `database/xendit_qris_migration.sql`.

## 2. Isi kredensial Xendit
- Masuk ke Xendit Dashboard dan aktifkan **Test Mode**.
- Buat Secret API Key dengan izin Money-in Write.
- Buka `config/xendit.php`.
- Isi `secret_api_key` dengan API Key Test Mode (`xnd_development_...`).
- Isi `callback_token` dengan token webhook dari pengaturan webhook Xendit.
- Jangan pernah menggunakan Live API Key untuk pengujian.

## 3. Aktifkan cURL di XAMPP
- Buka `C:\xampp\php\php.ini`.
- Cari `;extension=curl`, hapus tanda `;` sehingga menjadi `extension=curl`.
- Restart Apache.
- Pastikan `php -m` menampilkan `curl`.

## 4. Atur webhook
Webhook Xendit harus dapat diakses dari internet. Untuk localhost, jalankan ngrok:
`ngrok http 80`

Atur endpoint **Payment Requests v3 - Payment Status** dan **Payment Requests v3 - Payment Request Status** pada Dashboard Xendit ke URL yang sama:
`https://ALAMAT-NGROK/project-atk-jahit/xendit-webhook.php`

Salin callback token Xendit ke `callback_token` pada `config/xendit.php`. Gunakan tombol Test & Save di dashboard. Endpoint mengharapkan header `x-callback-token`.

## 5. Uji transaksi
- Login sebagai pelanggan.
- Tambahkan produk ke keranjang dan lanjutkan checkout.
- Klik **Bayar Sekarang**.
- QRIS dinamis akan tampil di popup.
- Karena ini Test Mode, gunakan tombol **Simulasikan Pembayaran (Sandbox)** pada popup. Xendit akan mengirim webhook; status pesanan berubah menjadi `Diproses` setelah webhook `payment.capture` berhasil diterima.

## Catatan penting
- QRIS dibuat melalui `POST /v3/payment_requests` dengan `channel_code: QRIS` dan API version `2024-11-11`.
- QRIS Test Mode bukan transaksi uang sungguhan.
- Status pembayaran hanya berubah menjadi berhasil setelah webhook tervalidasi, bukan karena tombol di browser.
- Untuk keamanan, jangan membagikan Secret API Key di chat atau mengunggahnya ke GitHub.
- QR gambar dirender dari QR string yang diterima dari Xendit menggunakan layanan QR image pihak ketiga. Jangan masukkan data rahasia ke dalam QR string.


## Catatan QR image
QR string dari Xendit ditampilkan sebagai gambar menggunakan layanan QR image `api.qrserver.com`. Pastikan browser pelanggan dapat mengakses layanan tersebut. QR string bukan API key, tetapi tetap hanya tampilkan pada halaman pesanan milik pelanggan terkait.
