<?php
session_start();

require_once __DIR__ . '/../config/database.php';

$token = $_GET['token'] ?? '';

if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
    http_response_code(400);
    exit('Link pembayaran tidak valid.');
}

$stmt = $pdo->prepare("
    SELECT
        o.id,
        o.order_code,
        o.order_date,
        o.total_amount,
        o.shipping_cost,
        o.grand_total,
        o.payment_status,
        o.order_status,
        p.id AS payment_id,
        p.payment_method,
        p.verification_status,
        p.rejection_note,
        p.proof_file
    FROM orders o
    LEFT JOIN payments p ON p.order_id = o.id
    WHERE o.access_token = ?
    ORDER BY p.created_at DESC, p.id DESC
    LIMIT 1
");

$stmt->execute([$token]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    exit('Pesanan tidak ditemukan.');
}

if (empty($_SESSION['csrf_upload'])) {
    $_SESSION['csrf_upload'] = bin2hex(random_bytes(32));
}

function e($value): string
{
    return htmlspecialchars((string)($value ?? '-'), ENT_QUOTES, 'UTF-8');
}

function rupiah($amount): string
{
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

$statusPembayaran = [
    'pending' => 'Menunggu Pembayaran',
    'paid' => 'Pembayaran Berhasil',
    'failed' => 'Pembayaran Gagal',
    'refunded' => 'Dana Dikembalikan'
];

$statusVerifikasi = [
    'not_uploaded' => 'Belum Mengunggah Bukti',
    'waiting' => 'Menunggu Verifikasi Admin',
    'rejected' => 'Bukti Transfer Ditolak',
    'verified' => 'Pembayaran Terverifikasi'
];

$isPaid = $order['payment_status'] === 'paid';
$isCancelled = $order['order_status'] === 'cancelled';
$isWaiting = $order['verification_status'] === 'waiting';
$isRejected = $order['verification_status'] === 'rejected';

$canUpload = !$isPaid && !$isCancelled && !$isWaiting;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - LABITES</title>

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
            --soft-green: #F0F3E5;
            --soft-yellow: #FFF9E9;
            --soft-red: #FFF0EC;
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
            background: rgba(255,255,255,.94);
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
            max-width: 1120px;
            margin: auto;
            padding: 55px 25px 80px;
        }

        .page-heading {
            margin-bottom: 32px;
        }

        .eyebrow {
            color: #92977F;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 3px;
            text-transform: uppercase;
            margin-bottom: 12px;
        }

        h1, h2, h3 {
            color: var(--olive);
        }

        h1 {
            font-family: 'Playfair Display', serif;
            font-size: 38px;
            margin-bottom: 12px;
        }

        .page-heading p {
            color: var(--muted);
            font-size: 14px;
            line-height: 1.8;
        }

        .layout {
            display: grid;
            grid-template-columns: 1.15fr .85fr;
            gap: 25px;
            align-items: start;
        }

        .card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 27px;
            box-shadow: 0 10px 35px rgba(45,55,29,.04);
            margin-bottom: 22px;
        }

        .card-title {
            font-family: 'Playfair Display', serif;
            font-size: 23px;
            margin-bottom: 22px;
        }

        .order-code {
            background: #FAFAF6;
            border: 1px solid var(--border);
            border-radius: 11px;
            padding: 16px;
            margin-bottom: 22px;
        }

        .small-label {
            display: block;
            color: var(--muted);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin-bottom: 7px;
        }

        .code-value {
            color: var(--olive);
            font-size: 17px;
            font-weight: 700;
            word-break: break-word;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 16px;
            font-size: 13px;
        }

        .summary-row span {
            color: var(--muted);
        }

        .summary-row strong {
            color: var(--text);
            text-align: right;
        }

        .divider {
            height: 1px;
            background: var(--border);
            margin: 20px 0;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .total-row span {
            color: var(--olive);
            font-size: 13px;
            font-weight: 700;
        }

        .total-price {
            color: var(--olive);
            font-size: 25px;
            font-weight: 700;
        }

        .bank-box {
            background: var(--soft-green);
            border: 1px solid #DCE4C6;
            border-radius: 14px;
            padding: 23px;
        }

        .bank-name {
            color: var(--olive);
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 22px;
        }

        .account-number {
            color: var(--olive);
            font-size: 27px;
            font-weight: 700;
            letter-spacing: 1px;
            margin: 5px 0 18px;
            word-break: break-word;
        }

        .account-owner {
            color: var(--olive);
            font-size: 17px;
            font-weight: 700;
            margin-top: 5px;
        }

        .copy-btn {
            border: 0;
            background: var(--olive);
            color: white;
            border-radius: 8px;
            padding: 10px 14px;
            font-family: inherit;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            transition: .25s;
        }

        .copy-btn:hover {
            background: var(--olive-light);
        }

        .instructions {
            padding-left: 20px;
            color: #747768;
            font-size: 13px;
            line-height: 2;
        }

        .status-box {
            background: #FAFAF6;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 13px;
        }

        .status-label {
            display: block;
            color: var(--muted);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .status-value {
            display: inline-block;
            color: var(--olive);
            background: #E9EDDC;
            border-radius: 20px;
            padding: 7px 12px;
            font-size: 11px;
            font-weight: 700;
        }

        .status-value.waiting {
            background: #FFF0C9;
            color: #80621C;
        }

        .status-value.rejected {
            background: var(--soft-red);
            color: #A34732;
        }

        .status-value.success {
            background: #E4F2E2;
            color: #32633B;
        }

        .notice {
            padding: 17px;
            border-radius: 12px;
            margin-top: 18px;
            font-size: 12px;
            line-height: 1.8;
        }

        .notice strong {
            display: block;
            margin-bottom: 5px;
            color: var(--olive);
            font-size: 13px;
        }

        .notice p {
            color: #777968;
        }

        .notice.info {
            background: var(--soft-yellow);
            border: 1px solid #F3E8C6;
        }

        .notice.success {
            background: #EFF6EC;
            border: 1px solid #D9E8D3;
        }

        .notice.danger {
            background: var(--soft-red);
            border: 1px solid #F1D5CE;
        }

        .upload-area {
            border: 1.5px dashed #C8CEB4;
            background: #FAFAF6;
            border-radius: 13px;
            padding: 23px;
            text-align: center;
        }

        .upload-icon {
            font-size: 30px;
            margin-bottom: 12px;
        }

        .upload-area p {
            color: var(--muted);
            font-size: 12px;
            line-height: 1.7;
            margin-bottom: 17px;
        }

        .file-input {
            display: block;
            width: 100%;
            padding: 12px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-family: inherit;
            font-size: 12px;
            color: var(--text);
            margin-bottom: 17px;
        }

        .primary-btn {
            display: block;
            width: 100%;
            border: 0;
            padding: 15px;
            border-radius: 9px;
            background: var(--olive);
            color: white;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: .3s;
        }

        .primary-btn:hover {
            background: var(--olive-light);
            transform: translateY(-2px);
        }

        .footer-note {
            text-align: center;
            color: #A0A192;
            font-size: 11px;
            line-height: 1.8;
            margin-top: 25px;
        }

        .hidden {
            display: none;
        }

        @media (max-width: 800px) {
            .layout {
                grid-template-columns: 1fr;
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
                padding: 35px 15px 55px;
            }

            h1 {
                font-size: 30px;
            }

            .card {
                padding: 21px;
            }

            .account-number {
                font-size: 23px;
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

    <div class="page-heading">
        <p class="eyebrow">Secure Payment</p>
        <h1>Pembayaran Pesanan</h1>
        <p>
            Selesaikan pembayaran pesanan lu dengan mengikuti
            instruksi transfer di bawah ini.
        </p>
    </div>

    <nav class="checkout-progress" aria-label="Progress checkout">
        <span class="done">1 Data pelanggan</span>
        <span class="done">2 Konfirmasi</span>
        <span class="current">3 Pembayaran</span>
    </nav>

    <div class="layout">

        <div class="left-column">

            <section class="card">
                <h2 class="card-title">Informasi Pesanan</h2>

                <div class="order-code">
                    <span class="small-label">Kode Pesanan</span>
                    <div class="code-value">
                        <?= e($order['order_code']) ?>
                    </div>
                </div>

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
            </section>

            <?php if ($isPaid): ?>

                <section class="card">
                    <h2 class="card-title">Pembayaran Berhasil</h2>

                    <div class="notice success">
                        <strong>Terima kasih sudah berbelanja di LABITES!</strong>
                        <p>
                            Pembayaran pesanan lu sudah dikonfirmasi
                            oleh Admin LABITES. Pesanan akan diproses
                            sesuai tahapan berikutnya.
                        </p>
                    </div>
                </section>

            <?php elseif ($isCancelled): ?>

                <section class="card">
                    <h2 class="card-title">Pesanan Dibatalkan</h2>

                    <div class="notice danger">
                        <strong>Pesanan ini sudah dibatalkan.</strong>
                        <p>
                            Lu tidak perlu melakukan pembayaran.
                            Silakan hubungi Admin LABITES jika membutuhkan bantuan.
                        </p>
                    </div>
                </section>

            <?php else: ?>

                <section class="card">
                    <h2 class="card-title">Informasi Rekening</h2>

                    <div class="bank-box">
                        <p class="bank-name">SeaBank · Transfer Bank</p>

                        <span class="small-label">Nomor Rekening</span>

                        <div class="account-number" id="accountNumber">
                            901449644088
                        </div>

                        <button
                            type="button"
                            class="copy-btn"
                            id="copyAccount"
                        >
                            Salin Nomor Rekening
                        </button>

                        <div class="divider"></div>

                        <span class="small-label">Atas Nama</span>
                        <p class="account-owner">ZULFA TILAWAH</p>
                    </div>

                    <div class="notice info">
                        <strong>Perhatikan sebelum transfer</strong>
                        <p>
                            Pastikan nomor rekening dan nama penerima
                            sudah sesuai sebelum menyelesaikan transaksi.
                        </p>
                    </div>
                </section>

                <section class="card">
                    <h2 class="card-title">Petunjuk Pembayaran</h2>

                    <ol class="instructions">
                        <li>Buka aplikasi perbankan atau SeaBank.</li>
                        <li>Transfer ke rekening SeaBank yang tertera.</li>
                        <li>Masukkan nominal sesuai total pembayaran.</li>
                        <li>Pastikan nama penerima adalah ZULFA TILAWAH.</li>
                        <li>Simpan bukti transfer setelah transaksi berhasil.</li>
                        <li>Unggah bukti transfer melalui formulir di samping.</li>
                    </ol>
                </section>

            <?php endif; ?>

        </div>

        <div class="right-column">

            <section class="card">
                <h2 class="card-title">Status Pembayaran</h2>

                <div class="status-box">
                    <span class="status-label">Status Pembayaran</span>

                    <span class="status-value <?= $isPaid ? 'success' : ($order['payment_status'] === 'failed' ? 'rejected' : '') ?>">
                        <?= e($statusPembayaran[$order['payment_status']] ?? $order['payment_status']) ?>
                    </span>
                </div>

                <div class="status-box">
                    <span class="status-label">Status Verifikasi</span>

                    <span class="status-value <?= $isRejected ? 'rejected' : (($isWaiting || $isPaid) ? 'waiting' : '') ?>">
                        <?= e($statusVerifikasi[$order['verification_status']] ?? $order['verification_status']) ?>
                    </span>
                </div>

                <?php if ($isRejected): ?>
                    <div class="notice danger">
                        <strong>Bukti Transfer Ditolak</strong>
                        <p><?= nl2br(e($order['rejection_note'])) ?></p>
                    </div>
                <?php endif; ?>

                <?php if ($isWaiting): ?>
                    <div class="notice info">
                        <strong>Bukti transfer sudah diterima</strong>
                        <p>
                            Admin LABITES sedang memeriksa bukti transfer lu.
                            Mohon tunggu sampai proses verifikasi selesai.
                        </p>
                    </div>
                <?php endif; ?>

                <?php if ($isPaid): ?>
                    <div class="notice success">
                        <strong>Pembayaran sudah terverifikasi</strong>
                        <p>
                            Terima kasih. Tidak diperlukan tindakan
                            pembayaran lebih lanjut.
                        </p>
                    </div>
                <?php endif; ?>

            </section>

            <?php if ($canUpload): ?>

                <section class="card">
                    <h2 class="card-title">
                        <?= $isRejected ? 'Unggah Ulang Bukti' : 'Unggah Bukti Transfer' ?>
                    </h2>

                    <div class="upload-area">
                        <div class="upload-icon">📄</div>

                        <p>
                            Pilih foto atau screenshot bukti transfer
                            setelah pembayaran berhasil.
                            <br>
                            Format JPG, JPEG, PNG, atau WEBP.
                        </p>

                        <form
                            action="upload-bukti.php"
                            method="POST"
                            enctype="multipart/form-data"
                        >
                            <input
                                type="hidden"
                                name="token"
                                value="<?= e($token) ?>"
                            >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e($_SESSION['csrf_upload']) ?>"
                            >

                            <input
                                type="file"
                                name="bukti_transfer"
                                id="bukti_transfer"
                                class="file-input"
                                accept=".jpg,.jpeg,.png,.webp"
                                required
                            >

                            <button type="submit" class="primary-btn">
                                <?= $isRejected
                                    ? 'Kirim Ulang Bukti Transfer'
                                    : 'Kirim Bukti Transfer' ?>
                            </button>
                        </form>
                    </div>
                </section>

            <?php elseif ($isWaiting): ?>

                <section class="card">
                    <h2 class="card-title">Bukti Transfer Diterima</h2>
                    <div class="notice info">
                        <strong>Menunggu pemeriksaan admin</strong>
                        <p>
                            Lu sudah mengirimkan bukti transfer.
                            Formulir upload akan tersedia kembali
                            jika bukti transfer ditolak.
                        </p>
                    </div>
                </section>

            <?php endif; ?>

        </div>

    </div>

    <p class="footer-note">
        LABITES · A Little Bite, A Lot of Happiness.
        <br>
        Simpan tautan pembayaran khusus ini untuk melihat status pesanan kembali.
    </p>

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
const copyButton = document.getElementById('copyAccount');

if (copyButton) {
    copyButton.addEventListener('click', async function () {
        const accountNumber = document.getElementById('accountNumber').textContent.trim();

        try {
            await navigator.clipboard.writeText(accountNumber);
            this.textContent = 'Berhasil Disalin ✓';
        } catch (error) {
            this.textContent = 'Gagal Menyalin';
        }

        setTimeout(() => {
            this.textContent = 'Salin Nomor Rekening';
        }, 2000);
    });
}
</script>

</body>
</html>
