-- Database Labites: toko kue pre-order
-- Impor file ini melalui phpMyAdmin atau MySQL CLI.

CREATE DATABASE IF NOT EXISTS `labites_db`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `labites_db`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `products`;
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

CREATE TABLE `products` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nama` VARCHAR(150) NOT NULL,
    `kategori` ENUM('kue_kering', 'dessert', 'hampers') NOT NULL,
    `harga` DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 0.00,
    `deskripsi` TEXT NULL,
    `gambar` VARCHAR(255) NULL,
    `status_po` ENUM('tersedia', 'tutup') NOT NULL DEFAULT 'tersedia',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_products_kategori` (`kategori`),
    KEY `idx_products_status_po` (`status_po`),
    CONSTRAINT `chk_products_harga` CHECK (`harga` >= 0)
) ENGINE=InnoDB;

CREATE TABLE `orders` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kode_pesanan` VARCHAR(30) NOT NULL,
    `nama_pelanggan` VARCHAR(120) NOT NULL,
    `no_wa` VARCHAR(25) NOT NULL,
    `catatan` TEXT NULL,
    `total_harga` DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 0.00,
    `status_pesanan` ENUM('menunggu', 'diproses', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'menunggu',
    `tanggal_pesan` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_orders_kode_pesanan` (`kode_pesanan`),
    KEY `idx_orders_status_pesanan` (`status_pesanan`),
    KEY `idx_orders_tanggal_pesan` (`tanggal_pesan`),
    CONSTRAINT `chk_orders_total_harga` CHECK (`total_harga` >= 0)
) ENGINE=InnoDB;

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

INSERT INTO `products` (`nama`, `kategori`, `harga`, `deskripsi`, `gambar`, `status_po`) VALUES
('Nastar Butter', 'kue_kering', 85000.00, 'Nastar lembut dengan selai nanas homemade dalam toples 500 gram.', 'nastar-butter.jpg', 'tersedia'),
('Cookies Cokelat Almond', 'kue_kering', 90000.00, 'Cookies renyah dengan dark chocolate dan almond panggang.', 'cookies-cokelat-almond.jpg', 'tersedia'),
('Matcha Dessert Box', 'dessert', 55000.00, 'Dessert box matcha creamy dengan crumble dan lapisan sponge.', 'matcha-dessert-box.jpg', 'tersedia'),
('Tiramisu Cup', 'dessert', 45000.00, 'Tiramisu lembut dalam cup, cocok untuk hadiah atau acara kecil.', 'tiramisu-cup.jpg', 'tersedia'),
('Hampers Sweet Celebration', 'hampers', 275000.00, 'Paket hampers berisi cookies, dessert cup, kartu ucapan, dan pita.', 'hampers-sweet-celebration.jpg', 'tersedia'),
('Hampers Lebaran Premium', 'hampers', 350000.00, 'Hampers premium berisi tiga varian kue kering dan kemasan eksklusif.', 'hampers-lebaran-premium.jpg', 'tutup');
