-- Jalankan sekali pada database project_atk_jahit (phpMyAdmin > SQL).
CREATE TABLE IF NOT EXISTS pembayaran_xendit (
    id_pembayaran INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_pesanan INT(11) NOT NULL,
    reference_id VARCHAR(100) NOT NULL,
    xendit_payment_request_id VARCHAR(100) NOT NULL,
    qr_string TEXT NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    payment_status VARCHAR(30) NOT NULL DEFAULT 'PENDING',
    expires_at DATETIME NULL,
    paid_at DATETIME NULL,
    callback_payload LONGTEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_pembayaran),
    UNIQUE KEY uq_pembayaran_xendit_reference (reference_id),
    UNIQUE KEY uq_pembayaran_xendit_request (xendit_payment_request_id),
    KEY idx_pembayaran_xendit_pesanan (id_pesanan),
    CONSTRAINT fk_pembayaran_xendit_pesanan
        FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
