
<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdminAccess();
require_once __DIR__ . '/../../config/database.php';

// ==========================================
// PENCARIAN DAN FILTER
// ==========================================

$keyword = trim($_GET['keyword'] ?? '');
$paymentFilter = $_GET['payment_status'] ?? '';
$orderFilter = $_GET['order_status'] ?? '';
$dateStart = $_GET['date_start'] ?? '';
$dateEnd = $_GET['date_end'] ?? '';

// Validasi status pembayaran dan pesanan
$allowedPayment = ['pending', 'paid', 'failed', 'refunded'];
$allowedOrder = ['new', 'processing', 'shipped', 'completed', 'cancelled'];

if (!in_array($paymentFilter, $allowedPayment, true)) {
    $paymentFilter = '';
}

if (!in_array($orderFilter, $allowedOrder, true)) {
    $orderFilter = '';
}

// Validasi format tanggal secara ketat
function validDate(string $date): bool
{
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);

    return $parsed && $parsed->format('Y-m-d') === $date;
}

if ($dateStart !== '' && !validDate($dateStart)) {
    $dateStart = '';
}

if ($dateEnd !== '' && !validDate($dateEnd)) {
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
    $where[] = "o.payment_status = ?";
    $params[] = $paymentFilter;
}

if ($orderFilter !== '') {
    $where[] = "o.order_status = ?";
    $params[] = $orderFilter;
}

if ($dateStart !== '') {
    $where[] = "o.order_date >= ?";
    $params[] = $dateStart . ' 00:00:00';
}

if ($dateEnd !== '') {
    $where[] = "o.order_date <= ?";
    $params[] = $dateEnd . ' 23:59:59';
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// ==========================================
// MENGHITUNG JUMLAH PESANAN
// ==========================================

$countSql = "
    SELECT COUNT(*)
    FROM orders o
    INNER JOIN customers c ON o.customer_id = c.id
    $whereSql
";

$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalOrders = (int) $countStmt->fetchColumn();

// ==========================================
// PAGINATION
// ==========================================

$perPage = 10;
$totalPages = max(1, (int) ceil($totalOrders / $perPage));

$currentPage = filter_var(
    $_GET['page'] ?? 1,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$currentPage = $currentPage ?: 1;
$currentPage = min($currentPage, $totalPages);

$offset = ($currentPage - 1) * $perPage;

// ==========================================
// MENGAMBIL DATA PESANAN
// ==========================================

$sql = "
    SELECT
        o.id,
        o.order_code,
        o.order_date,
        o.grand_total,
        o.payment_status,
        o.order_status,
        c.name AS customer_name,
        c.phone AS customer_phone,
        sp.period_name,
        sp.year
    FROM orders o
    INNER JOIN customers c ON o.customer_id = c.id
    LEFT JOIN sales_periods sp ON o.sales_period_id = sp.id
    $whereSql
    ORDER BY o.order_date DESC, o.id DESC
    LIMIT $perPage OFFSET $offset
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Parameter untuk pagination
$filterParams = [
    'keyword' => $keyword,
    'payment_status' => $paymentFilter,
    'order_status' => $orderFilter,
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
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function rupiah($amount): string
{
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

function statusLabel(string $status): string
{
    $labels = [
        'pending' => 'Menunggu Pembayaran',
        'paid' => 'Sudah Dibayar',
        'failed' => 'Pembayaran Gagal',
        'refunded' => 'Dana Dikembalikan',
        'new' => 'Pesanan Baru',
        'processing' => 'Sedang Diproses',
        'shipped' => 'Dalam Pengiriman',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan'
    ];

    return $labels[$status] ?? ucfirst($status);
}

function paymentClass(string $status): string
{
    $classes = [
        'pending' => 'waiting',
        'paid' => 'success',
        'failed' => 'danger',
        'refunded' => 'refunded'
    ];

    return $classes[$status] ?? 'neutral';
}

function orderClass(string $status): string
{
    $classes = [
        'new' => 'new',
        'processing' => 'processing',
        'shipped' => 'shipped',
        'completed' => 'success',
        'cancelled' => 'danger'
    ];

    return $classes[$status] ?? 'neutral';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manajemen Pesanan - LABITES</title>

    <link rel="stylesheet" href="../../assets/css/dashboard.css">

    <style>
        :root {
            --olive: #2D371D;
            --lime: #D2DB76;
            --ivory: #F7F6EE;
            --text: #34382C;
            --muted: #858879;
            --border: #EAECE3;
        }

        /* HALAMAN */

        .content {
            padding: 24px;
        }

        .page-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 22px;
        }

        .page-heading h2 {
            color: var(--olive);
            font-size: 25px;
            margin: 0 0 7px;
        }

        .page-heading p {
            color: var(--muted);
            margin: 0;
            font-size: 14px;
        }

        .order-count {
            background: var(--ivory);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 14px 20px;
            min-width: 120px;
            text-align: center;
        }

        .order-count strong {
            display: block;
            color: var(--olive);
            font-size: 25px;
        }

        .order-count span {
            font-size: 12px;
            color: var(--muted);
        }

        /* KARTU PESANAN */

        .order-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 22px;
            box-shadow: 0 4px 15px rgba(45, 55, 29, 0.04);
            min-width: 0;
        }

        .table-heading {
            margin-bottom: 18px;
        }

        .table-heading h3 {
            color: var(--olive);
            font-size: 17px;
            margin: 0 0 5px;
        }

        .table-heading p {
            color: var(--muted);
            font-size: 13px;
            margin: 0;
        }

        /* FORM FILTER */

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
            box-shadow: 0 0 0 3px rgba(45, 55, 29, 0.08);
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
            color: #fff;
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

        /* TABEL PESANAN */

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .order-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1050px;
        }

        .order-table th {
            background: var(--ivory);
            color: var(--olive);
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .3px;
            padding: 15px 13px;
            text-align: left;
            white-space: nowrap;
        }

        .order-table th:first-child {
            border-radius: 9px 0 0 9px;
        }

        .order-table th:last-child {
            border-radius: 0 9px 9px 0;
        }

        .order-table td {
            padding: 16px 13px;
            border-bottom: 1px solid var(--border);
            color: var(--text);
            font-size: 13px;
            vertical-align: middle;
        }

        .order-table tbody tr:hover {
            background: #FCFCF8;
        }

        .order-table tbody tr:last-child td {
            border-bottom: none;
        }

        .number-cell {
            color: var(--muted) !important;
            width: 40px;
        }

        .order-code {
            color: var(--olive);
            font-weight: 700;
            white-space: nowrap;
        }

        .customer-name {
            font-weight: 600;
            color: var(--text);
            display: block;
            margin-bottom: 5px;
        }

        .customer-phone {
            color: var(--muted);
            font-size: 12px;
        }

        .period-text,
        .date-text {
            color: #666B5D;
            white-space: nowrap;
        }

        .total-text {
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

        .refunded {
            background: #EDE8FA;
            color: #654BA0;
        }

        .new {
            background: #E8EEF9;
            color: #42649B;
        }

        .processing {
            background: #FFF0DF;
            color: #A66320;
        }

        .shipped {
            background: #E3F3F3;
            color: #267477;
        }

        .neutral {
            background: #F0F0E9;
            color: var(--olive);
        }

        /* TOMBOL DETAIL */

        .detail-link {
            display: inline-block;
            background: var(--olive);
            color: white;
            padding: 9px 15px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            transition: .2s;
            white-space: nowrap;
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
            color: #fff;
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

            .page-heading h2 {
                font-size: 21px;
            }

            .order-count {
                min-width: 85px;
                padding: 10px;
            }

            .order-count strong {
                font-size: 21px;
            }

            .order-card {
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

            .order-count {
                display: flex;
                align-items: center;
                gap: 10px;
                text-align: left;
                width: auto;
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
            <h2>Manajemen Pesanan</h2>
        </header>

        <section class="content">

            <!-- HEADER HALAMAN -->

            <div class="page-heading">
                <div>
                    <h2>Daftar Pesanan LABITES</h2>
                    <p>Kelola dan pantau seluruh pesanan pelanggan.</p>
                </div>

                <div class="order-count">
                    <strong><?= $totalOrders ?></strong>
                    <span>Total Pesanan</span>
                </div>
            </div>

            <!-- KARTU PESANAN -->

            <div class="order-card">

                <div class="table-heading">
                    <h3>Data Pesanan Pelanggan</h3>
                    <p>Informasi pesanan yang masuk melalui website LABITES.</p>
                </div>

                <!-- FORM PENCARIAN DAN FILTER -->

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
                            <label>Status Pesanan</label>

                            <select name="order_status">
                                <option value="">Semua Pesanan</option>

                                <option value="new" <?= $orderFilter === 'new' ? 'selected' : '' ?>>
                                    Pesanan Baru
                                </option>

                                <option value="processing" <?= $orderFilter === 'processing' ? 'selected' : '' ?>>
                                    Sedang Diproses
                                </option>

                                <option value="shipped" <?= $orderFilter === 'shipped' ? 'selected' : '' ?>>
                                    Dalam Pengiriman
                                </option>

                                <option value="completed" <?= $orderFilter === 'completed' ? 'selected' : '' ?>>
                                    Selesai
                                </option>

                                <option value="cancelled" <?= $orderFilter === 'cancelled' ? 'selected' : '' ?>>
                                    Dibatalkan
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
                    Menampilkan <strong><?= count($orders) ?></strong>
                    dari <strong><?= $totalOrders ?></strong> pesanan.
                </div>

                <!-- TABEL PESANAN -->

                <?php if (count($orders) > 0): ?>

                    <div class="table-wrapper">

                        <table class="order-table">

                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Kode Pesanan</th>
                                    <th>Pelanggan</th>
                                    <th>Periode</th>
                                    <th>Tanggal</th>
                                    <th>Total</th>
                                    <th>Pembayaran</th>
                                    <th>Status Pesanan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($orders as $index => $order): ?>

                                    <tr>

                                        <td class="number-cell">
                                            <?= $offset + $index + 1 ?>
                                        </td>

                                        <td>
                                            <span class="order-code">
                                                <?= e($order['order_code']) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <span class="customer-name">
                                                <?= e($order['customer_name']) ?>
                                            </span>

                                            <span class="customer-phone">
                                                <?= e($order['customer_phone']) ?>
                                            </span>
                                        </td>

                                        <td class="period-text">
                                            <?= e($order['period_name'] ?? 'Tidak ditentukan') ?>
                                            <?= $order['year'] ? ' ' . (int)$order['year'] : '' ?>
                                        </td>

                                        <td class="date-text">
                                            <?= $order['order_date']
                                                ? date('d-m-Y H:i', strtotime($order['order_date']))
                                                : '-' ?>
                                        </td>

                                        <td class="total-text">
                                            <?= rupiah($order['grand_total']) ?>
                                        </td>

                                        <td>
                                            <span class="status-label <?= e(paymentClass($order['payment_status'])) ?>">
                                                <?= e(statusLabel($order['payment_status'])) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <span class="status-label <?= e(orderClass($order['order_status'])) ?>">
                                                <?= e(statusLabel($order['order_status'])) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <a
                                                class="detail-link"
                                                href="detail.php?id=<?= (int)$order['id'] ?>"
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

                        <div class="empty-icon">📦</div>

                        <h3>Pesanan Tidak Ditemukan</h3>

                        <p>
                            Tidak ada pesanan yang sesuai dengan pencarian
                            atau filter yang lu pilih. Coba ubah kata kunci
                            atau gunakan filter yang berbeda.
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
