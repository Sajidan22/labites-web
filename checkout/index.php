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

if (empty($_SESSION['keranjang'])) {
    header('Location: ../keranjang/index.php');
    exit;
}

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

$total = 0;

foreach ($produk as $item) {
    $jumlah = (int)($keranjang[$item['id']] ?? 0);

    if ($jumlah < 1 || $jumlah > (int)$item['stock']) {
        exit('Stok salah satu produk berubah. Silakan periksa kembali keranjang.');
    }

    $total += (float)$item['price'] * $jumlah;
}

if (count($produk) !== count($keranjang)) {
    exit('Salah satu produk tidak tersedia. Silakan periksa kembali keranjang.');
}

$error = '';
$nama = '';
$whatsapp = '';
$alamat = '';
$catatan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = trim($_POST['nama'] ?? '');
    $whatsapp = trim($_POST['whatsapp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $catatan = trim($_POST['catatan'] ?? '');

    if ($nama === '' || $whatsapp === '' || $alamat === '') {
        $error = 'Nama, nomor WhatsApp, dan alamat wajib diisi.';
    } elseif (!preg_match('/^[0-9+\-\s]{9,20}$/', $whatsapp)) {
        $error = 'Format nomor WhatsApp tidak valid.';
    } elseif (strlen($alamat) > 2000 || strlen($catatan) > 1000) {
        $error = 'Alamat atau catatan terlalu panjang.';
    } else {
        $_SESSION['checkout'] = [
            'nama' => $nama,
            'whatsapp' => $whatsapp,
            'alamat' => $alamat,
            'catatan' => $catatan
        ];

        header('Location: konfirmasi.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - LABITES</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --olive: #2D371D;
            --olive-light: #414D2B;
            --cream: #F7F6EE;
            --yellow: #F3D77A;
            --lime: #D2DB76;
            --text: #303526;
            --muted: #858879;
            --border: #EAEADF;
            --white: #FFFFFF;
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
            line-height: 1.6;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        /* NAVBAR */
        .navbar {
            height: 82px;
            padding: 0 7%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: rgba(255,255,255,.94);
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 100;
            backdrop-filter: blur(12px);
        }

        .brand img {
            width: 145px;
            max-height: 55px;
            object-fit: contain;
        }

        .back-link {
            color: var(--olive);
            font-size: 14px;
            font-weight: 700;
            transition: .25s;
        }

        .back-link:hover {
            color: #87934D;
            transform: translateX(-3px);
        }

        /* HERO */
        .hero {
            padding: 65px 20px 55px;
            text-align: center;
            background:
                radial-gradient(circle at 15% 20%, rgba(210,219,118,.22), transparent 30%),
                radial-gradient(circle at 85% 80%, rgba(243,215,122,.22), transparent 30%),
                var(--cream);
        }

        .eyebrow {
            display: inline-block;
            padding: 8px 17px;
            border-radius: 30px;
            background: #ECEFD9;
            color: var(--olive);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 17px;
        }

        .hero h1 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(35px, 5vw, 54px);
            color: var(--olive);
            line-height: 1.2;
            margin-bottom: 13px;
        }

        .hero p {
            max-width: 520px;
            margin: auto;
            color: var(--muted);
            font-size: 14px;
        }

        /* MAIN */
        .container {
            max-width: 1180px;
            padding: 0 25px 85px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1.35fr .75fr;
            gap: 28px;
            align-items: start;
        }

        .card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 22px;
            padding: 32px;
            box-shadow: 0 12px 35px rgba(45,55,29,.045);
        }

        .card-heading {
            display: flex;
            align-items: center;
            gap: 13px;
            margin-bottom: 27px;
        }

        .heading-icon {
            width: 43px;
            height: 43px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 13px;
            background: #F0F1E3;
            color: var(--olive);
            font-size: 20px;
        }

        .card-heading h2 {
            font-family: 'Playfair Display', serif;
            font-size: 23px;
            color: var(--olive);
        }

        .card-heading p {
            color: var(--muted);
            font-size: 12px;
            margin-top: 2px;
        }

        /* FORM */
        .form-group {
            margin-bottom: 21px;
        }

        .form-group label {
            display: block;
            margin-bottom: 9px;
            color: var(--olive);
            font-size: 13px;
            font-weight: 700;
        }

        .required {
            color: #C45C4A;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid #E5E6DC;
            border-radius: 11px;
            background: #FCFCF9;
            color: var(--text);
            font-family: inherit;
            font-size: 14px;
            outline: none;
            transition: .25s;
        }

        .form-group input {
            height: 51px;
        }

        .form-group textarea {
            min-height: 115px;
            resize: vertical;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color: #9BA66B;
            background: white;
            box-shadow: 0 0 0 4px rgba(210,219,118,.17);
        }

        .form-group input::placeholder,
        .form-group textarea::placeholder {
            color: #B2B4A9;
        }

        .field-hint {
            color: var(--muted);
            font-size: 11px;
            margin-top: 7px;
        }

        .error {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            padding: 14px 16px;
            margin-bottom: 23px;
            border-radius: 11px;
            background: #FFF0ED;
            border: 1px solid #F4D2CC;
            color: #A33F32;
            font-size: 13px;
        }

        .submit-btn {
            width: 100%;
            min-height: 54px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 9px;
            border: none;
            border-radius: 12px;
            background: var(--olive);
            color: white;
            font-family: inherit;
            font-size: 14px;
            font-weight: 800;
            cursor: pointer;
            transition: .3s;
        }

        .submit-btn:hover {
            background: var(--olive-light);
            transform: translateY(-2px);
            box-shadow: 0 9px 20px rgba(45,55,29,.17);
        }

        /* SUMMARY */
        .summary-card {
            position: sticky;
            top: 105px;
        }

        .summary-heading {
            font-family: 'Playfair Display', serif;
            color: var(--olive);
            font-size: 23px;
            margin-bottom: 7px;
        }

        .summary-subtitle {
            color: var(--muted);
            font-size: 12px;
            margin-bottom: 22px;
        }

        .product {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
            padding: 17px 0;
            border-bottom: 1px solid var(--border);
        }

        .product-name {
            color: var(--olive);
            font-size: 14px;
            font-weight: 800;
            margin-bottom: 5px;
        }

        .product-quantity {
            color: var(--muted);
            font-size: 12px;
        }

        .product-price {
            color: var(--olive);
            font-size: 13px;
            font-weight: 800;
            white-space: nowrap;
        }

        .summary-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-top: 22px;
            padding: 19px;
            border-radius: 13px;
            background: #F3F4E9;
        }

        .summary-total span:first-child {
            color: var(--olive);
            font-size: 13px;
            font-weight: 700;
        }

        .summary-total strong {
            color: var(--olive);
            font-size: 20px;
            font-weight: 800;
            text-align: right;
        }

        .summary-note {
            margin-top: 17px;
            display: flex;
            gap: 9px;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.6;
        }

        .summary-note span {
            color: #89934D;
            font-size: 16px;
        }

        .secure-note {
            margin-top: 24px;
            padding-top: 18px;
            border-top: 1px solid var(--border);
            color: var(--muted);
            font-size: 11px;
            text-align: center;
        }

        /* FOOTER */
        footer {
            background: var(--olive);
            color: white;
            padding: 45px 7% 23px;
        }

        .footer-content {
            max-width: 1180px;
            margin: auto;
            display: flex;
            justify-content: space-between;
            gap: 35px;
            flex-wrap: wrap;
            padding-bottom: 30px;
        }

        .footer-brand {
            max-width: 350px;
        }

        .footer-brand h2 {
            font-family: 'Playfair Display', serif;
            font-size: 25px;
            margin-bottom: 10px;
        }

        .footer-brand p {
            color: #D4D8C9;
            font-size: 12px;
            line-height: 1.8;
        }

        .footer-links {
            display: flex;
            gap: 25px;
            flex-wrap: wrap;
            align-items: center;
        }

        .footer-links a {
            color: #E2E5D9;
            font-size: 12px;
            transition: .2s;
        }

        .footer-links a:hover {
            color: var(--yellow);
        }

        .copyright {
            max-width: 1180px;
            margin: auto;
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,.15);
            color: #BFC5B1;
            text-align: center;
            font-size: 11px;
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
        @media (max-width: 850px) {
            .container {
                grid-template-columns: 1fr;
                max-width: 680px;
            }

            .summary-card {
                position: static;
            }
        }

        @media (max-width: 550px) {
            .navbar {
                height: 70px;
                padding: 0 5%;
            }

            .brand img {
                width: 115px;
            }

            .back-link {
                font-size: 12px;
            }

            .hero {
                padding: 48px 20px 40px;
            }

            .container {
                padding: 0 15px 55px;
                gap: 18px;
            }

            .card {
                padding: 23px 19px;
                border-radius: 17px;
            }

            .card-heading h2,
            .summary-heading {
                font-size: 21px;
            }

            .summary-total strong {
                font-size: 17px;
            }

            footer {
                padding: 35px 7% 20px;
            }

            .footer-content {
                gap: 23px;
            }

            .footer-links {
                gap: 17px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                scroll-behavior: auto !important;
                transition-duration: .01ms !important;
                animation-duration: .01ms !important;
            }
        }
    </style>
    <link rel="stylesheet" href="../assets/css/customer.css">
</head>

<body class="customer-page customer-checkout">

<header class="navbar">
    <a href="../index.php" class="brand">
        <img src="../assets/images/logo-labites-customer.png" alt="LABITES">
    </a>

    <a href="../keranjang/index.php" class="back-link">
        ← Kembali ke Keranjang
    </a>
</header>

<section class="hero">
    <span class="eyebrow">Almost Yours</span>
    <h1>Complete Your Order.</h1>
    <p>
        Satu langkah lagi menuju kebahagiaan kecilmu.
        Lengkapi data pengiriman sebelum melanjutkan pesanan.
    </p>
</section>

<nav class="checkout-progress" aria-label="Progress checkout">
    <span class="current">1 Data pelanggan</span>
    <span>2 Konfirmasi</span>
    <span>3 Pembayaran</span>
</nav>

<main class="container">

    <section class="card reveal">

        <div class="card-heading">
            <div class="heading-icon">✎</div>
            <div>
                <h2>Data Pemesanan</h2>
                <p>Lengkapi informasi untuk pengiriman pesananmu.</p>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="error">
                <span>⚠</span>
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label for="nama">
                    Nama Lengkap <span class="required">*</span>
                </label>
                <input
                    type="text"
                    id="nama"
                    name="nama"
                    value="<?= e($nama) ?>"
                    maxlength="100"
                    placeholder="Masukkan nama lengkapmu"
                    autocomplete="name"
                    required
                >
            </div>

            <div class="form-group">
                <label for="whatsapp">
                    Nomor WhatsApp <span class="required">*</span>
                </label>
                <input
                    type="tel"
                    id="whatsapp"
                    name="whatsapp"
                    value="<?= e($whatsapp) ?>"
                    placeholder="Contoh: 081234567890"
                    maxlength="20"
                    autocomplete="tel"
                    required
                >
                <p class="field-hint">
                    Pastikan nomor WhatsApp aktif agar kami mudah menghubungimu.
                </p>
            </div>

            <div class="form-group">
                <label for="alamat">
                    Alamat Pengiriman <span class="required">*</span>
                </label>
                <textarea
                    id="alamat"
                    name="alamat"
                    maxlength="2000"
                    placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota, dan kode pos..."
                    autocomplete="street-address"
                    required
                ><?= e($alamat) ?></textarea>
            </div>

            <div class="form-group">
                <label for="catatan">
                    Catatan Pesanan <span style="color:#999;font-weight:400;">(Opsional)</span>
                </label>
                <textarea
                    id="catatan"
                    name="catatan"
                    maxlength="1000"
                    placeholder="Contoh: Mohon dikirim dengan hati-hati..."
                ><?= e($catatan) ?></textarea>
            </div>

            <button type="submit" class="submit-btn">
                Lanjutkan ke Konfirmasi <span>→</span>
            </button>

        </form>

    </section>

    <aside class="card summary-card reveal">

        <h2 class="summary-heading">Order Summary.</h2>
        <p class="summary-subtitle">
            Periksa kembali pilihan manismu.
        </p>

        <?php foreach ($produk as $item): ?>

            <?php
                $jumlah = (int)$keranjang[$item['id']];
                $subtotal = (float)$item['price'] * $jumlah;
            ?>

            <div class="product">
                <div>
                    <p class="product-name"><?= e($item['name']) ?></p>
                    <p class="product-quantity">
                        <?= $jumlah ?> × <?= rupiah($item['price']) ?>
                    </p>
                </div>

                <strong class="product-price">
                    <?= rupiah($subtotal) ?>
                </strong>
            </div>

        <?php endforeach; ?>

        <div class="summary-total">
            <span>Total Belanja</span>
            <strong><?= rupiah($total) ?></strong>
        </div>

        <div class="summary-note">
            <span>♡</span>
            <p>
                Total di atas merupakan harga produk.
                Biaya pengiriman, jika ada, akan diinformasikan pada tahap berikutnya.
            </p>
        </div>

        <div class="secure-note">
            Made with love, packed with happiness.
        </div>

    </aside>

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
        © 2026 LABITES. All Rights Reserved.
    </div>
</footer>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const revealElements = document.querySelectorAll('.reveal');

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('show');
                    observer.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.08
        });

        revealElements.forEach(function (element) {
            observer.observe(element);
        });
    } else {
        revealElements.forEach(function (element) {
            element.classList.add('show');
        });
    }
});
</script>

</body>
</html>
