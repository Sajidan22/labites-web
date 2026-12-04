<?php
require_once __DIR__ . '/auth.php';
require_admin();
$adminFlash = $_SESSION['admin_flash'] ?? null;
unset($_SESSION['admin_flash']);
?><!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= admin_e($pageTitle ?? 'Admin') ?> · Labites</title><link rel="stylesheet" href="style.css"></head>
<body>
<aside class="sidebar">
    <a class="admin-brand" href="index.php" aria-label="LABITES Admin"><svg viewBox="0 0 265 68" role="img" aria-label="LABITES — Bite The Joy"><text x="2" y="42" fill="#D5E288" font-family="Georgia, serif" font-weight="900" font-size="42" letter-spacing="2.5">LABITES</text><circle cx="3.5" cy="24" r="4.2" fill="#2A351E"/><circle cx="3.5" cy="31" r="4.2" fill="#2A351E"/><circle cx="238" cy="14" r="6.5" stroke="#D5E288" stroke-width="1.4"/><text x="234.8" y="17.2" fill="#D5E288" font-family="sans-serif" font-weight="700" font-size="9">R</text><line x1="2" y1="49" x2="230" y2="49" stroke="#D5E288" stroke-width="1.8"/><text x="142" y="62" fill="#D5E288" font-family="Arial, sans-serif" font-weight="500" font-size="9.5" letter-spacing="2.8">BITE THE JOY</text></svg></a>
    <p class="side-label">Workspace</p>
    <nav>
        <a class="<?= ($activePage ?? '') === 'dashboard' ? 'active' : '' ?>" href="index.php">◈ <span>Dashboard</span></a>
        <a class="<?= ($activePage ?? '') === 'products' ? 'active' : '' ?>" href="products.php">◇ <span>Produk</span></a>
        <a class="<?= ($activePage ?? '') === 'categories' ? 'active' : '' ?>" href="categories.php">▦ <span>Kategori</span></a>
        <a class="<?= ($activePage ?? '') === 'orders' ? 'active' : '' ?>" href="orders.php">◌ <span>Pesanan</span></a>
        <a class="<?= ($activePage ?? '') === 'reports' ? 'active' : '' ?>" href="reports.php">▥ <span>Laporan Penjualan</span></a>
        <a class="<?= ($activePage ?? '') === 'payment-settings' ? 'active' : '' ?>" href="payment-settings.php">$ <span>Pembayaran</span></a>
        <a class="<?= ($activePage ?? '') === 'resellers' ? 'active' : '' ?>" href="resellers.php">◉ <span>Reseller</span></a>
        <a class="<?= ($activePage ?? '') === 'storefront-settings' ? 'active' : '' ?>" href="storefront-settings.php"><svg aria-hidden="true" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16v16H4z"/><path d="M8 8h8M8 12h8M8 16h5"/></svg> <span>Konten Customer</span></a>
    </nav>
    <a class="store-link" href="../index.php">↗ Lihat toko</a>
    <a class="logout" href="logout.php">Keluar</a>
</aside>
<main class="admin-main">
<header class="admin-top"><div><p class="eyebrow">Labites admin</p><h1><?= admin_e($pageTitle ?? 'Dashboard') ?></h1></div><div class="admin-user"><span><?= admin_e($_SESSION['admin_name'] ?? 'Admin') ?></span><a href="logout.php">Keluar</a></div></header>
<?php if ($adminFlash): ?><div class="alert <?= admin_e($adminFlash['type']) ?>"><?= admin_e($adminFlash['message']) ?></div><?php endif; ?>
