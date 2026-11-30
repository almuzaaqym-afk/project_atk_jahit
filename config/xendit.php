<?php
/**
 * Konfigurasi Xendit QRIS Sandbox menggunakan Payments API v3.
 * Isi secret_api_key dan callback_token dari Dashboard Xendit TEST MODE.
 * Jangan gunakan API key Live Mode pada konfigurasi ini.
 */
return [
    'environment' => 'test',
    'base_url' => 'https://api.xendit.co',
    'secret_api_key' => 'xnd_development_1fato64EL5rGljodApsyYF2PWKmQN2ZyryCBlEkj6pPMtwsJ7uKtc1jXqHrhNn', // xnd_development_... (Test Mode)
    'callback_token' => 'ejxcdZK0vqNR4MwGyAvp79lfM1SMx9XHzGWFyaHRmqOxN89j', // Token QR Code callback dari Dashboard Xendit
    'qr_expiry_minutes' => 30,
];
