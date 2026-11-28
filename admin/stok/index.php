<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdminAccess();
require_once __DIR__ . '/../../config/database.php';
if (empty($_SESSION['csrf_stock'])) {
    $_SESSION['csrf_stock'] = bin2hex(random_bytes(32));
}

$stockMessage = $_SESSION['stock_error'] ?? '';
unset($_SESSION['stock_error']);

$sql = "
    SELECT
        p.id,
        p.name,
        p.price,
        p.stock,
        p.image,
        p.is_active,
        c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    ORDER BY p.name ASC
";

$stmt = $pdo->query($sql);
$products = $stmt->fetchAll();

$totalProducts = count($products);
$totalStock = 0;
$lowStock = 0;
$emptyStock = 0;

foreach ($products as $product) {
    $stock = (int) $product['stock'];
    $totalStock += $stock;

    if ($stock <= 0) {
        $emptyStock++;
    } elseif ($stock <= 5) {
        $lowStock++;
    }
}

function formatRupiah($amount): string
{
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

function stockLabel(int $stock): string
{
    if ($stock <= 0) {
        return 'Habis';
    }

    if ($stock <= 5) {
        return 'Stok Menipis';
    }

    return 'Tersedia';
}

function stockClass(int $stock): string
{
    if ($stock <= 0) {
        return 'danger';
    }

    if ($stock <= 5) {
        return 'warning';
    }

    return 'success';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Stok - LABITES</title>

    <link rel="stylesheet" href="../../assets/css/dashboard.css">

    <style>
        :root {
            --olive: #2D371D;
            --ivory: #F7F6EE;
            --border: #EAECE3;
            --muted: #858879;
        }

        .content {
            padding: 24px;
        }

        .page-heading {
            margin-bottom: 24px;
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

        .stock-summary {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }

        .summary-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 20px;
        }

        .summary-card span {
            color: var(--muted);
            font-size: 13px;
        }

        .summary-card strong {
            display: block;
            color: var(--olive);
            font-size: 27px;
            margin-top: 8px;
        }

        .stock-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 22px;
            box-shadow: 0 4px 15px rgba(45,55,29,.04);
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

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .stock-table {
            width: 100%;
            min-width: 850px;
            border-collapse: collapse;
        }

        .stock-table th {
            background: var(--ivory);
            color: var(--olive);
            padding: 15px 13px;
            text-align: left;
            font-size: 12px;
            white-space: nowrap;
        }

        .stock-table td {
            padding: 15px 13px;
            border-bottom: 1px solid var(--border);
            font-size: 13px;
        }

        .stock-table tbody tr:hover {
            background: #FCFCF8;
        }

        .product-name {
            color: var(--olive);
            font-weight: 600;
        }

        .stock-number {
            font-weight: 700;
            color: var(--olive);
        }

        .status-label {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .success {
            background: #E6F4E8;
            color: #28743A;
        }

        .warning {
            background: #FFF3D9;
            color: #946512;
        }

        .danger {
            background: #FCE8E6;
            color: #B33D35;
        }

        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: var(--muted);
        }

        .empty-state h3 {
            color: var(--olive);
        }

        @media (max-width: 1000px) {
            .stock-summary {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 600px) {
            .content {
                padding: 15px;
            }

            .stock-summary {
                grid-template-columns: 1fr;
            }

            .stock-card {
                padding: 15px;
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
            <div class="topbar-left">
                <button type="button" id="menuToggle" class="menu-toggle">☰</button>
                <div>
                   <h1>Kelola Stok</h1>
                </div>
            </div>
        </header>

        <section class="content">

            <div class="page-heading">
                <h2>Manajemen Stok Produk</h2>
                <p>Pantau ketersediaan persediaan produk LABITES.</p>
            </div>
               <?php if (isset($_GET['status']) && $_GET['status'] === 'success'): ?>
            <div style="padding:12px 16px;background:#E6F4E8;color:#28743A;border-radius:9px;margin-bottom:18px;">
            Stok produk berhasil diperbarui.
            </div>

               <?php elseif (isset($_GET['status']) && $_GET['status'] === 'error'): ?>
            <div style="padding:12px 16px;background:#FCE8E6;color:#B33D35;border-radius:9px;margin-bottom:18px;">
             <?= htmlspecialchars($stockMessage ?: 'Perubahan stok gagal diproses.') ?>
            </div>
             <?php endif; ?>

            <div class="stock-summary">

                <div class="summary-card">
                    <span>Total Produk</span>
                    <strong><?= $totalProducts ?></strong>
                </div>

                <div class="summary-card">
                    <span>Total Persediaan</span>
                    <strong><?= $totalStock ?></strong>
                </div>

                <div class="summary-card">
                    <span>Stok Menipis</span>
                    <strong><?= $lowStock ?></strong>
                </div>

                <div class="summary-card">
                    <span>Produk Habis</span>
                    <strong><?= $emptyStock ?></strong>
                </div>

            </div>

            <div class="stock-card">

                <div class="table-heading">
                    <h3>Daftar Persediaan Produk</h3>
                    <p>Informasi stok seluruh produk yang tersimpan di database.</p>
                </div>

                <?php if (!empty($products)): ?>

                    <div class="table-wrapper">

                        <table class="stock-table">

                            <thead>
                                <tr>
                                    <th>No.</th>
                                        <th>Nama Produk</th>
                                        <th>Kategori</th>
                                        <th>Harga</th>
                                        <th>Jumlah Stok</th>
                                        <th>Status Stok</th>
                                        <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($products as $index => $product): ?>
                                    <?php $stock = (int)$product['stock']; ?>
                                    <td>
                                      <form action="proses.php" method="POST" class="stock-form">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= htmlspecialchars($_SESSION['csrf_stock']) ?>">

                                        <input type="hidden" name="product_id"
                                               value="<?= (int)$product['id'] ?>">
 
                                        <select name="movement_type" required>
                                             <option value="in">Tambah Stok</option>
                                             <option value="out">Kurangi Stok</option>
                                             <option value="adjustment">Sesuaikan Stok</option>
                                        </select>

                                        <input type="number" name="quantity" min="0"
                                               placeholder="Jumlah" required>

                                        <input type="text" name="notes"
                                               placeholder="Keterangan (opsional)">
 
                                        <button type="submit">Simpan</button>

                                      </form>
                                    </td>

                                    <tr>
                                        <td><?= $index + 1 ?></td>

                                        <td class="product-name">
                                            <?= htmlspecialchars($product['name']) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($product['category_name'] ?? 'Tanpa Kategori') ?>
                                        </td>

                                        <td>
                                            <?= formatRupiah($product['price']) ?>
                                        </td>

                                        <td class="stock-number">
                                            <?= $stock ?>
                                        </td>

                                        <td>
                                            <span class="status-label <?= stockClass($stock) ?>">
                                                <?= stockLabel($stock) ?>
                                            </span>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <div class="empty-state">
                        <h3>Belum Ada Produk</h3>
                        <p>Tambahkan produk terlebih dahulu melalui menu Kelola Produk.</p>
                    </div>

                <?php endif; ?>

            </div>

        </section>

    </main>

</div>

<script src="../../assets/js/dashboard.js"></script>

</body>
</html>
