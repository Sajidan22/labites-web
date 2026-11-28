<?php
require_once __DIR__ . '/config/database.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: index.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT
        p.id,
        p.name,
        p.description,
        p.price,
        p.stock,
        p.image,
        c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.id = ? AND p.is_active = 1
    LIMIT 1
");

$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    exit("Produk tidak ditemukan.");
}

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function rupiah($amount): string
{
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

$imagePath = !empty($product['image'])
    ? 'uploads/produk/' . basename($product['image'])
    : 'assets/images/logo-labites-customer.png';

$stock = (int) $product['stock'];
$isAvailable = $stock > 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($product['name']) ?> | LABITES</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --olive: #2D371D;
            --olive-light: #465333;
            --lime: #D2DB76;
            --cream: #F7F6EE;
            --butter: #F3D77A;
            --white: #FFFFFF;
            --text: #303426;
            --muted: #858779;
            --border: #E9E8DC;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--cream);
            color: var(--text);
            overflow-x: hidden;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        /* NAVBAR */
        .navbar {
            height: 82px;
            padding: 0 8%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(247, 246, 238, .95);
            border-bottom: 1px solid rgba(45, 55, 29, .08);
            position: sticky;
            top: 0;
            z-index: 100;
            backdrop-filter: blur(15px);
        }

        .logo {
            width: 125px;
            height: 55px;
            object-fit: contain;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: var(--olive);
            font-size: 12px;
            font-weight: 700;
            transition: .3s;
        }

        .back-link span {
            transition: transform .3s;
        }

        .back-link:hover {
            color: #89934D;
        }

        .back-link:hover span {
            transform: translateX(-5px);
        }

        /* BREADCRUMB */
        .breadcrumb {
            padding: 28px 8% 0;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 11px;
            color: var(--muted);
        }

        .breadcrumb a {
            color: var(--olive-light);
            font-weight: 600;
        }

        .breadcrumb a:hover {
            text-decoration: underline;
        }

        /* MAIN */
        .main-container {
            max-width: 1250px;
            margin: 30px auto 100px;
            padding: 0 8%;
        }

        .product-detail {
            display: grid;
            grid-template-columns: 1.05fr .95fr;
            gap: 75px;
            align-items: center;
        }

        /* IMAGE */
        .image-wrapper {
            position: relative;
            animation: fadeUp .8s ease both;
        }

        .image-background {
            width: 100%;
            aspect-ratio: 1 / 1.05;
            background:
                radial-gradient(circle at 50% 45%, #FFFFFF, #EEEDE1);
            border-radius: 10px;
            overflow: hidden;
            position: relative;
        }

        .image-background img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform .7s ease;
        }

        .image-background:hover img {
            transform: scale(1.045);
        }

        .image-caption {
            position: absolute;
            bottom: 20px;
            left: 20px;
            background: rgba(247, 246, 238, .9);
            padding: 10px 16px;
            border-radius: 30px;
            font-size: 10px;
            letter-spacing: 1.2px;
            font-weight: 700;
            color: var(--olive);
            backdrop-filter: blur(10px);
        }

        /* PRODUCT INFO */
        .product-info {
            animation: fadeUp .8s ease .15s both;
        }

        .eyebrow {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #929B54;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            margin-bottom: 20px;
        }

        .eyebrow::before {
            content: '';
            width: 28px;
            height: 1px;
            background: #929B54;
        }

        .category {
            display: inline-block;
            background: #EEF0D9;
            color: var(--olive-light);
            padding: 8px 15px;
            border-radius: 30px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .8px;
            text-transform: uppercase;
            margin-bottom: 18px;
        }

        .product-info h1 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(36px, 4vw, 52px);
            font-weight: 600;
            line-height: 1.15;
            color: var(--olive);
            margin-bottom: 20px;
        }

        .price {
            font-size: 25px;
            font-weight: 700;
            color: var(--olive-light);
            margin-bottom: 25px;
        }

        .separator {
            width: 100%;
            height: 1px;
            background: var(--border);
            margin-bottom: 25px;
        }

        .description-label {
            font-size: 11px;
            font-weight: 700;
            color: var(--olive);
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 12px;
        }

        .description {
            font-size: 13px;
            line-height: 2;
            color: #777A6D;
            margin-bottom: 27px;
            overflow-wrap: anywhere;
        }

        /* STOCK */
        .stock-box {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            background: #F7F6EE;
            border: 1px solid var(--border);
            padding: 17px 19px;
            border-radius: 8px;
            margin-bottom: 27px;
        }

        .stock-label {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 12px;
            font-weight: 600;
            color: var(--olive);
        }

        .stock-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: #8FA34F;
        }

        .stock-dot.empty {
            background: #C66D5B;
        }

        .stock-value {
            font-size: 12px;
            font-weight: 700;
            color: var(--olive);
        }

        /* BUTTONS */
        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 13px;
        }

        .button {
            width: 100%;
            min-height: 52px;
            border-radius: 5px;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 12px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            transition: .3s ease;
        }

        .primary-button {
            background: var(--olive);
            color: var(--white);
            border: 1px solid var(--olive);
            cursor: pointer;
        }

        .primary-button:hover {
            background: var(--olive-light);
            transform: translateY(-3px);
            box-shadow: 0 9px 20px rgba(45, 55, 29, .15);
        }

        .secondary-button {
            background: transparent;
            color: var(--olive);
            border: 1px solid #D8D9CA;
        }

        .secondary-button:hover {
            background: #EEF0D9;
            border-color: #B9C17C;
        }

        .primary-button:active,
        .secondary-button:active {
            transform: scale(.98);
        }

        .out-of-stock {
            background: #F7F0ED;
            color: #A65B4F;
            border: 1px solid #E9D8D1;
            cursor: not-allowed;
        }

        /* BRAND NOTE */
        .brand-note {
            display: flex;
            align-items: center;
            gap: 13px;
            margin-top: 30px;
            padding-top: 22px;
            border-top: 1px solid var(--border);
        }

        .brand-icon {
            width: 38px;
            height: 38px;
            background: #EEF0D9;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--olive);
            font-size: 18px;
        }

        .brand-note p {
            color: var(--muted);
            font-size: 10px;
            line-height: 1.7;
        }

        .brand-note strong {
            display: block;
            color: var(--olive);
            font-size: 11px;
            margin-bottom: 2px;
        }

        /* FOOTER */
        .footer {
            background: var(--olive);
            color: white;
            padding: 55px 8% 25px;
        }

        .footer-content {
            display: flex;
            justify-content: space-between;
            gap: 40px;
            padding-bottom: 40px;
        }

        .footer-brand h3 {
            font-family: 'Playfair Display', serif;
            font-size: 34px;
            letter-spacing: 2px;
            margin-bottom: 12px;
        }

        .footer-brand p {
            max-width: 350px;
            font-size: 12px;
            line-height: 1.9;
            color: rgba(255,255,255,.65);
        }

        .footer-nav {
            display: flex;
            gap: 25px;
            flex-wrap: wrap;
        }

        .footer-nav a {
            font-size: 12px;
            color: rgba(255,255,255,.75);
            transition: .3s;
        }

        .footer-nav a:hover {
            color: var(--lime);
        }

        .footer-bottom {
            border-top: 1px solid rgba(255,255,255,.15);
            padding-top: 22px;
            text-align: center;
            color: rgba(255,255,255,.55);
            font-size: 10px;
        }

        /* ANIMATION */
        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(25px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* RESPONSIVE */
        @media (max-width: 900px) {
            .main-container {
                padding: 0 6%;
            }

            .product-detail {
                gap: 40px;
            }

            .product-info h1 {
                font-size: 39px;
            }
        }

        @media (max-width: 700px) {
            .navbar {
                height: 70px;
                padding: 0 6%;
            }

            .logo {
                width: 105px;
            }

            .back-link {
                font-size: 11px;
            }

            .breadcrumb {
                padding: 24px 6% 0;
            }

            .main-container {
                margin: 25px auto 70px;
                padding: 0 6%;
            }

            .product-detail {
                grid-template-columns: 1fr;
                gap: 35px;
            }

            .image-background {
                aspect-ratio: 1 / .9;
            }

            .product-info h1 {
                font-size: 37px;
            }

            .price {
                font-size: 23px;
            }

            .footer {
                padding: 45px 6% 22px;
            }

            .footer-content {
                flex-direction: column;
                gap: 30px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                animation-duration: .01ms !important;
                transition-duration: .01ms !important;
            }
        }
    </style>
    <link rel="stylesheet" href="assets/css/customer.css">
</head>

<body class="customer-page customer-detail">

<!-- NAVBAR -->
<header class="navbar">
    <a href="index.php">
        <img src="assets/images/logo-labites-customer.png"
             class="logo"
             alt="LABITES">
    </a>

    <nav class="nav-center">
        <a href="index.php">Home</a>
        <a href="produk.php">Product</a>
        <a href="index.php#tentang">About Us</a>
    </nav>

    <div class="nav-right">
        <a href="keranjang/index.php" class="cart-link" aria-label="Keranjang">
            <svg class="cart-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 3h2l2.2 12.2a2 2 0 0 0 2 1.8h8.9a2 2 0 0 0 2-1.6L22 8H6"/>
                <circle cx="10" cy="21" r="1"/>
                <circle cx="18" cy="21" r="1"/>
            </svg>
        </a>
    </div>

    <a href="produk.php" class="back-link">
        <span>←</span> Kembali ke Produk
    </a>
</header>

<!-- BREADCRUMB -->
<div class="breadcrumb">
    <a href="index.php">Home</a>
    <span>/</span>
    <a href="produk.php">Our Products</a>
    <span>/</span>
    <span><?= e($product['name']) ?></span>
</div>

<!-- PRODUCT DETAIL -->
<main class="main-container">

    <section class="product-detail">

        <!-- PRODUCT IMAGE -->
        <div class="image-wrapper">

            <div class="image-background">
                <img
                    src="<?= e($imagePath) ?>"
                    alt="<?= e($product['name']) ?>"
                    onerror="this.onerror=null;this.src='assets/images/logo-labites-customer.png';"
                >

                <div class="image-caption">
                    MADE WITH LOVE BY LABITES
                </div>
            </div>

        </div>

        <!-- PRODUCT INFORMATION -->
        <div class="product-info">

            <div class="eyebrow">
                A Little Taste of Happiness
            </div>

            <span class="category">
                <?= e($product['category_name'] ?? 'LABITES') ?>
            </span>

            <h1><?= e($product['name']) ?></h1>

            <div class="price">
                <?= rupiah($product['price']) ?>
            </div>

            <div class="separator"></div>

            <div class="description-label">
                Deskripsi Produk
            </div>

            <div class="description">
                <?= nl2br(e($product['description'] ?: 'Produk pilihan LABITES, dibuat untuk melengkapi momen spesial bersama orang tersayang.')) ?>
            </div>

            <!-- STOCK INFORMATION -->
            <div class="stock-box">

                <div class="stock-label">
                    <span class="stock-dot <?= !$isAvailable ? 'empty' : '' ?>"></span>

                    <?= $isAvailable ? 'Produk tersedia' : 'Stok sedang habis' ?>
                </div>

                <div class="stock-value">
                    <?= $isAvailable ? $stock . ' tersedia' : 'Habis' ?>
                </div>

            </div>

            <!-- ACTION BUTTONS -->
            <div class="action-buttons">

                <?php if ($isAvailable): ?>

                    <form action="keranjang/tambah.php" method="POST">

                        <input
                            type="hidden"
                            name="product_id"
                            value="<?= (int)$product['id'] ?>"
                        >

                        <button type="submit"
                                class="button primary-button">
                            Tambah ke Keranjang <span>↗</span>
                        </button>

                    </form>

                <?php else: ?>

                    <button type="button"
                            class="button out-of-stock"
                            disabled>
                        Produk Sedang Habis
                    </button>

                <?php endif; ?>

                <a href="produk.php"
                   class="button secondary-button">
                    ← Kembali Belanja
                </a>

            </div>

            <!-- BRAND NOTE -->
            <div class="brand-note">

                <div class="brand-icon">♡</div>

                <p>
                    <strong>A Little Bite, A Lot of Happiness.</strong>
                    Setiap produk LABITES hadir untuk membuat momen
                    sederhana terasa lebih istimewa.
                </p>

            </div>

        </div>

    </section>

</main>

<!-- FOOTER -->
<footer class="footer">

    <div class="footer-content">

        <div class="footer-brand">
            <h3>LABITES.</h3>

            <p>
                Sweet treats, made with love. Menghadirkan pilihan
                kue kering dan hampers untuk melengkapi setiap momen
                spesial bersama orang tersayang.
            </p>
        </div>

        <div class="footer-nav">
            <a href="index.php">Home</a>
            <a href="produk.php">Our Products</a>
            <a href="index.php#tentang">About Us</a>
            <a href="keranjang/index.php">Keranjang</a>
        </div>

    </div>

    <div class="footer-bottom">
        © <?= date('Y') ?> LABITES. All Rights Reserved.
    </div>

</footer>

</body>
</html>
