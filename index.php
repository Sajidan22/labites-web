<?php
require_once __DIR__ . '/config/database.php';

// Mengambil produk aktif
$stmt = $pdo->prepare("
    SELECT
        p.id,
        p.name,
        p.description,
        p.price,
        p.image,
        c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.is_active = 1
    ORDER BY p.created_at DESC
    LIMIT 8
");
$stmt->execute();
$products = $stmt->fetchAll();

// Mengambil kategori
$stmtCategories = $pdo->prepare("
    SELECT id, name
    FROM categories
    ORDER BY name ASC
");
$stmtCategories->execute();
$categories = $stmtCategories->fetchAll();

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function rupiah($amount): string
{
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

// Foto sementara
$cookiePhoto = 'uploads/produk/ff70dc313ce0859232e2dbebd60113ec.jpg';
$cookiePhotoTwo = 'uploads/produk/1a5291dd6d43b5db12dbacda5d5968a0.jpg';
$cookiePhotoThree = 'uploads/produk/ff70dc313ce0859232e2dbebd60113ec.jpg';
$heroImage = file_exists(__DIR__ . '/assets/images/hero-cookies.jpg')
    ? 'assets/images/hero-cookies.jpg'
    : $cookiePhoto;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>LABITES — Cookies & Hampers</title>
    <meta name="description" content="Discover the little things that make every moment sweeter. Cookies and hampers by LABITES.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Poppins:wght@300;400;500&display=swap" rel="stylesheet">

    <style>
        :root {
            /* LABITES BRAND COLORS */
            --olive: #2D371D;
            --ivory: #F7F6EE;
            --lime: #D2DB76;

            /* COLOR VARIATIONS */
            --olive-light: rgba(45, 55, 29, .72);
            --text: #2D371D;
            --muted: rgba(45, 55, 29, .58);
            --line: rgba(45, 55, 29, .18);
            --cream: #F7F6EE;

            --serif: 'Playfair Display', Georgia, serif;
            --sans: 'DM Sans', Arial, sans-serif;

            --container: 1380px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
            scroll-padding-top: 100px;
        }

        body {
            background: var(--ivory);
            color: var(--olive);
            font-family: var(--sans);
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        img {
            display: block;
            max-width: 100%;
        }

        button {
            font: inherit;
        }

        .container {
            width: min(var(--container), 86%);
            margin: 0 auto;
        }

        .eyebrow {
            display: flex;
            align-items: center;
            gap: 11px;
            color: var(--olive-light);
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 2.4px;
            text-transform: uppercase;
        }

        .eyebrow::before {
            content: "";
            width: 27px;
            height: 1px;
            background: currentColor;
        }

        /* NAVIGATION */

        .navbar {
            position: sticky;
            top: 0;
            z-index: 1000;
            height: 86px;
            padding: 0 7%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: rgba(247, 246, 238, .97);
            border-bottom: 1px solid transparent;
            transition: .3s ease;
        }

        .navbar.scrolled {
            height: 72px;
            border-color: var(--line);
            box-shadow: 0 8px 25px rgba(45, 55, 29, .045);
        }

        .logo {
            width: 124px;
            max-height: 55px;
            object-fit: contain;
        }

        .nav-center {
            display: flex;
            align-items: center;
            gap: 39px;
        }

        .nav-center a {
            position: relative;
            color: var(--text);
            font-size: 10px;
            font-weight: 600;
            transition: color .25s ease;
        }

        .nav-center a::after {
            content: "";
            position: absolute;
            left: 0;
            bottom: -8px;
            width: 0;
            height: 1px;
            background: var(--olive);
            transition: width .3s ease;
        }

        .nav-center a:hover::after {
            width: 100%;
        }

        .nav-right {
            display: flex;
            align-items: center;
            gap: 17px;
        }

        .nav-caption {
            color: var(--muted);
            font-family: var(--serif);
            font-size: 11px;
            font-style: italic;
        }

        .cart-link {
            min-height: 42px;
            padding: 0 17px;
            display: inline-flex;
            align-items: center;
            gap: 9px;
            background: var(--olive);
            border: 1px solid var(--olive);
            color: var(--ivory);
            font-size: 10px;
            font-weight: 600;
            transition: .3s ease;
        }

        .cart-link:hover {
            background: transparent;
            color: var(--olive);
        }

        .cart-icon {
            width: 15px;
            height: 15px;
        }

        /* HERO */

        .hero {
            position: relative;
            min-height: 690px;
            padding: 65px 7% 80px;
            display: grid;
            grid-template-columns: .86fr 1.14fr;
            align-items: center;
            gap: 5%;
            overflow: hidden;
        }

        .hero::before {
            content: "L";
            position: absolute;
            z-index: 0;
            right: 38%;
            top: -125px;
            color: rgba(45, 55, 29, .025);
            font-family: var(--serif);
            font-size: 600px;
            line-height: 1;
            pointer-events: none;
        }

        .hero-content {
            position: relative;
            z-index: 2;
            max-width: 500px;
            padding-left: 2%;
            animation: fadeUp .8s ease both;
        }

        .hero-kicker {
            margin-bottom: 29px;
        }

        .hero h1 {
            font-family: var(--serif);
            font-size: clamp(65px, 7.2vw, 100px);
            font-weight: 400;
            line-height: .99;
            letter-spacing: -4px;
        }

        .hero h1 span {
            display: block;
        }

        .hero h1 .italic {
            padding-left: 40px;
            color: var(--olive-light);
            font-style: italic;
        }

        .hero-description {
            max-width: 355px;
            margin-top: 30px;
            color: var(--muted);
            font-size: 11px;
            line-height: 2.1;
        }

        .hero-actions {
            margin-top: 33px;
            display: flex;
            align-items: center;
            gap: 25px;
        }

        .button-primary {
            min-height: 49px;
            padding: 0 21px;
            display: inline-flex;
            align-items: center;
            gap: 25px;
            background: var(--olive);
            border: 1px solid var(--olive);
            color: var(--ivory);
            font-size: 10px;
            font-weight: 700;
            transition: .3s ease;
        }

        .button-primary:hover {
            background: transparent;
            color: var(--olive);
        }

        .button-primary span {
            font-size: 17px;
            transition: transform .3s ease;
        }

        .button-primary:hover span {
            transform: translateX(5px);
        }

        .hero-secondary {
            padding-bottom: 6px;
            border-bottom: 1px solid var(--line);
            color: var(--olive);
            font-size: 9px;
            font-weight: 700;
        }

        .hero-visual {
            position: relative;
            z-index: 1;
            height: 525px;
            margin-right: 2%;
            animation: fadeUp 1s ease both;
        }

        .hero-main-image {
            width: 83%;
            height: 100%;
            margin-left: auto;
            object-fit: cover;
        }

        .hero-small-image {
            position: absolute;
            left: 0;
            bottom: 42px;
            width: 34%;
            height: 205px;
            object-fit: cover;
            border: 9px solid var(--ivory);
        }

        .hero-stamp {
            position: absolute;
            top: 30px;
            left: 2%;
            width: 100px;
            height: 100px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(45, 55, 29, .55);
            border-radius: 50%;
            background: var(--ivory);
            color: var(--olive);
            font-family: var(--serif);
            font-size: 11px;
            font-style: italic;
            text-align: center;
            transform: rotate(-12deg);
        }

        .hero-photo-caption {
            position: absolute;
            right: 0;
            bottom: -28px;
            color: var(--muted);
            font-family: var(--serif);
            font-size: 12px;
            font-style: italic;
        }

        .hero-index {
            position: absolute;
            top: 50%;
            right: -35px;
            color: var(--muted);
            font-size: 8px;
            letter-spacing: 2px;
            writing-mode: vertical-rl;
        }

        /* INTRO STRIP */

        .intro-strip {
            min-height: 78px;
            padding: 20px 7%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 38px;
            background: var(--olive);
            color: var(--ivory);
        }

        .intro-strip span {
            color: var(--lime);
            font-family: var(--serif);
            font-size: 20px;
            font-style: italic;
        }

        .intro-strip p {
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .intro-strip .dot {
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background: var(--lime);
        }

        /* SECTION HEADER */

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 30px;
        }

        .section-heading h2 {
            margin-top: 19px;
            font-family: var(--serif);
            font-size: clamp(42px, 5vw, 64px);
            font-weight: 400;
            line-height: 1.1;
            letter-spacing: -1.7px;
        }

        .section-heading h2 em {
            color: var(--olive-light);
            font-weight: 400;
        }

        .section-description {
            max-width: 340px;
            margin-bottom: 7px;
            color: var(--muted);
            font-size: 11px;
            line-height: 2;
        }

        /* CATEGORY */

        .category-section {
            padding: 112px 7% 105px;
            background: var(--ivory);
        }

        .category-top {
            margin-bottom: 45px;
        }

        .category-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            border-top: 1px solid var(--line);
            border-bottom: 1px solid var(--line);
        }

        .category-card {
            min-height: 195px;
            padding: 24px 24px 23px 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            border-right: 1px solid var(--line);
            transition: padding .3s ease;
        }

        .category-card:not(:first-child) {
            padding-left: 24px;
        }

        .category-card:last-child {
            border-right: 0;
        }

        .category-card:hover {
            padding-top: 17px;
        }

        .category-number {
            color: var(--muted);
            font-size: 8px;
            font-weight: 700;
            letter-spacing: 1.5px;
        }

        .category-card h3 {
            max-width: 220px;
            font-family: var(--serif);
            font-size: 26px;
            font-weight: 400;
            line-height: 1.2;
        }

        .category-link {
            width: fit-content;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            padding-bottom: 5px;
            border-bottom: 1px solid var(--line);
            font-size: 9px;
            font-weight: 700;
            transition: gap .3s ease;
        }

        .category-link:hover {
            gap: 19px;
        }

        .category-link span {
            font-size: 16px;
        }

        .category-empty {
            grid-column: 1 / -1;
            padding: 35px;
            color: var(--muted);
            text-align: center;
            font-size: 12px;
        }

        /* PRODUCTS */

        .product-section {
            padding: 112px 7% 120px;
            background: var(--ivory);
        }

        .product-heading {
            margin-bottom: 50px;
        }

        .product-heading-side {
            display: flex;
            align-items: flex-end;
            gap: 20px;
        }

        .product-heading-note {
            max-width: 165px;
            color: var(--muted);
            font-family: var(--serif);
            font-size: 12px;
            font-style: italic;
            line-height: 1.7;
        }

        .product-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 44px 22px;
        }

        .product-card {
            min-width: 0;
        }

        .product-card:first-child {
            grid-column: span 2;
        }

        .product-image-wrapper {
            position: relative;
            overflow: hidden;
            background: var(--ivory);
            aspect-ratio: 4 / 5;
        }

        .product-card:first-child .product-image-wrapper {
            aspect-ratio: 1.32 / 1;
        }

        .product-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform .7s cubic-bezier(.2, .65, .3, 1);
        }

        .product-card:hover .product-image {
            transform: scale(1.055);
        }

        .product-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            padding: 9px 12px;
            background: var(--lime);
            color: var(--olive);
            font-size: 8px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .product-card:first-child .product-badge {
            background: var(--ivory);
        }

        .product-info {
            padding-top: 17px;
        }

        .product-meta {
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .product-category {
            color: var(--olive-light);
            font-size: 8px;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        .product-number {
            color: var(--muted);
            font-size: 8px;
            letter-spacing: 1px;
        }

        .product-info h3 {
            margin-bottom: 8px;
            font-family: var(--serif);
            font-size: 20px;
            font-weight: 400;
            line-height: 1.35;
        }

        .product-card:first-child .product-info h3 {
            font-size: 25px;
        }

        .product-price {
            margin-bottom: 15px;
            color: var(--olive);
            font-size: 11px;
            font-weight: 700;
        }

        .detail-button {
            min-height: 39px;
            padding: 9px 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-top: 1px solid var(--line);
            color: var(--olive);
            font-size: 9px;
            font-weight: 700;
            transition: color .25s ease;
        }

        .detail-button span {
            font-size: 16px;
            transition: transform .25s ease;
        }

        .detail-button:hover {
            color: var(--olive-light);
        }

        .detail-button:hover span {
            transform: translateX(5px);
        }

        .product-empty {
            grid-column: 1 / -1;
            padding: 50px 20px;
            background: var(--ivory);
            color: var(--muted);
            text-align: center;
            font-size: 12px;
        }

        .all-products {
            margin-top: 60px;
            display: flex;
            justify-content: center;
        }

        .all-products a {
            min-height: 48px;
            padding: 0 23px;
            display: inline-flex;
            align-items: center;
            gap: 28px;
            border: 1px solid var(--olive);
            color: var(--olive);
            font-size: 9px;
            font-weight: 700;
            transition: .3s ease;
        }

        .all-products a:hover {
            background: var(--olive);
            color: var(--ivory);
        }

        .all-products span {
            font-size: 17px;
        }

        /* BRAND EDITORIAL */

        .editorial {
            position: relative;
            min-height: 570px;
            padding: 90px 7%;
            display: grid;
            grid-template-columns: 1fr 1fr;
            align-items: center;
            gap: 8%;
            overflow: hidden;
            background: var(--olive);
            color: var(--ivory);
        }

        .editorial::after {
            content: "LABITES";
            position: absolute;
            right: -20px;
            bottom: -95px;
            color: rgba(247, 246, 238, .035);
            font-family: var(--serif);
            font-size: 210px;
            letter-spacing: -10px;
            pointer-events: none;
        }

        .editorial-image {
            position: relative;
            z-index: 1;
            height: 385px;
        }

        .editorial-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .editorial-image-caption {
            position: absolute;
            right: -18px;
            bottom: 20px;
            padding: 14px 19px;
            background: var(--ivory);
            color: var(--olive);
            font-family: var(--serif);
            font-size: 12px;
            font-style: italic;
        }

        .editorial-content {
            position: relative;
            z-index: 1;
            max-width: 490px;
        }

        .editorial-content .eyebrow {
            color: var(--lime);
        }

        .editorial-content h2 {
            margin: 27px 0 23px;
            font-family: var(--serif);
            font-size: clamp(43px, 5vw, 65px);
            font-weight: 400;
            line-height: 1.08;
            letter-spacing: -1.8px;
        }

        .editorial-content h2 em {
            color: var(--lime);
            font-weight: 400;
        }

        .editorial-content p {
            max-width: 380px;
            color: rgba(247, 246, 238, .7);
            font-size: 11px;
            line-height: 2.1;
        }

        .editorial-link {
            margin-top: 31px;
            padding-bottom: 7px;
            display: inline-flex;
            align-items: center;
            gap: 15px;
            border-bottom: 1px solid rgba(247, 246, 238, .5);
            color: var(--ivory);
            font-size: 9px;
            font-weight: 700;
            transition: gap .3s ease;
        }

        .editorial-link:hover {
            gap: 22px;
        }

        .editorial-link span {
            font-size: 16px;
        }

        /* QUOTE */

        .quote-section {
            padding: 100px 7%;
            background: var(--ivory);
            text-align: center;
        }

        .quote-inner {
            max-width: 850px;
            margin: auto;
        }

        .quote-mark {
            display: block;
            margin-bottom: 10px;
            color: var(--olive-light);
            font-family: var(--serif);
            font-size: 65px;
            line-height: .8;
        }

        .quote-section h2 {
            font-family: var(--serif);
            font-size: clamp(31px, 4.4vw, 53px);
            font-weight: 400;
            line-height: 1.35;
        }

        .quote-section h2 em {
            color: var(--olive-light);
        }

        .quote-caption {
            margin-top: 25px;
            color: var(--muted);
            font-size: 8px;
            font-weight: 700;
            letter-spacing: 2px;
        }

        /* FOOTER */

        .footer {
            padding: 75px 7% 25px;
            background: var(--olive);
            color: var(--ivory);
        }

        .footer-inner {
            max-width: var(--container);
            margin: auto;
        }

        .footer-top {
            padding-bottom: 55px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 50px;
        }

        .footer-brand h3 {
            margin-bottom: 15px;
            font-family: var(--serif);
            font-size: 58px;
            font-weight: 400;
            letter-spacing: -2px;
        }

        .footer-brand p {
            max-width: 310px;
            color: rgba(247, 246, 238, .65);
            font-size: 10px;
            line-height: 2;
        }

        .footer-columns {
            display: flex;
            gap: 90px;
        }

        .footer-links h4 {
            margin-bottom: 22px;
            color: var(--lime);
            font-size: 8px;
            font-weight: 700;
            letter-spacing: 2px;
        }

        .footer-links a {
            width: fit-content;
            display: block;
            margin-bottom: 14px;
            color: rgba(247, 246, 238, .72);
            font-size: 10px;
            transition: .25s ease;
        }

        .footer-links a:hover {
            color: var(--lime);
            transform: translateX(4px);
        }

        .footer-bottom {
            padding-top: 21px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            border-top: 1px solid rgba(247, 246, 238, .17);
            color: rgba(247, 246, 238, .5);
            font-size: 9px;
        }

        /* ANIMATION */

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(22px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .reveal {
            opacity: 0;
            transform: translateY(22px);
            transition: opacity .7s ease, transform .7s ease;
        }

        .reveal.show {
            opacity: 1;
            transform: translateY(0);
        }

        /* TABLET */

        @media (max-width: 1000px) {
            .hero {
                min-height: 600px;
                gap: 3%;
            }

            .hero h1 {
                font-size: clamp(55px, 7vw, 76px);
            }

            .hero-visual {
                height: 440px;
            }

            .hero-small-image {
                height: 160px;
            }

            .category-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .category-card:nth-child(2) {
                border-right: 0;
            }

            .category-card:nth-child(3),
            .category-card:nth-child(4) {
                border-top: 1px solid var(--line);
            }

            .product-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .product-card:first-child .product-image-wrapper {
                aspect-ratio: 4 / 5;
            }

            .editorial {
                gap: 5%;
            }

            .footer-columns {
                gap: 45px;
            }
        }

        /* MOBILE */

        @media (max-width: 700px) {
            .container {
                width: 90%;
            }

            .navbar {
                height: 70px;
                padding: 0 5%;
            }

            .navbar.scrolled {
                height: 64px;
            }

            .logo {
                width: 94px;
            }

            .nav-center {
                gap: 14px;
            }

            .nav-center a {
                font-size: 9px;
            }

            .nav-caption {
                display: none;
            }

            .nav-right {
                gap: 0;
            }

            .cart-link {
                min-height: 36px;
                padding: 0 10px;
                font-size: 9px;
            }

            .hero {
                min-height: auto;
                padding: 62px 6% 75px;
                grid-template-columns: 1fr;
                gap: 42px;
            }

            .hero-content {
                padding-left: 0;
            }

            .hero h1 {
                font-size: clamp(59px, 12vw, 80px);
                letter-spacing: -2.5px;
            }

            .hero h1 .italic {
                padding-left: 25px;
            }

            .hero-description {
                max-width: 420px;
                margin-top: 24px;
                font-size: 11px;
            }

            .hero-visual {
                height: 390px;
                margin-right: 10px;
            }

            .hero-main-image {
                width: 86%;
            }

            .hero-small-image {
                width: 36%;
                height: 145px;
                bottom: 30px;
            }

            .hero-stamp {
                width: 78px;
                height: 78px;
                font-size: 9px;
            }

            .hero-index {
                right: -20px;
            }

            .intro-strip {
                min-height: 75px;
                padding: 18px 5%;
                gap: 12px;
            }

            .intro-strip p {
                font-size: 7px;
                letter-spacing: 1px;
                text-align: center;
            }

            .intro-strip span {
                font-size: 16px;
            }

            .intro-strip .dot {
                flex-shrink: 0;
            }

            .category-section,
            .product-section {
                padding: 78px 6%;
            }

            .section-heading {
                display: block;
            }

            .section-heading h2 {
                font-size: 43px;
            }

            .section-description {
                margin-top: 17px;
            }

            .category-top,
            .product-heading {
                margin-bottom: 33px;
            }

            .category-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .category-card {
                min-height: 165px;
                padding: 18px 13px 18px 0;
            }

            .category-card:not(:first-child) {
                padding-left: 13px;
            }

            .category-card h3 {
                font-size: 21px;
            }

            .category-link {
                gap: 7px;
                font-size: 8px;
            }

            .product-heading-side {
                margin-top: 15px;
            }

            .product-heading-note {
                font-size: 11px;
            }

            .product-grid {
                gap: 31px 13px;
            }

            .product-card:first-child {
                grid-column: span 2;
            }

            .product-card:first-child .product-image-wrapper {
                aspect-ratio: 1.25 / 1;
            }

            .product-image-wrapper {
                aspect-ratio: 4 / 5;
            }

            .product-info {
                padding-top: 12px;
            }

            .product-info h3 {
                font-size: 16px;
            }

            .product-card:first-child .product-info h3 {
                font-size: 20px;
            }

            .product-price {
                font-size: 10px;
            }

            .product-badge {
                top: 9px;
                left: 9px;
                padding: 7px 9px;
                font-size: 7px;
            }

            .all-products {
                margin-top: 40px;
            }

            .editorial {
                padding: 75px 6%;
                grid-template-columns: 1fr;
                gap: 45px;
            }

            .editorial-image {
                height: 330px;
                margin-right: 12px;
            }

            .editorial-content h2 {
                font-size: 48px;
            }

            .editorial::after {
                font-size: 100px;
                bottom: -25px;
            }

            .quote-section {
                padding: 75px 7%;
            }

            .quote-section h2 {
                font-size: 33px;
            }

            .footer {
                padding: 57px 6% 23px;
            }

            .footer-top {
                padding-bottom: 40px;
                flex-direction: column;
                gap: 38px;
            }

            .footer-brand h3 {
                font-size: 48px;
            }

            .footer-columns {
                width: 100%;
                justify-content: space-between;
                gap: 20px;
            }
        }

        @media (max-width: 390px) {
            .navbar {
                padding: 0 4%;
            }

            .logo {
                width: 78px;
            }

            .nav-center {
                gap: 9px;
            }

            .nav-center a {
                font-size: 8px;
            }

            .cart-link {
                padding: 0 8px;
            }

            .hero h1 {
                font-size: 56px;
            }

            .hero-visual {
                height: 300px;
            }

            .category-card h3 {
                font-size: 18px;
            }

            .product-info h3 {
                font-size: 14px;
            }

            .product-card:first-child .product-info h3 {
                font-size: 18px;
            }

            .product-category {
                font-size: 7px;
            }

            .footer-bottom {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: .01ms !important;
            }

            .reveal {
                opacity: 1;
                transform: none;
            }
        }
    </style>
    <link rel="stylesheet" href="assets/css/customer.css">
</head>

<body class="customer-page customer-home">

<!-- NAVIGATION -->
<header class="site-header navbar" id="navbar">

    <a class="brand-mark" href="index.php" aria-label="Beranda LABITES">
        <span class="brand-mark__name">LABITES</span>
        <span class="brand-mark__tagline">COOKIES &amp; MORE</span>
    </a>

    <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="customer-navigation">
        <span></span><span></span><span></span>
        <span class="sr-only">Buka menu</span>
    </button>

    <nav class="site-nav nav-center" id="customer-navigation" aria-label="Navigasi utama">
        <a class="is-active" href="index.php">Home</a>
        <a href="produk.php">Our Products</a>
        <a href="index.php#tentang">About Us</a>
        <a href="produk.php">Hampers</a>
    </nav>

    <div class="nav-right site-header__actions">
        <button class="icon-button" type="button" aria-label="Pencarian belum tersedia">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true">
                <circle cx="10.8" cy="10.8" r="6.3"></circle>
                <path d="m16 16 4.2 4.2"></path>
            </svg>
        </button>
        <a href="keranjang/index.php" class="icon-button cart-link" aria-label="Buka keranjang">
            <svg class="cart-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 8.5h14l-1 11H6l-1-11Z"></path>
                <path d="M8.5 8.5V7a3.5 3.5 0 0 1 7 0v1.5"></path>
            </svg>
        </a>
    </div>

</header>

<!-- HERO -->
<section class="hero-stage hero" aria-labelledby="hero-title">

    <div class="hero-stage__copy hero-content">

        <span class="hero-stage__eyebrow hero-kicker">Premium cookies, made with love</span>

        <h1 id="hero-title">Small Bites,<br>Big Happiness</h1>

        <p class="hero-stage__description hero-description">
            Indulge in our handcrafted cookies,<br class="hero-stage__desktop-break">
            baked to perfection with the finest ingredients.
        </p>

        <div class="hero-actions">

            <a class="hero-stage__cta button-primary" href="produk.php">
                Shop Now
                <span>↗</span>
            </a>

        </div>

    </div>

    <div class="hero-stage__visual hero-visual">
        <span class="hero-stage__blob hero-stage__blob--top" aria-hidden="true"></span>
        <span class="hero-stage__blob hero-stage__blob--bottom" aria-hidden="true"></span>

        <img
            src="<?= e($heroImage) ?>"
            alt="Cookies pilihan LABITES"
            class="hero-stage__image hero-main-image"
        >

        <div class="hero-stage__badge" aria-label="LABITES Cookies and More">
            <svg viewBox="0 0 120 120" aria-hidden="true">
                <defs>
                    <path id="badge-arc" d="M 60,60 m -45,0 a 45,45 0 1,1 90,0 a 45,45 0 1,1 -90,0"></path>
                </defs>
                <text><textPath href="#badge-arc">LABITES • COOKIES &amp; MORE • </textPath></text>
                <path class="hero-stage__badge-star" d="m60 47 3.1 9 9 3.1-9 3.1-3.1 9-3.1-9-9-3.1 9-3.1Z"></path>
            </svg>
        </div>

        <img
            src="<?= e($cookiePhotoTwo) ?>"
            alt="Cookies fresh from the oven"
            class="hero-small-image"
        >

        <div class="hero-stamp">
            Baked with<br>love & care
        </div>

        <span class="hero-photo-caption">
            A little happiness in every bite.
        </span>

        <span class="hero-index">THE LABITES COLLECTION — 001</span>

    </div>

</section>

<!-- INTRO STRIP -->
<section class="intro-strip">
    <p>Thoughtfully made</p>
    <span>✳</span>
    <p>Lovingly shared</p>
    <span>✳</span>
    <p>Happily enjoyed</p>
</section>

<!-- KATEGORI -->
<section class="category-section" id="kategori">

    <div class="container">

        <div class="section-heading category-top reveal">

            <div>
                <span class="eyebrow">Kategori Produk</span>

                <h2>
                    A little something<br>
                    <em>for everyone.</em>
                </h2>
            </div>

            <p class="section-description">
                Setiap pilihan punya cerita dan rasa tersendiri.
                Temukan koleksi yang paling cocok untuk menemani
                harimu atau diberikan kepada orang tersayang.
            </p>

        </div>

        <div class="category-grid">

            <?php if (!empty($categories)): ?>

                <?php foreach ($categories as $index => $category): ?>

                    <?php
                        $categoryProduct = !empty($products)
                            ? $products[$index % count($products)]
                            : null;
                        $categoryImage = !empty($categoryProduct['image'])
                            ? 'uploads/produk/' . basename($categoryProduct['image'])
                            : $cookiePhotoTwo;
                    ?>

                    <article class="category-card reveal">

                        <div class="category-image">
                            <img
                                src="<?= e($categoryImage) ?>"
                                alt="<?= e($category['name']) ?>"
                                loading="lazy"
                            >
                        </div>

                        <span class="category-number">
                            COLLECTION / <?= str_pad($index + 1, 2, '0', STR_PAD_LEFT) ?>
                        </span>

                        <h3><?= e($category['name']) ?></h3>

                        <a
                            href="produk.php?kategori=<?= (int)$category['id'] ?>"
                            class="category-link"
                        >
                            Lihat koleksi
                            <span>↗</span>
                        </a>

                    </article>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="category-empty">
                    Kategori produk belum tersedia.
                </div>

            <?php endif; ?>

        </div>

    </div>

</section>

<!-- PRODUK -->
<section class="product-section" id="produk">

    <div class="container">

        <div class="section-heading product-heading reveal">

            <div>
                    <span class="eyebrow">Koleksi LaBites</span>

                <h2>
                    Temukan rasa<br>
                    <em>favoritmu.</em>
                </h2>
            </div>

            <div class="product-heading-side">
                <p class="product-heading-note">
                    Kue kering premium untuk hadiah, perayaan kecil, dan
                    momen hangat setiap hari.
                </p>
            </div>

        </div>

        <div class="product-grid">

            <?php if (empty($products)): ?>

                <div class="product-empty">
                    Produk LABITES akan segera hadir.
                </div>

            <?php else: ?>

                <?php foreach ($products as $index => $product): ?>

                    <article class="product-card <?= $index === 0 ? 'product-card-featured' : '' ?> reveal">

                        <div class="product-image-wrapper">

                            <?php if (!empty($product['image'])): ?>

                                <img
                                    src="uploads/produk/<?= rawurlencode(basename($product['image'])) ?>"
                                    alt="<?= e($product['name']) ?>"
                                    class="product-image"
                                    loading="lazy"
                                    onerror="this.onerror=null;this.src='<?= e($cookiePhoto) ?>';"
                                >

                            <?php else: ?>

                                <img
                                    src="<?= e($cookiePhoto) ?>"
                                    alt="Foto sementara produk LABITES"
                                    class="product-image"
                                    loading="lazy"
                                >

                            <?php endif; ?>

                        </div>

                        <div class="product-info">

                            <div class="product-meta">
                                <span class="product-category">
                                    <?= $index === 0 ? 'PRODUK UNGGULAN' : e($product['category_name'] ?? 'Cookies') ?>
                                </span>

                                <span class="product-number">
                                    NO. <?= str_pad($index + 1, 2, '0', STR_PAD_LEFT) ?>
                                </span>
                            </div>

                            <h3><?= e($product['name']) ?></h3>

                            <?php if ($index === 0 && !empty($product['description'])): ?>
                                <p class="product-description">
                                    <?= nl2br(e($product['description'])) ?>
                                </p>
                            <?php endif; ?>

                            <p class="product-price">
                                <?= rupiah($product['price']) ?>
                            </p>

                            <a
                                href="detail-produk.php?id=<?= (int)$product['id'] ?>"
                                class="detail-button"
                            >
                                Lihat detail
                                <span>↗</span>
                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

        <div class="all-products reveal">
            <a href="produk.php">
                Jelajahi Semua Produk
                <span>↗</span>
            </a>
        </div>

    </div>

</section>

<!-- OUR STORY -->
<section class="editorial" id="tentang">

    <div class="editorial-image reveal">

        <img
            src="<?= e($cookiePhotoThree) ?>"
            alt="Cookies LABITES untuk momen spesial"
            loading="lazy"
            onerror="this.onerror=null;this.src='<?= e($cookiePhotoTwo) ?>';"
        >

        <span class="editorial-image-caption">
            Made to be shared.
        </span>

    </div>

    <div class="editorial-content reveal">

        <span class="eyebrow">A Little Story About Us</span>

        <h2>
            A Little Taste<br>
            <em>of Happiness</em>
        </h2>

        <p>
            LaBites hadir untuk membawa kebahagiaan melalui setiap
            gigitan kue kering istimewa, dibuat dengan penuh cinta.
        </p>

        <a href="#tentang" class="editorial-link">
            Tentang Kami
            <span>↗</span>
        </a>

    </div>

</section>

<!-- BRAND QUOTE -->
<section class="quote-section reveal">

    <div class="quote-inner">

        <span class="quote-mark">“</span>

        <h2>
            Happiness is made of
            <em>little things</em>
            shared with the right people.
        </h2>

        <p class="quote-caption">
            A LITTLE REMINDER FROM LABITES
        </p>

    </div>

</section>

<!-- FOOTER -->
<footer class="footer">

    <div class="footer-inner">

        <div class="footer-top">

            <div class="footer-brand">

                <img
                    src="assets/images/logo-labites-customer.png"
                    alt="LABITES"
                    class="footer-logo"
                >

                <p>
                    Cookies & hampers, thoughtfully made
                    and lovingly shared. Bringing a little
                    happiness to your everyday moments.
                </p>

            </div>

            <div class="footer-columns">

                <div class="footer-links">

                    <h4>NAVIGASI</h4>

                    <a href="index.php">Beranda</a>
                    <a href="#kategori">Kategori</a>
                    <a href="produk.php">Produk</a>
                    <a href="#tentang">Tentang Kami</a>

                </div>

                <div class="footer-links">

                    <h4>PESANAN</h4>

                    <a href="keranjang/index.php">Keranjang</a>
                    <a href="produk.php">Belanja Produk</a>

                </div>

            </div>

        </div>

        <div class="footer-bottom">

            <p>
                &copy; <?= date('Y') ?> LABITES. All Rights Reserved.
            </p>

            <p>
                Made with love, shared with joy.
            </p>

        </div>

    </div>

</footer>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // Navbar berubah ketika halaman di-scroll
    const navbar = document.getElementById('navbar');

    function updateNavbar() {
        if (window.scrollY > 30) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    }

    updateNavbar();

    window.addEventListener('scroll', updateNavbar, {
        passive: true
    });

    // Animasi elemen ketika masuk ke layar
    const revealElements = document.querySelectorAll('.reveal');

    const reduceMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)'
    ).matches;

    if (reduceMotion || !('IntersectionObserver' in window)) {
        revealElements.forEach(function (element) {
            element.classList.add('show');
        });

        return;
    }

    const observer = new IntersectionObserver(
        function (entries, observer) {

            entries.forEach(function (entry) {

                if (entry.isIntersecting) {
                    entry.target.classList.add('show');
                    observer.unobserve(entry.target);
                }

            });

        },
        {
            threshold: 0.12,
            rootMargin: '0px 0px -25px 0px'
        }
    );

    revealElements.forEach(function (element) {
        observer.observe(element);
    });

});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const menuToggle = document.querySelector('.menu-toggle');
    const header = document.querySelector('.site-header');

    if (!menuToggle || !header) return;

    menuToggle.addEventListener('click', function () {
        const isOpen = header.classList.toggle('is-menu-open');
        menuToggle.setAttribute('aria-expanded', String(isOpen));
    });

    header.querySelectorAll('.site-nav a').forEach(function (link) {
        link.addEventListener('click', function () {
            header.classList.remove('is-menu-open');
            menuToggle.setAttribute('aria-expanded', 'false');
        });
    });
});
</script>

</body>
</html>
