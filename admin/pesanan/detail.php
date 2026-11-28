<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdminAccess();
require_once __DIR__ . '/../../config/database.php';

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$orderId) {
    header("Location: index.php");
    exit;
}

// Ambil data pesanan dan pelanggan
$stmt = $pdo->prepare("
    SELECT
        o.*,
        c.name AS customer_name,
        c.email AS customer_email,
        c.phone AS customer_phone,
        sp.period_name,
        sp.year
    FROM orders o
    INNER JOIN customers c ON o.customer_id = c.id
    LEFT JOIN sales_periods sp ON o.sales_period_id = sp.id
    WHERE o.id = ?
    LIMIT 1
");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    exit("Pesanan tidak ditemukan.");
}

// Ambil produk pesanan
$stmtItems = $pdo->prepare("
    SELECT product_name, price, quantity, subtotal
    FROM order_items
    WHERE order_id = ?
");
$stmtItems->execute([$orderId]);
$items = $stmtItems->fetchAll();

// Ambil riwayat pembayaran
$stmtPayments = $pdo->prepare("
    SELECT *
    FROM payments
    WHERE order_id = ?
    ORDER BY created_at DESC, id DESC
");
$stmtPayments->execute([$orderId]);
$payments = $stmtPayments->fetchAll();

function e($value): string
{
    return htmlspecialchars(
        (string)($value ?? '-'),
        ENT_QUOTES,
        'UTF-8'
    );
}

function rupiah($amount): string
{
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

$statusLabels = [
    'new' => 'Pesanan Baru',
    'processing' => 'Sedang Diproses',
    'shipped' => 'Dalam Pengiriman',
    'completed' => 'Selesai',
    'cancelled' => 'Dibatalkan'
];

$paymentLabels = [
    'pending' => 'Menunggu Pembayaran',
    'paid' => 'Sudah Dibayar',
    'failed' => 'Pembayaran Gagal',
    'refunded' => 'Dana Dikembalikan'
];

$verificationLabels = [
    'not_uploaded' => 'Belum Mengunggah Bukti',
    'waiting' => 'Menunggu Verifikasi',
    'rejected' => 'Bukti Ditolak',
    'verified' => 'Terverifikasi'
];

// Token keamanan formulir
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$orderStatusClass = [
    'new' => 'blue',
    'processing' => 'warning',
    'shipped' => 'purple',
    'completed' => 'success',
    'cancelled' => 'danger'
];

$paymentStatusClass = [
    'pending' => 'warning',
    'paid' => 'success',
    'failed' => 'danger',
    'refunded' => 'purple'
];

$verificationStatusClass = [
    'not_uploaded' => 'neutral',
    'waiting' => 'warning',
    'rejected' => 'danger',
    'verified' => 'success'
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail Pesanan - LABITES</title>

    <link rel="stylesheet" href="../../assets/css/dashboard.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            background: #F7F6EE;
            color: #2D371D;
        }

        .main-content {
            margin-left: 0 !important;
            padding: 30px !important;
            width: 100%;
            min-height: 100vh;
        }

        .detail-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .page-header h1 {
            margin: 0 0 7px;
            font-size: 27px;
        }

        .page-header p {
            color: #777;
            margin: 0;
        }

        .back-button {
            display: inline-block;
            padding: 11px 17px;
            background: #2D371D;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: bold;
        }

        .back-button:hover {
            background: #46552e;
        }

        .section-card {
            background: white;
            padding: 24px;
            border-radius: 13px;
            margin-bottom: 22px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.04);
        }

        .section-title {
            font-size: 19px;
            margin: 0 0 20px;
            padding-bottom: 14px;
            border-bottom: 1px solid #eee;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
        }

        .summary-item {
            padding: 17px;
            background: #F7F6EE;
            border-radius: 10px;
            min-width: 0;
        }

        .summary-item small {
            display: block;
            color: #777;
            margin-bottom: 9px;
            font-size: 12px;
        }

        .summary-item strong {
            display: block;
            font-size: 15px;
            overflow-wrap: anywhere;
        }

        .status {
            display: inline-block;
            padding: 7px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .status.blue {
            background: #e5efff;
            color: #2856a5;
        }

        .status.warning {
            background: #fff2d6;
            color: #946200;
        }

        .status.purple {
            background: #eee7ff;
            color: #6743a5;
        }

        .status.success {
            background: #e0f4e6;
            color: #26733d;
        }

        .status.danger {
            background: #fce5e5;
            color: #a52c2c;
        }

        .status.neutral {
            background: #eeeeeb;
            color: #666;
        }

        .status-form {
            display: flex;
            align-items: end;
            gap: 12px;
            margin-top: 22px;
            flex-wrap: wrap;
        }

        .form-group {
            flex: 1;
            min-width: 200px;
        }

        .form-group label,
        .rejection-form label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        select,
        textarea {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-family: Arial, sans-serif;
            font-size: 14px;
            background: white;
            color: #333;
        }

        select:focus,
        textarea:focus {
            outline: none;
            border-color: #87964b;
        }

        .btn {
            display: inline-block;
            padding: 11px 17px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            font-weight: bold;
            text-decoration: none;
            text-align: center;
        }

        .btn-primary {
            background: #2D371D;
            color: white;
        }

        .btn-primary:hover {
            background: #46552e;
        }

        .btn-success {
            background: #2f8547;
            color: white;
        }

        .btn-danger {
            background: #b83b3b;
            color: white;
        }

        .btn-outline {
            border: 1px solid #2D371D;
            color: #2D371D;
            background: white;
        }

        .customer-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .customer-info {
            padding: 14px;
            background: #F7F6EE;
            border-radius: 9px;
        }

        .customer-info small {
            display: block;
            color: #777;
            margin-bottom: 7px;
        }

        .customer-info strong {
            font-size: 14px;
            overflow-wrap: anywhere;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }

        th {
            padding: 14px;
            background: #F7F6EE;
            text-align: left;
            font-size: 13px;
            color: #555;
        }

        td {
            padding: 15px 14px;
            border-bottom: 1px solid #eee;
            font-size: 13px;
        }

        .text-center {
            text-align: center;
        }

        .order-total {
            max-width: 390px;
            margin-left: auto;
            margin-top: 22px;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 10px 0;
            font-size: 14px;
        }

        .grand-total {
            border-top: 1px solid #ddd;
            margin-top: 8px;
            padding-top: 17px;
            font-size: 18px;
            font-weight: bold;
            color: #2D371D;
        }

        .payment-card {
            border: 1px solid #e8e8e2;
            border-radius: 12px;
            padding: 21px;
            margin-bottom: 17px;
        }

        .payment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 18px;
        }

        .payment-header h3 {
            margin: 0;
            font-size: 17px;
        }

        .payment-info {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }

        .payment-info div {
            padding: 13px;
            background: #F7F6EE;
            border-radius: 8px;
        }

        .payment-info small {
            display: block;
            color: #777;
            margin-bottom: 7px;
        }

        .payment-info strong {
            font-size: 14px;
        }

        .proof-box {
            padding: 16px;
            background: #F7F6EE;
            border-radius: 9px;
            margin: 15px 0;
        }

        .proof-link {
            display: inline-block;
            margin-top: 9px;
            color: #465d23;
            font-weight: bold;
            text-decoration: none;
        }

        .proof-link:hover {
            text-decoration: underline;
        }

        .verification-box {
            margin-top: 20px;
            padding: 20px;
            background: #fafaf6;
            border: 1px solid #e8e8e2;
            border-radius: 10px;
        }

        .verification-box h4 {
            margin: 0 0 15px;
            font-size: 16px;
        }

        .verification-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 15px;
        }

        .rejection-form {
            margin-top: 18px;
        }

        .rejection-form textarea {
            min-height: 85px;
            resize: vertical;
        }

        .rejection-note {
            padding: 14px;
            background: #fff1f1;
            border: 1px solid #f2d4d4;
            border-radius: 8px;
            margin-top: 15px;
            line-height: 1.6;
        }

        .empty-message {
            padding: 25px;
            text-align: center;
            background: #F7F6EE;
            border-radius: 9px;
            color: #777;
        }

        @media (max-width: 850px) {
            .summary-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 600px) {
            .main-content {
                padding: 18px 12px !important;
            }

            .section-card {
                padding: 17px;
            }

            .page-header {
                align-items: flex-start;
            }

            .page-header h1 {
                font-size: 22px;
            }

            .summary-grid,
            .customer-grid,
            .payment-info {
                grid-template-columns: 1fr;
            }

            .full-width {
                grid-column: auto;
            }

            .status-form {
                display: block;
            }

            .status-form .btn {
                margin-top: 12px;
                width: 100%;
            }

            .order-total {
                max-width: none;
            }

            .verification-actions .btn {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<div class="main-content">
<div class="detail-container">

    <!-- Header -->
    <div class="page-header">
        <div>
            <h1>Detail Pesanan</h1>
            <p>Informasi lengkap pesanan pelanggan LABITES.</p>
        </div>

        <a href="index.php" class="back-button">
            ← Kembali ke Daftar Pesanan
        </a>
    </div>

    <!-- Informasi Pesanan -->
    <section class="section-card">

        <h2 class="section-title">Informasi Pesanan</h2>

        <div class="summary-grid">

            <div class="summary-item">
                <small>Kode Pesanan</small>
                <strong><?= e($order['order_code']) ?></strong>
            </div>

            <div class="summary-item">
                <small>Tanggal Pesanan</small>
                <strong><?= e($order['order_date']) ?></strong>
            </div>

            <div class="summary-item">
                <small>Periode Penjualan</small>
                <strong>
                    <?= e(
                        $order['period_name']
                            ? $order['period_name'] . ' ' . $order['year']
                            : 'Tidak ditentukan'
                    ) ?>
                </strong>
            </div>

            <div class="summary-item">
                <small>Status Pesanan</small>
                <span class="status <?= e($orderStatusClass[$order['order_status']] ?? 'neutral') ?>">
                    <?= e($statusLabels[$order['order_status']] ?? $order['order_status']) ?>
                </span>
            </div>

            <div class="summary-item">
                <small>Status Pembayaran</small>
                <span class="status <?= e($paymentStatusClass[$order['payment_status']] ?? 'neutral') ?>">
                    <?= e($paymentLabels[$order['payment_status']] ?? $order['payment_status']) ?>
                </span>
            </div>

        </div>

        <form action="update-status.php" method="POST" class="status-form">

            <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['csrf_token']) ?>"
            >

            <div class="form-group">
                <label for="order_status">Ubah Status Pesanan</label>

               <select
    name="order_status"
    id="order_status"
    required
    <?= $order['order_status'] === 'cancelled' ? 'disabled' : '' ?>
>
    <?php if ($order['order_status'] === 'cancelled'): ?>

        <option value="cancelled" selected>
            Dibatalkan
        </option>

    <?php else: ?>

        <option value="new" <?= $order['order_status'] === 'new' ? 'selected' : '' ?>>
            Pesanan Baru
        </option>

        <option value="processing" <?= $order['order_status'] === 'processing' ? 'selected' : '' ?>>
            Sedang Diproses
        </option>

        <option value="shipped" <?= $order['order_status'] === 'shipped' ? 'selected' : '' ?>>
            Dalam Pengiriman
        </option>

        <option value="completed" <?= $order['order_status'] === 'completed' ? 'selected' : '' ?>>
            Selesai
        </option>

        <option value="cancelled">
            Dibatalkan
        </option>

    <?php endif; ?>
</select>
            </div>

            <?php if ($order['order_status'] !== 'cancelled'): ?>
                <button type="submit" class="btn btn-primary">
                Simpan Status
                </button>
            <?php endif; ?>

        </form>

    </section>

    <!-- Informasi Pelanggan -->
    <section class="section-card">

        <h2 class="section-title">Informasi Pelanggan</h2>

        <div class="customer-grid">

            <div class="customer-info">
                <small>Nama Pelanggan</small>
                <strong><?= e($order['customer_name']) ?></strong>
            </div>

            <div class="customer-info">
                <small>Email</small>
                <strong><?= e($order['customer_email']) ?></strong>
            </div>

            <div class="customer-info">
                <small>Nomor WhatsApp</small>
                <strong><?= e($order['customer_phone']) ?></strong>
            </div>

            <div class="customer-info">
                <small>Catatan Pesanan</small>
                <strong><?= e($order['notes'] ?: 'Tidak ada catatan') ?></strong>
            </div>

            <div class="customer-info full-width">
                <small>Alamat Pengiriman</small>
                <strong><?= nl2br(e($order['shipping_address'])) ?></strong>
            </div>

        </div>

    </section>

    <!-- Produk -->
    <section class="section-card">

        <h2 class="section-title">Produk yang Dipesan</h2>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th width="55">No.</th>
                        <th>Nama Produk</th>
                        <th>Harga</th>
                        <th>Jumlah</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($items)): ?>

                        <tr>
                            <td colspan="5" class="text-center">
                                Belum ada rincian produk.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($items as $index => $item): ?>

                            <tr>
                                <td><?= $index + 1 ?></td>

                                <td>
                                    <strong><?= e($item['product_name']) ?></strong>
                                </td>

                                <td><?= rupiah($item['price']) ?></td>

                                <td><?= (int)$item['quantity'] ?></td>

                                <td>
                                    <strong><?= rupiah($item['subtotal']) ?></strong>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>

        <div class="order-total">

            <div class="total-row">
                <span>Total Produk</span>
                <strong><?= rupiah($order['total_amount']) ?></strong>
            </div>

            <div class="total-row">
                <span>Ongkos Kirim</span>
                <strong><?= rupiah($order['shipping_cost']) ?></strong>
            </div>

            <div class="total-row grand-total">
                <span>Total Pembayaran</span>
                <strong><?= rupiah($order['grand_total']) ?></strong>
            </div>

        </div>

    </section>

    <!-- Riwayat Pembayaran -->
    <section class="section-card">

        <h2 class="section-title">Riwayat Pembayaran</h2>

        <?php if (empty($payments)): ?>

            <div class="empty-message">
                Belum ada catatan pembayaran untuk pesanan ini.
            </div>

        <?php else: ?>

            <?php foreach ($payments as $payment): ?>

                <div class="payment-card">

                    <div class="payment-header">

                        <h3>Pembayaran #<?= (int)$payment['id'] ?></h3>

                        <span class="status <?= e($verificationStatusClass[$payment['verification_status']] ?? 'neutral') ?>">
                            <?= e(
                                $verificationLabels[$payment['verification_status']]
                                ?? $payment['verification_status']
                            ) ?>
                        </span>

                    </div>

                    <div class="payment-info">

                        <div>
                            <small>Metode Pembayaran</small>
                            <strong><?= e($payment['payment_method']) ?></strong>
                        </div>

                        <div>
                            <small>Jumlah Pembayaran</small>
                            <strong><?= rupiah($payment['amount']) ?></strong>
                        </div>

                        <div>
                            <small>Status Pembayaran</small>
                            <strong>
                                <?= e(
                                    $paymentLabels[$payment['payment_status']]
                                    ?? $payment['payment_status']
                                ) ?>
                            </strong>
                        </div>

                        <div>
                            <small>Status Verifikasi</small>
                            <strong>
                                <?= e(
                                    $verificationLabels[$payment['verification_status']]
                                    ?? $payment['verification_status']
                                ) ?>
                            </strong>
                        </div>

                    </div>

                    <!-- Bukti Transfer -->
                    <div class="proof-box">

                        <strong>Bukti Transfer</strong>

                        <?php if (!empty($payment['proof_file'])): ?>

                            <br>

                            <a
                                href="lihat-bukti.php?payment_id=<?= (int)$payment['id'] ?>&order_id=<?= (int)$order['id'] ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="proof-link"
                            >
                                <span>↗</span> Lihat Bukti Transfer
                            </a>

                        <?php else: ?>

                            <p>Belum ada bukti transfer yang diunggah pelanggan.</p>

                        <?php endif; ?>

                    </div>

                    <!-- Form Verifikasi -->
                    <?php if (
                        $payment['verification_status'] === 'waiting' &&
                        $order['order_status'] !== 'cancelled' &&
                        $order['payment_status'] !== 'paid'
                    ): ?>
                        <div class="verification-box">

                            <h4>Verifikasi Pembayaran</h4>

                            <p>
                                Periksa bukti transfer dan pastikan transaksi
                                benar-benar masuk ke rekening LABITES sebelum
                                melakukan verifikasi.
                            </p>

                            <form action="update-pembayaran.php" method="POST">

                                <input
                                    type="hidden"
                                    name="order_id"
                                    value="<?= (int)$order['id'] ?>"
                                >

                                <input
                                    type="hidden"
                                    name="payment_id"
                                    value="<?= (int)$payment['id'] ?>"
                                >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= e($_SESSION['csrf_token']) ?>"
                                >

                                <div class="verification-actions">

                                    <button
                                        type="submit"
                                        name="action"
                                        value="verify"
                                        class="btn btn-success"
                                        onclick="return confirm('Pastikan uang benar-benar sudah masuk ke rekening SeaBank. Lanjutkan verifikasi pembayaran?')"
                                    >
                                        ✓ Verifikasi Pembayaran
                                    </button>

                                </div>

                                <div class="rejection-form">

                                    <label for="rejection_note_<?= (int)$payment['id'] ?>">
                                        Alasan Penolakan
                                    </label>

                                    <textarea
                                        name="rejection_note"
                                        id="rejection_note_<?= (int)$payment['id'] ?>"
                                        rows="3"
                                        placeholder="Contoh: Nominal transfer tidak sesuai."
                                    ></textarea>

                                    <div class="verification-actions">

                                        <button
                                            type="submit"
                                            name="action"
                                            value="reject"
                                            class="btn btn-danger"
                                            onclick="
                                                if (!this.form.rejection_note.value.trim()) {
                                                    alert('Alasan penolakan wajib diisi.');
                                                    return false;
                                                }
                                                return confirm('Yakin ingin menolak bukti transfer ini?');
                                            "
                                        >
                                            ✕ Tolak Bukti Transfer
                                        </button>

                                    </div>

                                </div>

                            </form>

                        </div>

                    <?php elseif (
                        $payment['verification_status'] === 'waiting' &&
                        (
                            $order['order_status'] === 'cancelled' ||
                            $order['payment_status'] === 'paid'
                        )

                    ): ?>
                        <div class="alert alert-warning">
                           Pembayaran tidak dapat diproses karena pesanan sudah dibatalkan atau berstatus lunas.
                        </div>

                        <div class="rejection-note">

                            <strong>Alasan Penolakan:</strong>

                            <p>
                                <?= nl2br(e($payment['rejection_note'])) ?>
                            </p>

                            <small>
                                Pelanggan perlu mengunggah ulang bukti transfer.
                            </small>

                        </div>

                    <?php elseif ($payment['verification_status'] === 'verified'): ?>

                        <div class="proof-box">
                            <strong>✓ Pembayaran sudah diverifikasi oleh Admin.</strong>

                            <?php if (!empty($payment['verified_at'])): ?>
                                <p>
                                    Waktu verifikasi:
                                    <?= e($payment['verified_at']) ?>
                                </p>
                            <?php endif; ?>
                        </div>

                    <?php else: ?>

                        <div class="proof-box">
                            Pembayaran belum memiliki bukti transfer yang dapat diverifikasi.
                        </div>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

</div>
</div>

</body>
</html>
