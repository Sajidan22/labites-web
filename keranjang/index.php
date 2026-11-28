<?php
session_start();

require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function rupiah($angka): string
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

$produkKeranjang = [];
$total = 0;
$totalItem = 0;

if (!empty($_SESSION['keranjang'])) {

    $keranjang = $_SESSION['keranjang'];

    $ids = array_keys($keranjang);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $pdo->prepare("
        SELECT id, name, price, stock, image
        FROM products
        WHERE id IN ($placeholders)
        AND is_active = 1
    ");

    $stmt->execute($ids);
    $hasilProduk = $stmt->fetchAll();

    foreach ($hasilProduk as $produk) {

        $id = (int)$produk['id'];
        $jumlah = max(1, (int)($keranjang[$id] ?? 1));
        $stok = (int)$produk['stock'];

        if ($stok < 1) {
            unset($_SESSION['keranjang'][$id]);
            continue;
        }

        if ($jumlah > $stok) {
            $jumlah = $stok;
            $_SESSION['keranjang'][$id] = $jumlah;
        }

        $produk['quantity'] = $jumlah;
        $produk['subtotal'] = (float)$produk['price'] * $jumlah;

        $total += $produk['subtotal'];
        $totalItem += $jumlah;

        $produkKeranjang[] = $produk;
    }

    // Hapus produk yang sudah tidak aktif atau tidak ditemukan
    foreach ($_SESSION['keranjang'] as $id => $jumlah) {
        $ditemukan = false;

        foreach ($produkKeranjang as $produk) {
            if ((int)$produk['id'] === (int)$id) {
                $ditemukan = true;
                break;
            }
        }

        if (!$ditemukan) {
            unset($_SESSION['keranjang'][$id]);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Keranjang Belanja | LABITES</title>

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
            --danger: #A65B4F;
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
            align-items: center;
            justify-content: space-between;
            background: rgba(247, 246, 238, .96);
            border-bottom: 1px solid rgba(45, 55, 29, .08);
            position: sticky;
            top: 0;
            z-index: 100;
            backdrop-filter: blur(15px);
        }

        .brand img {
            width: 125px;
            height: 55px;
            object-fit: contain;
        }

        .back-link {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 12px;
            font-weight: 700;
            color: var(--olive);
            transition: .3s;
        }

        .back-link:hover {
            color: #929B54;
        }

        /* HERO */
        .cart-hero {
            padding: 65px 8% 55px;
            background:
                radial-gradient(circle at 90% 30%, rgba(210,219,118,.22), transparent 28%),
                var(--cream);
        }

        .eyebrow {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 10px;
            letter-spacing: 2.5px;
            font-weight: 700;
            color: #929B54;
            text-transform: uppercase;
            margin-bottom: 17px;
        }

        .eyebrow::before {
            content: '';
            width: 28px;
            height: 1px;
            background: #929B54;
        }

        .cart-hero h1 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(40px, 5vw, 58px);
            color: var(--olive);
            font-weight: 600;
            margin-bottom: 13px;
        }

        .cart-hero p {
            font-size: 13px;
            color: var(--muted);
            line-height: 1.8;
        }

        /* MAIN */
        .container {
            max-width: 1250px;
            margin: 0 auto;
            padding: 0 8% 100px;
        }

        .cart-layout {
            display: grid;
            grid-template-columns: 1.6fr .85fr;
            gap: 30px;
            align-items: start;
        }

        .cart-main {
            min-width: 0;
        }

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .section-heading h2 {
            font-family: 'Playfair Display', serif;
            color: var(--olive);
            font-size: 23px;
            font-weight: 600;
        }

        .item-count {
            font-size: 11px;
            color: var(--muted);
        }

        /* CART ITEM */
        .cart-item {
            display: flex;
            align-items: center;
            gap: 22px;
            padding: 20px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 9px;
            margin-bottom: 15px;
            animation: fadeUp .6s ease both;
            transition: .3s;
        }

        .cart-item:hover {
            border-color: #C8CEA1;
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(45,55,29,.05);
        }

        .product-image {
            width: 125px;
            height: 125px;
            flex-shrink: 0;
            border-radius: 7px;
            background: #F0EFE5;
            overflow: hidden;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: .5s;
        }

        .cart-item:hover .product-image img {
            transform: scale(1.05);
        }

        .image-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            color: var(--olive);
            font-family: 'Playfair Display', serif;
            font-size: 20px;
        }

        .product-info {
            flex: 1;
            min-width: 0;
        }

        .product-name {
            font-family: 'Playfair Display', serif;
            font-size: 19px;
            font-weight: 600;
            color: var(--olive);
            line-height: 1.4;
            margin-bottom: 8px;
        }

        .product-price {
            font-size: 12px;
            color: var(--muted);
            margin-bottom: 12px;
        }

        .subtotal-label {
            font-size: 10px;
            color: var(--muted);
            margin-bottom: 4px;
        }

        .subtotal-value {
            font-size: 14px;
            font-weight: 700;
            color: var(--olive);
        }

        /* QUANTITY */
        .item-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin-top: 14px;
            flex-wrap: wrap;
        }

        .quantity-control {
            display: flex;
            align-items: center;
            border: 1px solid var(--border);
            border-radius: 5px;
            overflow: hidden;
        }

        .quantity-control form {
            display: flex;
        }

        .quantity-control button {
            width: 34px;
            height: 32px;
            border: none;
            background: #F3F3E9;
            color: var(--olive);
            font-size: 17px;
            cursor: pointer;
            transition: .2s;
        }

        .quantity-control button:hover:not(:disabled) {
            background: var(--lime);
        }

        .quantity-control button:disabled {
            opacity: .35;
            cursor: not-allowed;
        }

        .quantity-number {
            min-width: 35px;
            text-align: center;
            font-size: 12px;
            font-weight: 700;
            color: var(--olive);
        }

        .delete-button {
            border: none;
            background: transparent;
            color: var(--danger);
            font-family: inherit;
            font-size: 10px;
            font-weight: 700;
            cursor: pointer;
            transition: .2s;
        }

        .delete-button:hover {
            color: #7C3028;
            text-decoration: underline;
        }

        /* SUMMARY */
        .summary-card {
            position: sticky;
            top: 105px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 9px;
            padding: 25px;
            animation: fadeUp .7s ease .15s both;
        }

        .summary-card h2 {
            font-family: 'Playfair Display', serif;
            font-size: 23px;
            color: var(--olive);
            margin-bottom: 23px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            font-size: 12px;
            color: var(--muted);
            margin-bottom: 17px;
        }

        .summary-row strong {
            color: var(--olive);
        }

        .summary-divider {
            height: 1px;
            background: var(--border);
            margin: 20px 0;
        }

        .summary-total {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 22px;
        }

        .summary-total span {
            font-size: 12px;
            font-weight: 700;
            color: var(--olive);
        }

        .summary-total strong {
            font-size: 19px;
            color: var(--olive);
            text-align: right;
        }

        .checkout-button {
            width: 100%;
            min-height: 50px;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            background: var(--olive);
            color: white;
            border: 1px solid var(--olive);
            border-radius: 5px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            transition: .3s;
        }

        .checkout-button:hover {
            background: var(--olive-light);
            transform: translateY(-3px);
            box-shadow: 0 8px 18px rgba(45,55,29,.15);
        }

        .continue-button {
            width: 100%;
            min-height: 45px;
            display: flex;
            justify-content: center;
            align-items: center;
            margin-top: 12px;
            border: 1px solid var(--border);
            border-radius: 5px;
            color: var(--olive);
            font-size: 11px;
            font-weight: 700;
            transition: .3s;
        }

        .continue-button:hover {
            background: #F3F3E9;
            border-color: #C8CEA1;
        }

        .summary-note {
            margin-top: 22px;
            padding: 14px;
            border-radius: 6px;
            background: #F5F5E9;
            color: #777A6D;
            font-size: 10px;
            line-height: 1.8;
        }

        /* EMPTY CART */
        .empty {
            background: white;
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 75px 25px;
            text-align: center;
            animation: fadeUp .6s ease both;
        }

        .empty-icon {
            width: 75px;
            height: 75px;
            margin: 0 auto 23px;
            border-radius: 50%;
            background: #EEF0D9;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--olive);
            font-size: 32px;
        }

        .empty h2 {
            font-family: 'Playfair Display', serif;
            color: var(--olive);
            font-size: 29px;
            margin-bottom: 12px;
        }

        .empty p {
            font-size: 12px;
            color: var(--muted);
            line-height: 1.8;
            margin-bottom: 25px;
        }

        .empty-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 14px 25px;
            background: var(--olive);
            color: white;
            border-radius: 5px;
            font-size: 11px;
            font-weight: 700;
            transition: .3s;
        }

        .empty-button:hover {
            background: var(--olive-light);
            transform: translateY(-3px);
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
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* RESPONSIVE */
        @media (max-width: 900px) {
            .container {
                padding-left: 6%;
                padding-right: 6%;
            }

            .navbar,
            .cart-hero {
                padding-left: 6%;
                padding-right: 6%;
            }

            .cart-layout {
                grid-template-columns: 1fr;
            }

            .summary-card {
                position: static;
            }
        }

        @media (max-width: 600px) {
            .navbar {
                height: 70px;
            }

            .brand img {
                width: 105px;
            }

            .cart-hero {
                padding-top: 50px;
                padding-bottom: 40px;
            }

            .cart-hero h1 {
                font-size: 42px;
            }

            .container {
                padding-bottom: 70px;
            }

            .cart-item {
                align-items: flex-start;
                gap: 13px;
                padding: 14px;
            }

            .product-image {
                width: 90px;
                height: 100px;
            }

            .product-name {
                font-size: 16px;
            }

            .product-price {
                font-size: 11px;
            }

            .subtotal-value {
                font-size: 12px;
            }

            .item-actions {
                gap: 10px;
            }

            .quantity-control button {
                width: 29px;
                height: 30px;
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
    <link rel="stylesheet" href="../assets/css/customer.css">
</head>

<body class="customer-page customer-cart">

<!-- NAVBAR -->
<header class="navbar">

    <a href="../index.php" class="brand">
        <img src="../assets/images/logo-labites-customer.png" alt="LABITES">
    </a>

    <a href="../produk.php" class="back-link">
        ← Lanjut Belanja
    </a>

</header>

<!-- HERO -->
<section class="cart-hero">

    <div class="eyebrow">
        Your Shopping Bag
    </div>

    <h1>Shopping Cart.</h1>

    <p>
        Pilihan manis sudah ada di sini.
        Periksa kembali pesananmu sebelum melanjutkan.
    </p>

</section>

<!-- CART CONTENT -->
<main class="container">

    <?php if (empty($produkKeranjang)): ?>

        <div class="empty">

            <div class="empty-icon">♡</div>

            <h2>Keranjang Masih Kosong</h2>

            <p>
                Belum ada produk pilihanmu di sini.<br>
                Yuk, temukan cookies favoritmu di LABITES.
            </p>

            <a href="../produk.php" class="empty-button">
                Jelajahi Produk <span> →</span>
            </a>

        </div>

    <?php else: ?>

        <div class="cart-layout">

            <!-- PRODUCT LIST -->
            <section class="cart-main">

                <div class="section-heading">
                    <h2>Produk Pilihanmu</h2>

                    <span class="item-count">
                        <?= count($produkKeranjang) ?> jenis produk
                    </span>
                </div>

                <?php foreach ($produkKeranjang as $index => $produk): ?>

                    <article class="cart-item"
                             style="animation-delay: <?= $index * 80 ?>ms">

                        <!-- PRODUCT IMAGE -->
                        <div class="product-image">

                            <?php if (!empty($produk['image'])): ?>

                                <img
                                    src="../uploads/produk/<?= e(basename($produk['image'])) ?>"
                                    alt="<?= e($produk['name']) ?>"
                                    onerror="this.onerror=null;this.style.display='none';"
                                >

                            <?php else: ?>

                                <div class="image-placeholder">
                                    LABITES
                                </div>

                            <?php endif; ?>

                        </div>

                        <!-- PRODUCT INFORMATION -->
                        <div class="product-info">

                            <h3 class="product-name">
                                <?= e($produk['name']) ?>
                            </h3>

                            <p class="product-price">
                                Harga satuan: <?= rupiah($produk['price']) ?>
                            </p>

                            <p class="subtotal-label">
                                Subtotal
                            </p>

                            <p class="subtotal-value">
                                <?= rupiah($produk['subtotal']) ?>
                            </p>

                            <!-- QUANTITY AND DELETE -->
                            <div class="item-actions">

                                <div class="quantity-control">

                                    <form action="ubah.php" method="POST">
                                        <input type="hidden"
                                               name="product_id"
                                               value="<?= (int)$produk['id'] ?>">

                                        <input type="hidden"
                                               name="action"
                                               value="kurang">

                                        <button type="submit"
                                                aria-label="Kurangi jumlah"
                                                <?= (int)$produk['quantity'] <= 1 ? 'disabled' : '' ?>>
                                            −
                                        </button>
                                    </form>

                                    <span class="quantity-number">
                                        <?= (int)$produk['quantity'] ?>
                                    </span>

                                    <form action="ubah.php" method="POST">
                                        <input type="hidden"
                                               name="product_id"
                                               value="<?= (int)$produk['id'] ?>">

                                        <input type="hidden"
                                               name="action"
                                               value="tambah">

                                        <button type="submit"
                                                aria-label="Tambah jumlah"
                                                <?= (int)$produk['quantity'] >= (int)$produk['stock'] ? 'disabled' : '' ?>>
                                            +
                                        </button>
                                    </form>

                                </div>

                                <form action="ubah.php"
                                      method="POST"
                                      onsubmit="return confirm('Hapus produk ini dari keranjang?')">

                                    <input type="hidden"
                                           name="product_id"
                                           value="<?= (int)$produk['id'] ?>">

                                    <input type="hidden"
                                           name="action"
                                           value="hapus">

                                    <button type="submit" class="delete-button">
                                        Hapus Produk
                                    </button>

                                </form>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            </section>

            <!-- ORDER SUMMARY -->
            <aside class="summary-card">

                <h2>Ringkasan Belanja</h2>

                <div class="summary-row">
                    <span>Total jenis produk</span>
                    <strong><?= count($produkKeranjang) ?> produk</strong>
                </div>

                <div class="summary-row">
                    <span>Total kuantitas</span>
                    <strong><?= $totalItem ?> item</strong>
                </div>

                <div class="summary-row">
                    <span>Subtotal produk</span>
                    <strong><?= rupiah($total) ?></strong>
                </div>

                <div class="summary-divider"></div>

                <div class="summary-total">
                    <span>Total Belanja</span>
                    <strong><?= rupiah($total) ?></strong>
                </div>

                <a href="../checkout/index.php" class="checkout-button">
                    Lanjut ke Checkout <span>→</span>
                </a>

                <a href="../produk.php" class="continue-button">
                    ← Lanjut Belanja
                </a>

                <div class="summary-note">
                    ♡ Harga yang ditampilkan merupakan total produk.
                    Biaya pengiriman, jika ada, akan ditampilkan
                    pada tahap checkout.
                </div>

            </aside>

        </div>

    <?php endif; ?>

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
            <a href="../index.php">Home</a>
            <a href="../produk.php">Our Products</a>
            <a href="../index.php#tentang">About Us</a>
            <a href="index.php">Keranjang</a>
        </div>

    </div>

    <div class="footer-bottom">
        © <?= date('Y') ?> LABITES. All Rights Reserved.
    </div>

</footer>

</body>
</html>
