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
    $conn->query("CREATE TABLE IF NOT EXISTS store_settings (
        setting_key VARCHAR(80) NOT NULL,
        setting_value TEXT NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (setting_key)
    ) ENGINE=InnoDB");
    $defaultSettings = [
        'hero_badge' => 'BATCH PRE-ORDER MINGGU INI: DIBUKA',
        'hero_title' => 'Baked Fresh to Order,|Crafted with Joy.',
        'hero_description' => 'Koleksi kue kering artisan, dessert premium, dan hampers eksklusif yang dipanggang khusus sesuai pesanan Anda. Tanpa stok lama, hanya keharuman mentega pilihan di setiap gigitan.',
        'preorder_notice' => 'Fresh baked by pre-order untuk setiap momen manis Anda.',
        'about_title' => 'Kehangatan Dapur Rumah dengan Standar Kualitas Butik.',
        'about_description' => 'Berawal dari kecintaan meracik kue kering dan dessert untuk orang terdekat, Labites hadir dengan filosofi sederhana: kue terbaik adalah kue yang baru saja keluar dari oven saat dipesan. Kami menerapkan sistem Pre-Order secara eksklusif dengan bahan pilihan dan kemasan elegan untuk hantaran berkesan.',
        'operational_info' => 'Dapur Produksi: Jakarta Selatan & Sekitarnya',
        'whatsapp' => '+62 812-8899-2026',
        'store_address' => 'Jakarta Selatan & Sekitarnya',
        'store_hours' => 'Jadwal Pengiriman PO: Selasa, Kamis & Sabtu',
        'footer_description' => 'Artisanal bakery spesialis kue kering premium, dessert homemade, dan hampers eksklusif berbasis Pre-Order. Dipanggang segar untuk merayakan setiap momen manis Anda.',
        'hero_image' => '',
        'hero_layout' => 'split',
        'catalog_columns' => '3',
        'show_announcement' => '1',
        'show_operations' => '1',
        'color_preset' => 'labites'
    ];
    $settingStatement = $conn->prepare('INSERT IGNORE INTO store_settings (setting_key, setting_value) VALUES (?, ?)');
    foreach ($defaultSettings as $key => $value) { $settingStatement->bind_param('ss', $key, $value); $settingStatement->execute(); }
    $settingStatement->close();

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

    $conn->query("CREATE TABLE IF NOT EXISTS resellers (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        nama_reseller VARCHAR(120) NOT NULL,
        kode_reseller VARCHAR(50) NOT NULL,
        no_wa VARCHAR(25) NOT NULL,
        alamat_default TEXT NULL,
        password_hash VARCHAR(255) NOT NULL,
        status_aktif TINYINT(1) NOT NULL DEFAULT 1,
        catatan TEXT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id), UNIQUE KEY uq_resellers_kode (kode_reseller), KEY idx_resellers_status (status_aktif)
    ) ENGINE=InnoDB");

    $productColumns = [];
    $result = $conn->query('SHOW COLUMNS FROM products');
    while ($column = $result->fetch_assoc()) $productColumns[$column['Field']] = true;
    if (!isset($productColumns['harga_reseller'])) $conn->query("ALTER TABLE products ADD COLUMN harga_reseller DECIMAL(12,2) UNSIGNED NULL AFTER harga");

    $orderColumns = [];
    $result = $conn->query('SHOW COLUMNS FROM orders');
    while ($column = $result->fetch_assoc()) $orderColumns[$column['Field']] = true;
    if (!isset($orderColumns['tipe_pesanan'])) $conn->query("ALTER TABLE orders ADD COLUMN tipe_pesanan ENUM('customer','reseller') NOT NULL DEFAULT 'customer' AFTER status_pesanan");
    if (!isset($orderColumns['reseller_id'])) $conn->query("ALTER TABLE orders ADD COLUMN reseller_id INT UNSIGNED NULL AFTER tipe_pesanan");
}

ensure_payment_schema($conn);

// Gunakan $conn->prepare(...) untuk seluruh query yang menerima input pengguna.
