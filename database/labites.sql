-- Database Labites: toko kue pre-order
-- Impor file ini melalui phpMyAdmin atau MySQL CLI.

CREATE DATABASE IF NOT EXISTS `labites_db`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `labites_db`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `payment_settings`;
DROP TABLE IF EXISTS `store_settings`;
DROP TABLE IF EXISTS `resellers`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `admins`;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `admins` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nama` VARCHAR(100) NOT NULL,
    `username` VARCHAR(50) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_admins_username` (`username`)
) ENGINE=InnoDB;

CREATE TABLE `categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nama` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(100) NOT NULL,
    `deskripsi` VARCHAR(255) NULL,
    `aktif` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categories_nama` (`nama`),
    UNIQUE KEY `uq_categories_slug` (`slug`)
) ENGINE=InnoDB;

CREATE TABLE `products` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nama` VARCHAR(150) NOT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `kategori` VARCHAR(100) NULL,
    `berat_varian` VARCHAR(100) NULL,
    `badge` VARCHAR(80) NULL,
    `harga` DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 0.00,
    `harga_reseller` DECIMAL(12,2) UNSIGNED NULL,
    `deskripsi` TEXT NULL,
    `gambar` VARCHAR(255) NULL,
    `status_po` ENUM('tersedia', 'tutup') NOT NULL DEFAULT 'tersedia',
    `aktif` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_products_category_id` (`category_id`),
    KEY `idx_products_status_po` (`status_po`),
    CONSTRAINT `chk_products_harga` CHECK (`harga` >= 0),
    CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE `resellers` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nama_reseller` VARCHAR(120) NOT NULL,
    `kode_reseller` VARCHAR(50) NOT NULL,
    `no_wa` VARCHAR(25) NOT NULL,
    `alamat_default` TEXT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
    `catatan` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_resellers_kode` (`kode_reseller`),
    KEY `idx_resellers_status` (`status_aktif`)
) ENGINE=InnoDB;

CREATE TABLE `orders` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kode_pesanan` VARCHAR(30) NOT NULL,
    `nama_pelanggan` VARCHAR(120) NOT NULL,
    `no_wa` VARCHAR(25) NOT NULL,
    `alamat_pengiriman` TEXT NOT NULL,
    `catatan` TEXT NULL,
    `total_harga` DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 0.00,
    `status_pesanan` ENUM('menunggu', 'diproses', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'menunggu',
    `tipe_pesanan` ENUM('customer', 'reseller') NOT NULL DEFAULT 'customer',
    `reseller_id` INT UNSIGNED NULL,
    `status_pembayaran` ENUM('belum_bayar', 'menunggu_verifikasi', 'terverifikasi', 'ditolak') NOT NULL DEFAULT 'belum_bayar',
    `bukti_pembayaran` VARCHAR(255) NULL,
    `tanggal_pesan` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_orders_kode_pesanan` (`kode_pesanan`),
    KEY `idx_orders_status_pesanan` (`status_pesanan`),
    KEY `idx_orders_tanggal_pesan` (`tanggal_pesan`),
    KEY `idx_orders_tipe_pesanan` (`tipe_pesanan`),
    KEY `idx_orders_reseller_id` (`reseller_id`),
    CONSTRAINT `fk_orders_reseller` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT `chk_orders_total_harga` CHECK (`total_harga` >= 0)
) ENGINE=InnoDB;

CREATE TABLE `payment_settings` (
    `id` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `nama_bank` VARCHAR(100) NULL,
    `nomor_rekening` VARCHAR(100) NULL,
    `atas_nama` VARCHAR(120) NULL,
    `qris_image` VARCHAR(255) NULL,
    `catatan` TEXT NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB;

INSERT INTO `payment_settings` (`id`) VALUES (1);

CREATE TABLE `store_settings` (
    `setting_key` VARCHAR(80) NOT NULL,
    `setting_value` TEXT NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB;

INSERT INTO `store_settings` (`setting_key`, `setting_value`) VALUES
('hero_badge', 'BATCH PRE-ORDER MINGGU INI: DIBUKA'),
('hero_title', 'Baked Fresh to Order,|Crafted with Joy.'),
('hero_description', 'Koleksi kue kering artisan, dessert premium, dan hampers eksklusif yang dipanggang khusus sesuai pesanan Anda. Tanpa stok lama, hanya keharuman mentega pilihan di setiap gigitan.'),
('preorder_notice', 'Fresh baked by pre-order untuk setiap momen manis Anda.'),
('about_title', 'Kehangatan Dapur Rumah dengan Standar Kualitas Butik.'),
('about_description', 'Berawal dari kecintaan meracik kue kering dan dessert untuk orang terdekat, Labites hadir dengan filosofi sederhana: kue terbaik adalah kue yang baru saja keluar dari oven saat dipesan. Kami menerapkan sistem Pre-Order secara eksklusif dengan bahan pilihan dan kemasan elegan untuk hantaran berkesan.'),
('operational_info', 'Dapur Produksi: Jakarta Selatan & Sekitarnya'),
('whatsapp', '+62 812-8899-2026'),
('store_address', 'Jakarta Selatan & Sekitarnya'),
('store_hours', 'Jadwal Pengiriman PO: Selasa, Kamis & Sabtu'),
('footer_description', 'Artisanal bakery spesialis kue kering premium, dessert homemade, dan hampers eksklusif berbasis Pre-Order. Dipanggang segar untuk merayakan setiap momen manis Anda.'),
('hero_image', ''),
('hero_layout', 'split'),
('catalog_columns', '3'),
('show_announcement', '1'),
('show_operations', '1'),
('color_preset', 'labites')
ON DUPLICATE KEY UPDATE `setting_key` = VALUES(`setting_key`);

CREATE TABLE `order_items` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `qty` SMALLINT UNSIGNED NOT NULL,
    `harga_satuan` DECIMAL(12,2) UNSIGNED NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_order_items_order_product` (`order_id`, `product_id`),
    KEY `idx_order_items_product_id` (`product_id`),
    CONSTRAINT `fk_order_items_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_order_items_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `chk_order_items_qty` CHECK (`qty` > 0),
    CONSTRAINT `chk_order_items_harga` CHECK (`harga_satuan` >= 0)
) ENGINE=InnoDB;

-- Akun contoh: username admin, password password.
-- Pada aplikasi produksi, ganti password ini dan selalu gunakan password_hash().
INSERT INTO `admins` (`nama`, `username`, `password`) VALUES
('Administrator Labites', 'admin', '$2y$10$bFi0kSlUXRqXoMQMV6uI4uc84V4R0tIliORFGEovgRHBFIzwK7K9i');

INSERT INTO `categories` (`nama`, `slug`, `deskripsi`) VALUES
('Kue Kering', 'kue_kering', 'Cookies artisan dan kue kering premium.'),
('Dessert', 'dessert', 'Dessert homemade yang dibuat fresh.'),
('Hampers', 'hampers', 'Paket bingkisan manis untuk berbagai momen.');

INSERT INTO `products` (`nama`, `category_id`, `kategori`, `berat_varian`, `badge`, `harga`, `deskripsi`, `gambar`, `status_po`) VALUES
('Nastar Butter', 1, 'kue_kering', 'Toples 500 gram', 'Best Seller', 85000.00, 'Nastar lembut dengan selai nanas homemade dalam toples 500 gram.', 'nastar-butter.jpg', 'tersedia'),
('Cookies Cokelat Almond', 1, 'kue_kering', 'Toples 500 gram', 'Signature', 90000.00, 'Cookies renyah dengan dark chocolate dan almond panggang.', 'cookies-cokelat-almond.jpg', 'tersedia'),
('Matcha Dessert Box', 2, 'dessert', 'Dessert Box', 'Fresh Chilled', 55000.00, 'Dessert box matcha creamy dengan crumble dan lapisan sponge.', 'matcha-dessert-box.jpg', 'tersedia'),
('Tiramisu Cup', 2, 'dessert', 'Cup', 'Fresh Chilled', 45000.00, 'Tiramisu lembut dalam cup, cocok untuk hadiah atau acara kecil.', 'tiramisu-cup.jpg', 'tersedia'),
('Hampers Sweet Celebration', 3, 'hampers', '3 Jar + Hardbox', 'Most Gifted', 275000.00, 'Paket hampers berisi cookies, dessert cup, kartu ucapan, dan pita.', 'hampers-sweet-celebration.jpg', 'tersedia'),
('Hampers Lebaran Premium', 3, 'hampers', '3 Jar + Hardbox', 'Premium Gift', 350000.00, 'Hampers premium berisi tiga varian kue kering dan kemasan eksklusif.', 'hampers-lebaran-premium.jpg', 'tutup');
