<?php
require_once __DIR__ . '/config/database.php';

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiah($value): string
{
    return 'Rp ' . number_format((float) $value, 0, ',', '.');
}

// Mengambil seluruh kategori
$categories = $pdo->query("
    SELECT id, name
    FROM categories
    ORDER BY name ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Filter kategori
$categoryId = filter_input(INPUT_GET, 'kategori', FILTER_VALIDATE_INT);
$selectedCategory = null;

if ($categoryId) {
    foreach ($categories as $category) {
        if ((int) $category['id'] === (int) $categoryId) {
            $selectedCategory = $category;
            break;
        }
    }
}

// Mengambil produk aktif
if ($selectedCategory) {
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
        WHERE p.is_active = 1
          AND p.category_id = ?
        ORDER BY p.created_at DESC
    ");
    $stmt->execute([$categoryId]);
} else {
    $stmt = $pdo->query("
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
        WHERE p.is_active = 1
        ORDER BY p.created_at DESC
    ");
}

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = $selectedCategory
    ? $selectedCategory['name']
    : 'Semua Produk';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | LABITES</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --olive: #2D371D;
            --olive-light: #465333;
            --lime: #D2DB76;
            --cream: #F7F6EE;
            --white: #FFFFFF;
            --butter: #F3D77A;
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
            align-items: center;
            justify-content: space-between;
            background: rgba(247, 246, 238, .95);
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

        .nav-links {
            display: flex;
            align-items: center;
            gap: 36px;
        }

        .nav-links a {
            font-size: 13px;
            font-weight: 600;
            color: #55594A;
            transition: .3s;
            position: relative;
        }

        .nav-links a:not(.cart-link)::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: -7px;
            width: 0;
            height: 2px;
            background: var(--olive);
            transition: .3s;
        }

        .nav-links a:hover::after,
        .nav-links a.active::after {
            width: 100%;
        }

        .nav-links a:hover {
            color: var(--olive);
        }

        .cart-link {
            background: var(--olive);
            color: white !important;
            padding: 12px 20px;
            border-radius: 30px;
            transition: .3s;
        }

        .cart-link:hover {
            background: var(--olive-light);
            transform: translateY(-2px);
        }

        /* HERO */
        .catalog-hero {
            padding: 85px 8% 75px;
            background:
                radial-gradient(circle at 85% 20%, rgba(210, 219, 118, .25), transparent 28%),
                var(--cream);
            position: relative;
            overflow: hidden;
        }

        .hero-content {
            max-width: 850px;
            position: relative;
            z-index: 2;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: var(--olive-light);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 3px;
            text-transform: uppercase;
            margin-bottom: 23px;
        }

        .eyebrow::before {
            content: '';
            width: 30px;
            height: 1px;
            background: var(--olive-light);
        }

        .catalog-hero h1 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(45px, 6vw, 76px);
            line-height: 1.12;
            font-weight: 600;
            color: var(--olive);
            margin-bottom: 22px;
        }

        .catalog-hero h1 span {
            color: #929B54;
            font-style: italic;
        }

        .catalog-hero p {
            max-width: 530px;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.9;
        }

        .hero-decoration {
            position: absolute;
            right: 7%;
            top: 50%;
            transform: translateY(-50%);
            width: 240px;
            height: 240px;
            border: 1px solid rgba(45, 55, 29, .13);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .hero-decoration::before {
            content: '';
            position: absolute;
            width: 185px;
            height: 185px;
            border: 1px solid rgba(45, 55, 29, .13);
            border-radius: 50%;
        }

        .hero-decoration span {
            font-family: 'Playfair Display', serif;
            color: var(--olive);
            font-size: 48px;
            font-style: italic;
        }

        /* CATALOG */
        .catalog-section {
            padding: 55px 8% 110px;
            background: #FFF;
        }

        .catalog-top {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 25px;
            margin-bottom: 32px;
        }

        .section-label {
            color: #969B69;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        .catalog-top h2 {
            font-family: 'Playfair Display', serif;
            color: var(--olive);
            font-size: 34px;
            font-weight: 600;
        }

        .product-count {
            font-size: 12px;
            color: var(--muted);
            padding-bottom: 7px;
        }

        /* FILTER */
        .filter-list {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            padding-bottom: 35px;
            border-bottom: 1px solid var(--border);
            margin-bottom: 35px;
        }

        .filter-item {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 22px;
            border: 1px solid var(--border);
            border-radius: 30px;
            color: #6F7462;
            font-size: 12px;
            font-weight: 600;
            transition: .3s ease;
        }

        .filter-item:hover,
        .filter-item.active {
            background: var(--olive);
            border-color: var(--olive);
            color: white;
            transform: translateY(-2px);
        }

        /* PRODUCT GRID */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 32px 22px;
        }

        .product-card {
            min-width: 0;
            transition: .35s ease;
        }

        .product-card:hover {
            transform: translateY(-7px);
        }

        .product-image {
            width: 100%;
            aspect-ratio: 1 / 1.05;
            background: #F2F0E6;
            border-radius: 7px;
            overflow: hidden;
            position: relative;
            margin-bottom: 18px;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform .6s ease;
        }

        .product-card:hover .product-image img {
            transform: scale(1.06);
        }

        .product-badge {
            position: absolute;
            top: 13px;
            left: 13px;
            background: var(--butter);
            color: var(--olive);
            font-size: 9px;
            font-weight: 700;
            letter-spacing: .5px;
            padding: 8px 12px;
            border-radius: 20px;
        }

        .product-badge.out {
            background: #E9E5DE;
            color: #777;
        }

        .product-category {
            font-size: 10px;
            color: #999C79;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .product-name {
            font-family: 'Playfair Display', serif;
            font-size: 19px;
            font-weight: 600;
            color: var(--olive);
            margin-bottom: 10px;
            line-height: 1.35;
        }

        .product-price {
            font-size: 14px;
            font-weight: 700;
            color: #515B35;
            margin-bottom: 17px;
        }

        .detail-link {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            font-size: 11px;
            font-weight: 700;
            color: var(--olive);
            padding-bottom: 5px;
            border-bottom: 1px solid #AEB58A;
            transition: .3s;
        }

        .detail-link span {
            transition: transform .3s;
        }

        .detail-link:hover {
            color: #929B54;
            border-color: #929B54;
        }

        .detail-link:hover span {
            transform: translateX(5px);
        }

        /* EMPTY STATE */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: var(--cream);
            border-radius: 8px;
        }

        .empty-icon {
            font-size: 42px;
            margin-bottom: 20px;
        }

        .empty-state h3 {
            font-family: 'Playfair Display', serif;
            color: var(--olive);
            font-size: 27px;
            margin-bottom: 12px;
        }

        .empty-state p {
            color: var(--muted);
            font-size: 13px;
            margin-bottom: 25px;
        }

        .back-button {
            display: inline-block;
            background: var(--olive);
            color: white;
            padding: 13px 24px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 600;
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
            align-items: flex-start;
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
        .reveal {
            opacity: 0;
            transform: translateY(22px);
            transition: opacity .7s ease, transform .7s ease;
        }

        .reveal.show {
            opacity: 1;
            transform: translateY(0);
        }

        /* RESPONSIVE */
        @media (max-width: 1000px) {
            .product-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }

            .hero-decoration {
                width: 180px;
                height: 180px;
                right: 5%;
            }

            .hero-decoration::before {
                width: 140px;
                height: 140px;
            }
        }

        @media (max-width: 700px) {
            .navbar {
                height: 70px;
                padding: 0 5%;
            }

            .brand img {
                width: 105px;
            }

            .nav-links {
                gap: 16px;
            }

            .nav-links a {
                font-size: 11px;
            }

            .nav-links a:nth-child(2),
            .nav-links a:nth-child(3) {
                display: none;
            }

            .cart-link {
                padding: 10px 15px;
            }

            .catalog-hero {
                padding: 65px 6% 60px;
            }

            .catalog-hero h1 {
                font-size: 48px;
            }

            .hero-decoration {
                display: none;
            }

            .catalog-section {
                padding: 45px 6% 75px;
            }

            .catalog-top {
                align-items: flex-start;
                flex-direction: column;
                gap: 10px;
            }

            .catalog-top h2 {
                font-size: 29px;
            }

            .filter-list {
                gap: 8px;
                padding-bottom: 25px;
                margin-bottom: 25px;
            }

            .filter-item {
                padding: 10px 16px;
                font-size: 11px;
            }

            .product-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 28px 13px;
            }

            .product-image {
                margin-bottom: 13px;
            }

            .product-name {
                font-size: 16px;
            }

            .product-price {
                font-size: 12px;
            }

            .footer {
                padding: 45px 6% 22px;
            }

            .footer-content {
                flex-direction: column;
                gap: 30px;
            }
        }

        @media (max-width: 360px) {
            .product-grid {
                gap: 25px 10px;
            }

            .product-name {
                font-size: 14px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                transition-duration: .01ms !important;
                animation-duration: .01ms !important;
            }

            .reveal {
                opacity: 1;
                transform: none;
            }
        }
    </style>
    <link rel="stylesheet" href="assets/css/customer.css">
</head>

<body class="customer-page customer-catalog">

<!-- NAVBAR -->
<header class="navbar" id="navbar">
    <a href="index.php" class="brand">
        <img src="assets/images/logo-labites-customer.png" alt="LABITES">
    </a>

    <nav class="nav-center">
        <a href="index.php">Home</a>
        <div class="nav-dropdown">
            <a href="produk.php" class="nav-dropdown-trigger">Product <span>⌄</span></a>
            <div class="nav-dropdown-menu">
                <?php foreach ($categories as $category): ?>
                    <a href="produk.php?kategori=<?= (int)$category['id'] ?>"><?= e($category['name']) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <a href="index.php#tentang">About Us</a>
        <a href="keranjang/index.php" class="cart-link">Keranjang ↗</a>
    </nav>

    <div class="nav-right">
        <a href="keranjang/index.php" class="cart-link">Keranjang</a>
    </div>
</header>

<!-- HERO -->
<section class="catalog-hero">
    <div class="hero-content reveal">
        <div class="eyebrow">A Little Taste of Happiness</div>

        <h1>
            Discover Our<br>
            <span>Sweet Collection.</span>
        </h1>

        <p>
            Temukan berbagai pilihan kue kering dan hampers spesial
            dari LABITES. Dibuat untuk menemani momen sederhana
            menjadi lebih istimewa.
        </p>
    </div>

    <div class="hero-decoration">
        <span>♡</span>
    </div>
</section>

<!-- PRODUCT CATALOG -->
<section class="catalog-section" id="produk">

    <div class="catalog-top reveal">
        <div>
            <div class="section-label">Made with Love by LABITES</div>
            <h2><?= e($pageTitle) ?></h2>
        </div>

        <div class="product-count">
            <?= count($products) ?> produk tersedia
        </div>
    </div>

    <!-- CATEGORY FILTER -->
    <div class="filter-list reveal">
        <a href="produk.php"
           class="filter-item <?= !$selectedCategory ? 'active' : '' ?>">
            Semua Produk
        </a>

        <?php foreach ($categories as $category): ?>
            <a
                href="produk.php?kategori=<?= (int) $category['id'] ?>"
                class="filter-item <?= $selectedCategory && (int) $selectedCategory['id'] === (int) $category['id'] ? 'active' : '' ?>"
            >
                <?= e($category['name']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- PRODUCTS -->
    <?php if (count($products) > 0): ?>

        <div class="product-grid">

            <?php foreach ($products as $index => $product): ?>

                <?php
                    $imagePath = !empty($product['image'])
                        ? 'uploads/produk/' . basename($product['image'])
                        : 'assets/images/logo-labites-customer.png';

                    $isOutOfStock = (int) $product['stock'] <= 0;
                ?>

                <article class="product-card reveal"
                         style="transition-delay: <?= ($index % 4) * 80 ?>ms">

                    <a href="detail-produk.php?id=<?= (int) $product['id'] ?>">
                        <div class="product-image">

                            <img
                                src="<?= e($imagePath) ?>"
                                alt="<?= e($product['name']) ?>"
                                loading="lazy"
                                onerror="this.onerror=null;this.src='assets/images/logo-labites-customer.png';"
                            >

                            <?php if ($isOutOfStock): ?>
                                <span class="product-badge out">Stok Habis</span>
                            <?php else: ?>
                                <span class="product-badge">Available</span>
                            <?php endif; ?>

                        </div>
                    </a>

                    <div class="product-category">
                        <?= e($product['category_name'] ?? 'LABITES') ?>
                    </div>

                    <h3 class="product-name">
                        <?= e($product['name']) ?>
                    </h3>

                    <div class="product-price">
                        <?= rupiah($product['price']) ?>
                    </div>

                    <a
                        href="detail-produk.php?id=<?= (int) $product['id'] ?>"
                        class="detail-link"
                    >
                        Lihat Detail <span>→</span>
                    </a>

                </article>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="empty-state reveal">
            <div class="empty-icon">♡</div>

            <h3>Belum Ada Produk</h3>

            <p>
                Saat ini belum ada produk dalam kategori ini.
                Silakan lihat koleksi lainnya.
            </p>

            <a href="produk.php" class="back-button">
                Lihat Semua Produk
            </a>
        </div>

    <?php endif; ?>

</section>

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

<script>
    const revealElements = document.querySelectorAll('.reveal');

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries, obs) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('show');
                    obs.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.08
        });

        revealElements.forEach(element => {
            observer.observe(element);
        });
    } else {
        revealElements.forEach(element => {
            element.classList.add('show');
        });
    }
</script>

</body>
</html>
