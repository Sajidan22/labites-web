<?php
declare(strict_types=1);

/**
 * Koneksi database Labites menggunakan MySQLi.
 *
 * Nilai environment yang didukung:
 * DB_HOST, DB_PORT, DB_NAME, DB_USER, dan DB_PASS.
 * Fallback di bawah cocok untuk instalasi XAMPP standar.
 */
$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = (int) (getenv('DB_PORT') ?: 3306);
$dbName = getenv('DB_NAME') ?: 'labites_db';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName, $dbPort);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $exception) {
    error_log('Koneksi database Labites gagal: ' . $exception->getMessage());
    http_response_code(500);
    exit('Koneksi database gagal.');
}

/** Ensure the payment workflow can run on an existing installation too. */
function ensure_payment_schema(mysqli $conn): void
{
    $conn->query("CREATE TABLE IF NOT EXISTS payment_settings (
        id TINYINT UNSIGNED NOT NULL DEFAULT 1,
        nama_bank VARCHAR(100) NULL,
        nomor_rekening VARCHAR(100) NULL,
        atas_nama VARCHAR(120) NULL,
        qris_image VARCHAR(255) NULL,
        catatan TEXT NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB");
    $conn->query("INSERT IGNORE INTO payment_settings (id) VALUES (1)");

    $columns = [];
    $result = $conn->query('SHOW COLUMNS FROM orders');
    while ($column = $result->fetch_assoc()) $columns[$column['Field']] = true;
    if (!isset($columns['alamat_pengiriman'])) $conn->query("ALTER TABLE orders ADD COLUMN alamat_pengiriman TEXT NULL AFTER no_wa");
    if (!isset($columns['status_pembayaran'])) $conn->query("ALTER TABLE orders ADD COLUMN status_pembayaran ENUM('belum_bayar','menunggu_verifikasi','terverifikasi','ditolak') NOT NULL DEFAULT 'belum_bayar' AFTER status_pesanan");
    if (!isset($columns['bukti_pembayaran'])) $conn->query("ALTER TABLE orders ADD COLUMN bukti_pembayaran VARCHAR(255) NULL AFTER status_pembayaran");
}

ensure_payment_schema($conn);

// Gunakan $conn->prepare(...) untuk seluruh query yang menerima input pengguna.
