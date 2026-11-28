<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdminAccess();
require_once __DIR__ . '/../../config/database.php';

// Filter laporan
$status = $_GET['status'] ?? 'all';
$tanggalAwal = $_GET['tanggal_awal'] ?? '';
$tanggalAkhir = $_GET['tanggal_akhir'] ?? '';

$allowedStatus = ['all', 'paid', 'pending', 'failed', 'refunded'];

if (!in_array($status, $allowedStatus, true)) {
    $status = 'all';
}

// Validasi tanggal
$dateAwal = DateTime::createFromFormat('!Y-m-d', $tanggalAwal);
if ($tanggalAwal !== '' && (!$dateAwal || $dateAwal->format('Y-m-d') !== $tanggalAwal)) {
    $tanggalAwal = '';
}

$dateAkhir = DateTime::createFromFormat('!Y-m-d', $tanggalAkhir);
if ($tanggalAkhir !== '' && (!$dateAkhir || $dateAkhir->format('Y-m-d') !== $tanggalAkhir)) {
    $tanggalAkhir = '';
}

// Query filter
$where = [];
$params = [];

if ($status !== 'all') {
    $where[] = 'o.payment_status = ?';
    $params[] = $status;
}

if ($tanggalAwal !== '') {
    $where[] = 'o.order_date >= ?';
    $params[] = $tanggalAwal . ' 00:00:00';
}

if ($tanggalAkhir !== '') {
    $where[] = 'o.order_date <= ?';
    $params[] = $tanggalAkhir . ' 23:59:59';
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Mengambil data laporan
$sql = "
    SELECT
        o.id,
        o.order_code,
        o.order_date,
        o.grand_total,
        o.payment_status,
        o.order_status,
        c.name AS customer_name,
        p.payment_method,
        p.verification_status
    FROM orders o
    LEFT JOIN customers c ON o.customer_id = c.id
    LEFT JOIN (
        SELECT p1.*
        FROM payments p1
        INNER JOIN (
            SELECT order_id, MAX(id) AS latest_id
            FROM payments
            GROUP BY order_id
        ) latest ON p1.id = latest.latest_id
    ) p ON p.order_id = o.id
    $whereSQL
    ORDER BY o.order_date DESC, o.id DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ringkasan penjualan
$totalTransaksi = count($reports);
$totalOmzet = 0;
$totalDibayar = 0;

foreach ($reports as $report) {
    if ($report['payment_status'] === 'paid') {
        $totalOmzet += (float) $report['grand_total'];
        $totalDibayar++;
    }
}

function rupiah($angka)
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

function statusPembayaran($status)
{
    $labels = [
        'paid' => 'Sudah Dibayar',
        'pending' => 'Belum Dibayar',
        'failed' => 'Gagal',
        'refunded' => 'Refund'
    ];

    return $labels[$status] ?? ucfirst($status);
}

function statusPesanan($status)
{
    $labels = [
        'new' => 'Pesanan Baru',
        'processing' => 'Diproses',
        'shipped' => 'Dikirim',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan'
    ];

    return $labels[$status] ?? ucfirst($status);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Laporan Penjualan - LABITES</title>

    <link rel="stylesheet" href="../../assets/css/dashboard.css">

    <style>
        /* Header halaman */
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 15px;
            min-width: 0;
        }

        .topbar-left h1 {
            margin: 0;
        }

        .topbar-left p {
            margin-top: 5px;
        }

        .topbar .menu-toggle {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            width: 43px;
            height: 43px;
            background: #FFFFFF;
            color: #2D371D;
            border: none;
            border-radius: 10px;
            font-size: 22px;
            cursor: pointer;
        }

        /* Judul halaman */
        .page-heading {
            margin-bottom: 25px;
        }

        .page-heading h2 {
            color: #2D371D;
            font-size: 22px;
        }

        .page-heading p {
            color: #85897D;
            font-size: 13px;
            margin-top: 7px;
        }

        /* Ringkasan penjualan */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 22px;
        }

        .summary-card {
            background: white;
            padding: 22px;
            border: 1px solid #E9E9DF;
            border-radius: 14px;
        }

        .summary-card small {
            color: #85897D;
            font-size: 12px;
        }

        .summary-card h3 {
            color: #2D371D;
            font-size: 23px;
            margin-top: 10px;
        }

        /* Filter dan tabel laporan */
        .filter-wrapper,
        .report-wrapper {
            background: white;
            padding: 22px;
            border: 1px solid #E9E9DF;
            border-radius: 14px;
            margin-bottom: 22px;
        }

        .filter-wrapper h3 {
            color: #2D371D;
            font-size: 16px;
            margin-bottom: 18px;
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(3, 1fr) auto;
            gap: 13px;
            align-items: end;
        }

        .filter-group label {
            display: block;
            color: #55594D;
            font-size: 12px;
            margin-bottom: 7px;
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 11px;
            border: 1px solid #E0E1D7;
            border-radius: 8px;
            font-size: 13px;
            background: white;
        }

        .filter-actions {
            display: flex;
            gap: 8px;
        }

        .btn-filter,
        .btn-reset,
        .btn-print {
            padding: 11px 16px;
            border-radius: 8px;
            border: none;
            text-decoration: none;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-filter,
        .btn-print {
            background: #2D371D;
            color: white;
        }

        .btn-reset {
            background: #F0F2D9;
            color: #2D371D;
        }

        .report-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 18px;
        }

        .report-heading h3 {
            color: #2D371D;
            font-size: 16px;
        }

        .report-table-wrapper {
            overflow-x: auto;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 950px;
        }

        .report-table th {
            background: #F7F6EE;
            color: #2D371D;
            text-align: left;
            padding: 14px;
            font-size: 12px;
        }

        .report-table td {
            padding: 14px;
            border-bottom: 1px solid #E9E9DF;
            font-size: 12px;
            vertical-align: middle;
        }

        .report-table tr:last-child td {
            border-bottom: none;
        }

        .status {
            display: inline-block;
            padding: 6px 9px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: bold;
            white-space: nowrap;
        }

        .paid {
            background: #E8F3E5;
            color: #286B35;
        }

        .pending {
            background: #FFF3D8;
            color: #946200;
        }

        .failed,
        .cancelled {
            background: #FCE8E5;
            color: #B42318;
        }

        .other {
            background: #F0F0E9;
            color: #55594D;
        }

        .empty-data {
            text-align: center;
            padding: 30px !important;
            color: #85897D;
        }

        /* Tampilan responsif */
        @media (max-width: 900px) {
            .summary-grid {
                grid-template-columns: 1fr;
            }

            .filter-form {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 600px) {
            .filter-form {
                grid-template-columns: 1fr;
            }

            .filter-actions {
                flex-wrap: wrap;
            }

            .report-heading {
                align-items: flex-start;
                flex-direction: column;
            }
        }

        /* Pengaturan cetak laporan */
        @page {
            size: A4 landscape;
            margin: 15mm;
        }

        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            html,
            body {
                width: 100%;
                margin: 0 !important;
                padding: 0 !important;
                background: white !important;
                font-family: Arial, sans-serif;
                color: #222;
            }

            .sidebar,
            .topbar,
            .sidebar-overlay,
            .menu-toggle,
            .filter-wrapper,
            .btn-print {
                display: none !important;
            }

            .dashboard-container,
            .main-content {
                display: block !important;
                width: 100% !important;
                max-width: none !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .page-heading {
                margin: 0 0 15px !important;
                text-align: center;
            }

            .page-heading h2 {
                font-size: 20px;
                color: #2D371D !important;
                margin-bottom: 5px;
            }

            .page-heading p {
                font-size: 11px;
                color: #555 !important;
            }

            .summary-grid {
                display: grid !important;
                grid-template-columns: repeat(3, 1fr);
                gap: 10px;
                margin-bottom: 18px;
            }

            .summary-card {
                padding: 12px !important;
                border: 1px solid #ccc !important;
                border-radius: 6px !important;
                break-inside: avoid;
            }

            .summary-card small {
                font-size: 10px;
            }

            .summary-card h3 {
                font-size: 16px;
                margin-top: 5px;
            }

            .report-wrapper {
                padding: 0 !important;
                margin: 0 !important;
                border: none !important;
                border-radius: 0 !important;
            }

            .report-heading {
                margin-bottom: 12px;
            }

            .report-heading h3 {
                font-size: 14px;
                color: #2D371D !important;
            }

            .report-table-wrapper {
                overflow: visible !important;
                width: 100% !important;
            }

            .report-table {
                width: 100% !important;
                min-width: 0 !important;
                border-collapse: collapse !important;
                table-layout: auto;
            }

            .report-table th,
            .report-table td {
                border: 1px solid #bbb !important;
                padding: 9px 7px !important;
                font-size: 10px !important;
                color: #222 !important;
                overflow-wrap: anywhere;
            }

            .report-table th {
                background: #F0F0E9 !important;
                font-weight: bold;
            }

            .status {
                border: 1px solid #ccc;
                padding: 4px 6px !important;
                font-size: 9px !important;
                white-space: normal !important;
            }

            tr {
                break-inside: avoid;
            }
        }
    </style>
</head>

<body>

<div class="dashboard-container">

    <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <main class="main-content">

        <!-- Header halaman -->
        <header class="topbar">

            <div class="topbar-left">

                <button
                    type="button"
                    id="menuToggle"
                    class="menu-toggle"
                    aria-label="Buka atau tutup menu"
                >
                    ☰
                </button>

                <div>
                    <h1>Laporan Penjualan</h1>
                    <p>Laporan transaksi penjualan LABITES</p>
                </div>

            </div>

            <div class="user-profile">

                <div class="user-avatar">
                    <?= strtoupper(substr($_SESSION['name'] ?? 'A', 0, 1)) ?>
                </div>

                <div>
                    <strong>
                        <?= htmlspecialchars($_SESSION['name'] ?? 'Admin LABITES') ?>
                    </strong>

                    <small>
                        <?= ucfirst(htmlspecialchars($_SESSION['role'] ?? 'admin')) ?>
                    </small>
                </div>

            </div>

        </header>

        <!-- Ringkasan penjualan -->
        <section class="page-heading">
            <h2>Ringkasan Penjualan</h2>
            <p>Pantau transaksi dan pembayaran pelanggan LABITES.</p>
        </section>

        <section class="summary-grid">

            <div class="summary-card">
                <small>Total Transaksi</small>
                <h3><?= number_format($totalTransaksi, 0, ',', '.') ?></h3>
            </div>

            <div class="summary-card">
                <small>Transaksi Sudah Dibayar</small>
                <h3><?= number_format($totalDibayar, 0, ',', '.') ?></h3>
            </div>

            <div class="summary-card">
                <small>Total Omzet Terbayar</small>
                <h3><?= rupiah($totalOmzet) ?></h3>
            </div>

        </section>

        <!-- Filter laporan -->
        <section class="filter-wrapper">

            <h3>Filter Laporan Penjualan</h3>

            <form method="GET" class="filter-form">

                <div class="filter-group">
                    <label>Status Pembayaran</label>

                    <select name="status">
                        <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>
                            Semua Status
                        </option>

                        <option value="paid" <?= $status === 'paid' ? 'selected' : '' ?>>
                            Sudah Dibayar
                        </option>

                        <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>
                            Belum Dibayar
                        </option>

                        <option value="failed" <?= $status === 'failed' ? 'selected' : '' ?>>
                            Gagal
                        </option>

                        <option value="refunded" <?= $status === 'refunded' ? 'selected' : '' ?>>
                            Refund
                        </option>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Tanggal Awal</label>
                    <input
                        type="date"
                        name="tanggal_awal"
                        value="<?= htmlspecialchars($tanggalAwal) ?>"
                    >
                </div>

                <div class="filter-group">
                    <label>Tanggal Akhir</label>
                    <input
                        type="date"
                        name="tanggal_akhir"
                        value="<?= htmlspecialchars($tanggalAkhir) ?>"
                    >
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn-filter">
                        Terapkan
                    </button>

                    <a href="index.php" class="btn-reset">
                        Reset
                    </a>
                </div>

            </form>

        </section>

        <!-- Daftar transaksi -->
        <section class="report-wrapper">

            <div class="report-heading">

                <h3>Daftar Transaksi Penjualan</h3>

                <button
                    type="button"
                    class="btn-print"
                    onclick="window.print()"
                >
                    Cetak Laporan
                </button>

            </div>

            <div class="report-table-wrapper">

                <table class="report-table">

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Tanggal</th>
                            <th>Kode Pesanan</th>
                            <th>Pelanggan</th>
                            <th>Total Pembayaran</th>
                            <th>Status Pembayaran</th>
                            <th>Status Pesanan</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (count($reports) > 0): ?>

                            <?php foreach ($reports as $index => $report): ?>

                                <?php
                                $paymentClass = [
                                    'paid' => 'paid',
                                    'pending' => 'pending',
                                    'failed' => 'failed',
                                    'refunded' => 'other'
                                ][$report['payment_status']] ?? 'other';

                                $orderClass = $report['order_status'] === 'cancelled'
                                    ? 'cancelled'
                                    : 'other';
                                ?>

                                <tr>
                                    <td><?= $index + 1 ?></td>

                                    <td>
                                        <?= $report['order_date']
                                            ? date('d-m-Y H:i', strtotime($report['order_date']))
                                            : '-' ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= htmlspecialchars($report['order_code']) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($report['customer_name'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= rupiah($report['grand_total']) ?>
                                    </td>

                                    <td>
                                        <span class="status <?= $paymentClass ?>">
                                            <?= htmlspecialchars(statusPembayaran($report['payment_status'])) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="status <?= $orderClass ?>">
                                            <?= htmlspecialchars(statusPesanan($report['order_status'])) ?>
                                        </span>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7" class="empty-data">
                                    Tidak ada transaksi yang sesuai dengan filter.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

<script src="../../assets/js/dashboard.js"></script>

</body>
</html>
