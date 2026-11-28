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

// Gunakan $conn->prepare(...) untuk seluruh query yang menerima input pengguna.
