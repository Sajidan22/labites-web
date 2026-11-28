<?php
session_start();

require_once __DIR__ . '/../config/database.php';

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka)
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

if (empty($_SESSION['keranjang']) || empty($_SESSION['checkout'])) {
    header('Location: index.php');
    exit;
}

$checkout = $_SESSION['checkout'];
$keranjang = $_SESSION['keranjang'];

$ids = array_keys($keranjang);
$placeholders = implode(',', array_fill(0, count($ids), '?'));

$stmt = $pdo->prepare("
    SELECT id, name, price, stock
    FROM products
    WHERE id IN ($placeholders)
    AND is_active = 1
");

$stmt->execute($ids);
$produk = $stmt->fetchAll();

if (count($produk) !== count($keranjang)) {
    exit('Produk tidak tersedia. Silakan periksa kembali keranjang.');
}

$total = 0;

foreach ($produk as $item) {
    $jumlah = (int)$keranjang[$item['id']];

    if ($jumlah < 1 || $jumlah > (int)$item['stock']) {
        exit('Stok produk berubah. Silakan kembali ke keranjang.');
    }

    $total += (float)$item['price'] * $jumlah;
}

// Buat token CSRF untuk melindungi pengiriman pesanan
if (empty($_SESSION['csrf_checkout'])) {
    $_SESSION['csrf_checkout'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_checkout'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Pesanan - LABITES</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            background: #F7F6EE;
            color: #2D371D;
        }

        header {
            background: #2D371D;
            color: white;
            padding: 22px 7%;
        }

        .container {
            max-width: 800px;
            margin: 45px auto;
            padding: 0 20px;
        }

        .card {
            background: white;
            padding: 28px;
            border-radius: 14px;
            margin-bottom: 20px;
        }

        h1, h2 {
            margin-bottom: 20px;
        }

        .info {
            margin-bottom: 15px;
            line-height: 1.7;
        }

        .item {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 13px 0;
            border-bottom: 1px solid #eee;
        }

        .total {
            margin-top: 20px;
            text-align: right;
            font-size: 22px;
            font-weight: bold;
        }

        .btn {
            display: block;
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 8px;
            background: #2D371D;
            color: white;
            text-decoration: none;
            text-align: center;
            font-weight: bold;
            cursor: pointer;
            margin-top: 12px;
            font-size: 15px;
        }

        .secondary {
            background: #D2DB76;
            color: #2D371D;
        }
    </style>
    <link rel="stylesheet" href="../assets/css/customer.css">
</head>

<body class="customer-page customer-checkout">

<header class="navbar">
    <a href="../index.php" class="brand">
        <img src="../assets/images/logo-labites-customer.png" alt="LABITES">
    </a>

    <a href="index.php" class="back-link">
        Kembali ke Data Pelanggan
    </a>
</header>

<nav class="checkout-progress" aria-label="Progress checkout">
    <span class="done">1 Data pelanggan</span>
    <span class="current">2 Konfirmasi</span>
    <span>3 Pembayaran</span>
</nav>

<main class="container">

    <section class="card">

        <h1>Konfirmasi Pesanan</h1>

        <p>Pastikan seluruh informasi pesanan sudah benar sebelum melanjutkan.</p>

    </section>

    <section class="card">

        <h2>Informasi Pelanggan</h2>

        <div class="info">
            <strong>Nama:</strong><br>
            <?= e($checkout['nama']) ?>
        </div>

        <div class="info">
            <strong>WhatsApp:</strong><br>
            <?= e($checkout['whatsapp']) ?>
        </div>

        <div class="info">
            <strong>Alamat Pengiriman:</strong><br>
            <?= nl2br(e($checkout['alamat'])) ?>
        </div>

        <div class="info">
            <strong>Catatan:</strong><br>
            <?= nl2br(e($checkout['catatan'] ?? '-')) ?>
        </div>

    </section>

    <section class="card">

        <h2>Detail Produk</h2>

        <?php foreach ($produk as $item): ?>

            <?php
                $jumlah = (int)$keranjang[$item['id']];
                $subtotal = (float)$item['price'] * $jumlah;
            ?>

            <div class="item">
                <div>
                    <strong><?= e($item['name']) ?></strong>
                    <p><?= $jumlah ?> × <?= rupiah($item['price']) ?></p>
                </div>

                <strong><?= rupiah($subtotal) ?></strong>
            </div>

        <?php endforeach; ?>

        <div class="total">
            Total: <?= rupiah($total) ?>
        </div>

    </section>

    <form action="simpan-pesanan.php" method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e($csrfToken) ?>"
        >

        <button type="submit" class="btn">
            Buat Pesanan
        </button>

    </form>

    <a href="index.php" class="btn secondary">
        Kembali ke Data Pelanggan
    </a>

</main>

<footer>
    <div class="footer-content">
        <div class="footer-brand">
            <h2>LABITES.</h2>
            <p>
                Sweet treats, made with love. Menghadirkan pilihan
                kue kering dan hampers untuk melengkapi setiap momen
                spesial bersama orang tersayang.
            </p>
        </div>

        <nav class="footer-links">
            <a href="../index.php">Home</a>
            <a href="../produk.php">Our Products</a>
            <a href="../index.php#tentang">About Us</a>
            <a href="../keranjang/index.php">Keranjang</a>
        </nav>
    </div>

    <div class="copyright">
        &copy; 2026 LABITES. All Rights Reserved.
    </div>
</footer>

</body>
</html>
