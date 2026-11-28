<?php
session_start();

require_once __DIR__ . '/../config/database.php';

// Ambil kode pesanan dan token dari session
$orderCode = $_SESSION['pesanan_berhasil'] ?? '';
$accessToken = $_SESSION['token_pesanan'] ?? '';

if ($orderCode === '' || $accessToken === '') {
    header('Location: ../index.php');
    exit;
}

// Ambil pesanan berdasarkan kode dan token
$stmt = $pdo->prepare("
    SELECT
        order_code,
        total_amount,
        shipping_cost,
        grand_total,
        payment_status,
        order_status
    FROM orders
    WHERE order_code = ?
      AND access_token = ?
    LIMIT 1
");

$stmt->execute([$orderCode, $accessToken]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    exit('Pesanan tidak ditemukan.');
}

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function rupiah($amount): string
{
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

// Link khusus untuk membuka kembali pembayaran
$paymentUrl = 'pembayaran.php?token=' . urlencode($accessToken);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Berhasil - LABITES</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --olive: #2D371D;
            --olive-light: #465333;
            --cream: #F7F6EE;
            --yellow: #F3D77A;
            --text: #303526;
            --muted: #858779;
            --white: #FFFFFF;
            --border: #EAEADF;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--cream);
            color: var(--text);
            min-height: 100vh;
        }

        a {
            text-decoration: none;
        }

        .navbar {
            height: 76px;
            padding: 0 7%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: rgba(255,255,255,.92);
            border-bottom: 1px solid var(--border);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--olive);
            font-size: 23px;
            font-weight: 700;
            letter-spacing: 2px;
        }

        .brand img {
            width: 43px;
            height: 43px;
            object-fit: contain;
        }

        .nav-link {
            color: var(--olive);
            font-size: 13px;
            font-weight: 600;
        }

        .page {
            min-height: calc(100vh - 76px);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 55px 20px;
        }

        .success-card {
            width: 100%;
            max-width: 650px;
            background: var(--white);
            border-radius: 24px;
            padding: 48px;
            box-shadow: 0 15px 55px rgba(45,55,29,.07);
            text-align: center;
            animation: appear .7s ease both;
        }

        .success-icon {
            width: 82px;
            height: 82px;
            border-radius: 50%;
            background: #F0F3E5;
            color: var(--olive);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            font-size: 38px;
        }

        .eyebrow {
            color: #92977F;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 3px;
            text-transform: uppercase;
            margin-bottom: 12px;
        }

        h1 {
            font-family: 'Playfair Display', serif;
            color: var(--olive);
            font-size: 37px;
            line-height: 1.2;
            margin-bottom: 15px;
        }

        .description {
            color: var(--muted);
            font-size: 14px;
            line-height: 1.8;
            max-width: 440px;
            margin: 0 auto 32px;
        }

        .order-box {
            background: #FAFAF6;
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 23px;
            text-align: left;
        }

        .order-label {
            color: var(--muted);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        .order-code-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .order-code {
            color: var(--olive);
            font-size: 18px;
            font-weight: 700;
            letter-spacing: .5px;
            word-break: break-word;
        }

        .copy-btn {
            border: 0;
            background: #E9EDDC;
            color: var(--olive);
            border-radius: 8px;
            padding: 9px 12px;
            font-family: inherit;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            transition: .25s;
            flex-shrink: 0;
        }

        .copy-btn:hover {
            background: var(--yellow);
        }

        .divider {
            height: 1px;
            background: var(--border);
            margin: 23px 0;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 15px;
            font-size: 13px;
        }

        .summary-row span:first-child {
            color: var(--muted);
        }

        .summary-row strong {
            color: var(--text);
            font-weight: 600;
            text-align: right;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-top: 22px;
        }

        .total-row span {
            font-size: 13px;
            font-weight: 700;
            color: var(--olive);
        }

        .total-price {
            color: var(--olive);
            font-size: 25px;
            font-weight: 700;
        }

        .payment-note {
            background: #FFF9E9;
            border: 1px solid #F3E8C6;
            padding: 16px;
            border-radius: 12px;
            margin-top: 22px;
            text-align: left;
        }

        .payment-note strong {
            display: block;
            color: var(--olive);
            font-size: 13px;
            margin-bottom: 5px;
        }

        .payment-note p {
            color: #82785D;
            font-size: 12px;
            line-height: 1.7;
        }

        .primary-btn {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            margin-top: 25px;
            padding: 16px 20px;
            background: var(--olive);
            color: var(--white);
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            transition: .3s;
        }

        .primary-btn:hover {
            background: var(--olive-light);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(45,55,29,.15);
        }

        .back-link {
            display: inline-block;
            margin-top: 19px;
            color: var(--muted);
            font-size: 12px;
            font-weight: 600;
            transition: .2s;
        }

        .back-link:hover {
            color: var(--olive);
        }

        .secure-note {
            margin-top: 27px;
            color: #A0A192;
            font-size: 11px;
            line-height: 1.7;
        }

        @keyframes appear {
            from {
                opacity: 0;
                transform: translateY(18px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 600px) {
            .navbar {
                height: 65px;
                padding: 0 5%;
            }

            .brand {
                font-size: 19px;
            }

            .brand img {
                width: 36px;
                height: 36px;
            }

            .page {
                padding: 30px 15px;
            }

            .success-card {
                padding: 30px 20px;
                border-radius: 18px;
            }

            h1 {
                font-size: 29px;
            }

            .success-icon {
                width: 70px;
                height: 70px;
                font-size: 32px;
            }

            .order-box {
                padding: 18px;
            }

            .order-code {
                font-size: 15px;
            }

            .total-price {
                font-size: 21px;
            }
        }
    </style>
    <link rel="stylesheet" href="../assets/css/customer.css">
</head>

<body class="customer-page customer-checkout">

<nav class="navbar">
    <a href="../index.php" class="brand">
        <img src="../assets/images/logo-labites-customer.png" alt="LABITES">
        <span>LABITES</span>
    </a>

    <a href="../index.php" class="nav-link">Kembali ke Toko</a>
</nav>

<main class="page">
    <section class="success-card">

        <div class="success-icon">✓</div>

        <p class="eyebrow">Order Confirmation</p>

        <h1>Pesanan Berhasil Dibuat!</h1>

        <p class="description">
            Terima kasih sudah memilih LABITES.
            Pesanan lu berhasil kami terima.
            Satu langkah lagi, selesaikan pembayaran untuk melanjutkan pesanan.
        </p>

        <div class="order-box">

            <p class="order-label">Kode Pesanan</p>

            <div class="order-code-row">
                <span class="order-code" id="orderCode">
                    <?= e($order['order_code']) ?>
                </span>

                <button
                    type="button"
                    class="copy-btn"
                    id="copyOrder"
                >
                    Salin Kode
                </button>
            </div>

            <div class="divider"></div>

            <div class="summary-row">
                <span>Total Produk</span>
                <strong><?= rupiah($order['total_amount']) ?></strong>
            </div>

            <div class="summary-row">
                <span>Ongkos Kirim</span>
                <strong><?= rupiah($order['shipping_cost']) ?></strong>
            </div>

            <div class="divider"></div>

            <div class="total-row">
                <span>Total Pembayaran</span>
                <strong class="total-price">
                    <?= rupiah($order['grand_total']) ?>
                </strong>
            </div>

        </div>

        <div class="payment-note">
            <strong>Jangan lupa selesaikan pembayaran</strong>
            <p>
                Silakan lanjutkan ke halaman pembayaran untuk melihat
                informasi transfer SeaBank dan mengunggah bukti pembayaran.
            </p>
        </div>

        <a href="<?= e($paymentUrl) ?>" class="primary-btn">
            Lihat Instruksi Pembayaran &nbsp; →
        </a>

        <a href="../index.php" class="back-link">
            Kembali ke halaman utama
        </a>

        <p class="secure-note">
            Simpan kode pesanan dan tautan pembayaran khusus ini.
            Tautan tersebut dapat digunakan untuk membuka kembali informasi pesanan.
        </p>

    </section>
</main>

<footer>
    <div class="footer-content">
        <div class="footer-brand">
            <h2>LABITES.</h2>
            <p>Sweet treats, made with love. Menghadirkan pilihan kue kering dan hampers untuk melengkapi setiap momen spesial bersama orang tersayang.</p>
        </div>
        <nav class="footer-links">
            <a href="../index.php">Home</a>
            <a href="../produk.php">Our Products</a>
            <a href="../index.php#tentang">About Us</a>
            <a href="../keranjang/index.php">Keranjang</a>
        </nav>
    </div>
    <div class="copyright">&copy; 2026 LABITES. All Rights Reserved.</div>
</footer>

<script>
document.getElementById('copyOrder').addEventListener('click', async function () {
    const code = document.getElementById('orderCode').textContent.trim();
    const button = this;

    try {
        await navigator.clipboard.writeText(code);
        button.textContent = 'Tersalin ✓';
    } catch (error) {
        button.textContent = 'Gagal menyalin';
    }

    setTimeout(() => {
        button.textContent = 'Salin Kode';
    }, 2000);
});
</script>

</body>
</html>
