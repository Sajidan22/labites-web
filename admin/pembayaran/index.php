<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdminAccess();
require_once __DIR__ . '/../../config/database.php';

// ==========================================
// PENCARIAN DAN FILTER
// ==========================================

$keyword = trim($_GET['keyword'] ?? '');
$paymentFilter = $_GET['payment_status'] ?? '';
$verificationFilter = $_GET['verification_status'] ?? '';
$dateStart = $_GET['date_start'] ?? '';
$dateEnd = $_GET['date_end'] ?? '';

$allowedPayment = ['pending', 'paid', 'failed', 'refunded'];
$allowedVerification = ['not_uploaded', 'waiting', 'rejected', 'verified'];

if (!in_array($paymentFilter, $allowedPayment, true)) {
    $paymentFilter = '';
}

if (!in_array($verificationFilter, $allowedVerification, true)) {
    $verificationFilter = '';
}

// Validasi tanggal
function validPaymentDate(string $date): bool
{
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);
    return $parsed && $parsed->format('Y-m-d') === $date;
}

if ($dateStart !== '' && !validPaymentDate($dateStart)) {
    $dateStart = '';
}

if ($dateEnd !== '' && !validPaymentDate($dateEnd)) {
    $dateEnd = '';
}

if ($dateStart !== '' && $dateEnd !== '' && $dateStart > $dateEnd) {
    $dateStart = '';
    $dateEnd = '';
}

// Menyusun kondisi pencarian
$where = [];
$params = [];

if ($keyword !== '') {
    $where[] = "(o.order_code LIKE ? OR c.name LIKE ?)";
    $params[] = "%{$keyword}%";
    $params[] = "%{$keyword}%";
}

if ($paymentFilter !== '') {
    $where[] = "p.payment_status = ?";
    $params[] = $paymentFilter;
}

if ($verificationFilter !== '') {
    $where[] = "p.verification_status = ?";
    $params[] = $verificationFilter;
}

if ($dateStart !== '') {
    $where[] = "p.created_at >= ?";
    $params[] = $dateStart . ' 00:00:00';
}

if ($dateEnd !== '') {
    $where[] = "p.created_at <= ?";
    $params[] = $dateEnd . ' 23:59:59';
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// ==========================================
// MENGHITUNG TOTAL PEMBAYARAN
// ==========================================

$countSql = "
    SELECT COUNT(*)
    FROM payments p
    INNER JOIN orders o ON p.order_id = o.id
    INNER JOIN customers c ON o.customer_id = c.id
    $whereSql
";

$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalPayments = (int) $countStmt->fetchColumn();

// ==========================================
// PAGINATION
// ==========================================

$perPage = 10;
$totalPages = max(1, (int) ceil($totalPayments / $perPage));

$currentPage = filter_var(
    $_GET['page'] ?? 1,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$currentPage = $currentPage ?: 1;
$currentPage = min($currentPage, $totalPages);

$offset = ($currentPage - 1) * $perPage;

// ==========================================
// MENGAMBIL DATA PEMBAYARAN
// ==========================================

$sql = "
    SELECT
        p.id AS payment_id,
        p.order_id,
        p.payment_method,
        p.amount,
        p.payment_status,
        p.verification_status,
        p.proof_file,
        p.created_at,
        o.order_code,
        o.order_status,
        c.name AS customer_name,
        c.phone AS customer_phone
    FROM payments p
    INNER JOIN orders o ON p.order_id = o.id
    INNER JOIN customers c ON o.customer_id = c.id
    $whereSql
    ORDER BY p.created_at DESC, p.id DESC
    LIMIT $perPage OFFSET $offset
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

// Parameter untuk pagination
$filterParams = [
    'keyword' => $keyword,
    'payment_status' => $paymentFilter,
    'verification_status' => $verificationFilter,
    'date_start' => $dateStart,
    'date_end' => $dateEnd
];

$filterParams = array_filter(
    $filterParams,
    fn($value) => $value !== ''
);

// ==========================================
// FUNGSI BANTUAN
// ==========================================

function e($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function rupiah($amount): string
{
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

function verificationLabel(string $status): string
{
    $labels = [
        'not_uploaded' => 'Belum Upload Bukti',
        'waiting' => 'Menunggu Verifikasi',
        'rejected' => 'Ditolak',
        'verified' => 'Terverifikasi'
    ];

    return $labels[$status] ?? ucfirst($status);
}

function verificationClass(string $status): string
{
    $classes = [
        'not_uploaded' => 'neutral',
        'waiting' => 'waiting',
        'rejected' => 'danger',
        'verified' => 'success'
    ];

    return $classes[$status] ?? 'neutral';
}

function paymentStatusLabel(string $status): string
{
    $labels = [
        'pending' => 'Menunggu Pembayaran',
        'paid' => 'Sudah Dibayar',
        'failed' => 'Pembayaran Gagal',
        'refunded' => 'Dana Dikembalikan'
    ];

    return $labels[$status] ?? ucfirst($status);
}

function paymentStatusClass(string $status): string
{
    $classes = [
        'pending' => 'waiting',
        'paid' => 'success',
        'failed' => 'danger',
        'refunded' => 'refunded'
    ];

    return $classes[$status] ?? 'neutral';
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manajemen Pembayaran - LABITES</title>

    <link rel="stylesheet" href="../../assets/css/dashboard.css">

    <style>
        :root {
            --olive: #2D371D;
            --ivory: #F7F6EE;
            --border: #EAECE3;
            --muted: #858879;
            --text: #34382C;
        }

        /* HALAMAN */

        .content {
            padding: 24px;
        }

        .page-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 22px;
        }

        .page-heading h2 {
            color: var(--olive);
            font-size: 25px;
            margin: 0 0 7px;
        }

        .page-heading p {
            color: var(--muted);
            font-size: 14px;
            margin: 0;
        }

        .payment-count {
            background: var(--ivory);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 13px 20px;
            text-align: center;
            min-width: 120px;
        }

        .payment-count strong {
            display: block;
            color: var(--olive);
            font-size: 25px;
        }

        .payment-count span {
            color: var(--muted);
            font-size: 12px;
        }

        /* KARTU */

        .payment-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 22px;
            box-shadow: 0 4px 15px rgba(45,55,29,.04);
            min-width: 0;
        }

        .table-heading {
            margin-bottom: 18px;
        }

        .table-heading h3 {
            color: var(--olive);
            margin: 0 0 5px;
            font-size: 17px;
        }

        .table-heading p {
            color: var(--muted);
            margin: 0;
            font-size: 13px;
        }

        /* FILTER */

        .filter-form {
            margin-bottom: 20px;
            padding: 18px;
            background: #FCFCF8;
            border: 1px solid var(--border);
            border-radius: 12px;
        }

        .filter-search {
            margin-bottom: 15px;
        }

        .filter-search input,
        .filter-group input,
        .filter-group select {
            display: block;
            width: 100%;
            height: 43px;
            padding: 0 12px;
            border: 1px solid #E0E3D7;
            border-radius: 8px;
            background: #fff;
            color: var(--text);
            font-family: inherit;
            font-size: 13px;
            outline: none;
            box-sizing: border-box;
        }

        .filter-search input:focus,
        .filter-group input:focus,
        .filter-group select:focus {
            border-color: var(--olive);
            box-shadow: 0 0 0 3px rgba(45,55,29,.08);
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 13px;
        }

        .filter-group {
            min-width: 0;
        }

        .filter-group label {
            display: block;
            margin-bottom: 7px;
            color: var(--text);
            font-size: 12px;
            font-weight: 600;
        }

        .filter-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 16px;
        }

        .filter-button,
        .reset-button {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            min-height: 40px;
            padding: 0 17px;
            border: none;
            border-radius: 8px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: .2s;
        }

        .filter-button {
            background: var(--olive);
            color: white;
        }

        .filter-button:hover {
            background: #46552D;
        }

        .reset-button {
            background: #EAECE3;
            color: var(--olive);
        }

        .reset-button:hover {
            background: #DDE1D1;
        }

        .result-info {
            margin: 18px 0;
            color: var(--muted);
            font-size: 13px;
        }

        .result-info strong {
            color: var(--olive);
        }

        /* TABEL */

        .table-wrapper {
            overflow-x: auto;
            width: 100%;
            -webkit-overflow-scrolling: touch;
        }

        .payment-table {
            width: 100%;
            min-width: 1050px;
            border-collapse: collapse;
        }

        .payment-table th {
            background: var(--ivory);
            color: var(--olive);
            padding: 15px 13px;
            text-align: left;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .3px;
            white-space: nowrap;
        }

        .payment-table th:first-child {
            border-radius: 9px 0 0 9px;
        }

        .payment-table th:last-child {
            border-radius: 0 9px 9px 0;
        }

        .payment-table td {
            padding: 15px 13px;
            border-bottom: 1px solid var(--border);
            font-size: 13px;
            vertical-align: middle;
            color: var(--text);
        }

        .payment-table tbody tr:hover {
            background: #FCFCF8;
        }

        .payment-table tbody tr:last-child td {
            border-bottom: none;
        }

        .number-cell {
            color: var(--muted) !important;
        }

        .order-code {
            font-weight: 700;
            color: var(--olive);
            white-space: nowrap;
        }

        .customer-name {
            display: block;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .customer-phone {
            color: var(--muted);
            font-size: 12px;
        }

        .amount {
            color: var(--olive);
            font-weight: 700;
            white-space: nowrap;
        }

        /* STATUS */

        .status-label {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .waiting {
            background: #FFF3D9;
            color: #946512;
        }

        .success {
            background: #E6F4E8;
            color: #28743A;
        }

        .danger {
            background: #FCE8E6;
            color: #B33D35;
        }

        .neutral {
            background: #F0F0E9;
            color: var(--olive);
        }

        .refunded {
            background: #EDE8FA;
            color: #654BA0;
        }

        /* TOMBOL DETAIL */

        .detail-link {
            display: inline-block;
            background: var(--olive);
            color: white;
            padding: 9px 14px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
            transition: .2s;
        }

        .detail-link:hover {
            background: #46552D;
            transform: translateY(-1px);
        }

        /* DATA KOSONG */

        .empty-state {
            text-align: center;
            padding: 55px 20px;
            color: var(--muted);
        }

        .empty-icon {
            font-size: 38px;
            margin-bottom: 12px;
        }

        .empty-state h3 {
            color: var(--olive);
            margin: 0 0 8px;
        }

        .empty-state p {
            max-width: 440px;
            margin: auto;
            line-height: 1.7;
            font-size: 13px;
        }

        /* PAGINATION */

        .pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-top: 22px;
            padding-top: 18px;
            border-top: 1px solid var(--border);
        }

        .pagination-info {
            color: var(--muted);
            font-size: 12px;
        }

        .pagination-links {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
        }

        .pagination-links a {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            min-width: 34px;
            height: 34px;
            padding: 0 10px;
            border: 1px solid var(--border);
            border-radius: 7px;
            color: var(--olive);
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
        }

        .pagination-links a:hover,
        .pagination-links a.active {
            background: var(--olive);
            border-color: var(--olive);
            color: white;
        }

        /* RESPONSIVE */

        @media (max-width: 1100px) {
            .filter-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 768px) {
            .content {
                padding: 15px;
            }

            .page-heading {
                align-items: flex-start;
            }

            .payment-card {
                padding: 15px;
            }

            .pagination {
                align-items: flex-start;
                flex-direction: column;
            }
        }

        @media (max-width: 480px) {
            .page-heading {
                flex-direction: column;
            }

            .payment-count {
                display: flex;
                align-items: center;
                gap: 10px;
                text-align: left;
            }

            .filter-grid {
                grid-template-columns: 1fr;
            }

            .filter-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .filter-button,
            .reset-button {
                width: 100%;
                box-sizing: border-box;
            }
        }
    </style>
</head>

<body>

<div class="dashboard-container">

    <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <main class="main-content">

        <header class="topbar">
            <button type="button" id="menuToggle" class="menu-toggle">☰</button>
            <h2>Manajemen Pembayaran</h2>
        </header>

        <section class="content">

            <!-- HEADER HALAMAN -->

            <div class="page-heading">

                <div>
                    <h2>Daftar Pembayaran</h2>
                    <p>Kelola dan pantau transaksi pembayaran pelanggan LABITES.</p>
                </div>

                <div class="payment-count">
                    <strong><?= $totalPayments ?></strong>
                    <span>Total Pembayaran</span>
                </div>

            </div>

            <!-- KARTU PEMBAYARAN -->

            <div class="payment-card">

                <div class="table-heading">
                    <h3>Data Transaksi Pembayaran</h3>
                    <p>Daftar pembayaran dari seluruh pesanan pelanggan.</p>
                </div>

                <!-- FORM FILTER -->

                <form method="GET" class="filter-form">

                    <div class="filter-search">
                        <input
                            type="text"
                            name="keyword"
                            placeholder="Cari kode pesanan atau nama pelanggan..."
                            value="<?= e($keyword) ?>"
                        >
                    </div>

                    <div class="filter-grid">

                        <div class="filter-group">
                            <label>Status Pembayaran</label>

                            <select name="payment_status">
                                <option value="">Semua Pembayaran</option>

                                <option value="pending" <?= $paymentFilter === 'pending' ? 'selected' : '' ?>>
                                    Menunggu Pembayaran
                                </option>

                                <option value="paid" <?= $paymentFilter === 'paid' ? 'selected' : '' ?>>
                                    Sudah Dibayar
                                </option>

                                <option value="failed" <?= $paymentFilter === 'failed' ? 'selected' : '' ?>>
                                    Pembayaran Gagal
                                </option>

                                <option value="refunded" <?= $paymentFilter === 'refunded' ? 'selected' : '' ?>>
                                    Dana Dikembalikan
                                </option>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label>Status Verifikasi</label>

                            <select name="verification_status">
                                <option value="">Semua Verifikasi</option>

                                <option value="not_uploaded" <?= $verificationFilter === 'not_uploaded' ? 'selected' : '' ?>>
                                    Belum Upload Bukti
                                </option>

                                <option value="waiting" <?= $verificationFilter === 'waiting' ? 'selected' : '' ?>>
                                    Menunggu Verifikasi
                                </option>

                                <option value="rejected" <?= $verificationFilter === 'rejected' ? 'selected' : '' ?>>
                                    Ditolak
                                </option>

                                <option value="verified" <?= $verificationFilter === 'verified' ? 'selected' : '' ?>>
                                    Terverifikasi
                                </option>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label>Tanggal Awal</label>

                            <input
                                type="date"
                                name="date_start"
                                value="<?= e($dateStart) ?>"
                            >
                        </div>

                        <div class="filter-group">
                            <label>Tanggal Akhir</label>

                            <input
                                type="date"
                                name="date_end"
                                value="<?= e($dateEnd) ?>"
                            >
                        </div>

                    </div>

                    <div class="filter-actions">

                        <button type="submit" class="filter-button">
                            Terapkan Filter
                        </button>

                        <a href="index.php" class="reset-button">
                            Reset
                        </a>

                    </div>

                </form>

                <!-- INFORMASI HASIL -->

                <div class="result-info">
                    Menampilkan <strong><?= count($payments) ?></strong>
                    dari <strong><?= $totalPayments ?></strong> pembayaran.
                </div>

                <!-- TABEL PEMBAYARAN -->

                <?php if (count($payments) > 0): ?>

                    <div class="table-wrapper">

                        <table class="payment-table">

                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Kode Pesanan</th>
                                    <th>Pelanggan</th>
                                    <th>Metode</th>
                                    <th>Jumlah</th>
                                    <th>Status Pembayaran</th>
                                    <th>Status Verifikasi</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($payments as $index => $payment): ?>

                                    <tr>

                                        <td class="number-cell">
                                            <?= $offset + $index + 1 ?>
                                        </td>

                                        <td>
                                            <span class="order-code">
                                                <?= e($payment['order_code']) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <span class="customer-name">
                                                <?= e($payment['customer_name']) ?>
                                            </span>

                                            <span class="customer-phone">
                                                <?= e($payment['customer_phone']) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?= e($payment['payment_method'] ?? '-') ?>
                                        </td>

                                        <td class="amount">
                                            <?= rupiah($payment['amount']) ?>
                                        </td>

                                        <td>
                                            <span class="status-label <?= e(paymentStatusClass($payment['payment_status'])) ?>">
                                                <?= e(paymentStatusLabel($payment['payment_status'])) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <span class="status-label <?= e(verificationClass($payment['verification_status'])) ?>">
                                                <?= e(verificationLabel($payment['verification_status'])) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <a
                                                class="detail-link"
                                                href="../pesanan/detail.php?id=<?= (int)$payment['order_id'] ?>"
                                            >
                                                Lihat Detail
                                            </a>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                    <!-- PAGINATION -->

                    <?php if ($totalPages > 1): ?>

                        <div class="pagination">

                            <div class="pagination-info">
                                Halaman <?= $currentPage ?> dari <?= $totalPages ?>
                            </div>

                            <div class="pagination-links">

                                <?php if ($currentPage > 1): ?>

                                    <a href="?<?= e(http_build_query(array_merge($filterParams, ['page' => $currentPage - 1]))) ?>">
                                        &laquo; Sebelumnya
                                    </a>

                                <?php endif; ?>

                                <?php
                                $startPage = max(1, $currentPage - 2);
                                $endPage = min($totalPages, $currentPage + 2);
                                ?>

                                <?php for ($i = $startPage; $i <= $endPage; $i++): ?>

                                    <a
                                        href="?<?= e(http_build_query(array_merge($filterParams, ['page' => $i]))) ?>"
                                        class="<?= $i === $currentPage ? 'active' : '' ?>"
                                    >
                                        <?= $i ?>
                                    </a>

                                <?php endfor; ?>

                                <?php if ($currentPage < $totalPages): ?>

                                    <a href="?<?= e(http_build_query(array_merge($filterParams, ['page' => $currentPage + 1]))) ?>">
                                        Berikutnya &raquo;
                                    </a>

                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endif; ?>

                <?php else: ?>

                    <!-- DATA KOSONG -->

                    <div class="empty-state">

                        <div class="empty-icon">💳</div>

                        <h3>Pembayaran Tidak Ditemukan</h3>

                        <p>
                            Tidak ada transaksi pembayaran yang sesuai dengan
                            pencarian atau filter yang lu pilih. Coba ubah
                            kata kunci atau gunakan filter yang berbeda.
                        </p>

                    </div>

                <?php endif; ?>

            </div>

        </section>

    </main>

</div>

<script src="../../assets/js/dashboard.js"></script>

</body>
</html>
