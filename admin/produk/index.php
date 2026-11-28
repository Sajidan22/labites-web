<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdminAccess();
require_once __DIR__ . '/../../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Mengambil data produk beserta nama kategorinya
$stmt = $pdo->query(
    "SELECT
        p.id,
        p.name,
        p.description,
        p.price,
        p.stock,
        p.image,
        p.is_active,
        p.created_at,
        c.name AS category_name
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     ORDER BY p.id DESC"
);

$products = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kelola Produk - LABITES</title>

    <link rel="stylesheet" href="../../assets/css/dashboard.css">

    <style>
        .page-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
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

        .btn-add {
            display: inline-block;
            background: #2D371D;
            color: white;
            padding: 12px 18px;
            border-radius: 9px;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
        }

        .product-table-wrapper {
            background: white;
            padding: 22px;
            border-radius: 14px;
            border: 1px solid #E9E9DF;
            overflow-x: auto;
        }

        .product-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        .product-table th {
            background: #F7F6EE;
            color: #2D371D;
            text-align: left;
            padding: 15px;
            font-size: 13px;
        }

        .product-table td {
            padding: 13px 15px;
            border-bottom: 1px solid #E9E9DF;
            font-size: 13px;
            vertical-align: middle;
        }

        .product-table tr:last-child td {
            border-bottom: none;
        }

        .product-image {
            width: 65px;
            height: 65px;
            object-fit: cover;
            border-radius: 9px;
            background: #F7F6EE;
        }

        .no-image {
            width: 65px;
            height: 65px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #F0F0E9;
            color: #85897D;
            border-radius: 9px;
            font-size: 11px;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .status-active {
            background: #E8F3E5;
            color: #286B35;
        }

        .status-inactive {
            background: #FCE8E5;
            color: #B42318;
        }

        .action-link {
            display: inline-block;
            padding: 7px 11px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 12px;
            margin-right: 4px;
        }

        .edit-link {
            background: #F0F2D9;
            color: #2D371D;
        }

        .delete-link {
            background: #FCE8E5;
            color: #B42318;
        }

        .empty-data {
            text-align: center;
            color: #85897D;
            padding: 30px !important;
        }

        @media (max-width: 600px) {
            .page-heading {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<div class="dashboard-container">

    <!-- Sidebar -->
   <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Konten utama -->
    <main class="main-content">

        <header class="topbar">

            <div class="topbar-left">

                <button class="menu-toggle"
                        id="menuToggle"
                        type="button">
                    ☰
                </button>

                <div>
                    <h1>Kelola Produk</h1>
                    <p>Pengelolaan katalog produk LABITES</p>
                </div>

            </div>

            <div class="user-profile">

                <div class="user-avatar">
                    <?= strtoupper(substr($_SESSION['name'], 0, 1)) ?>
                </div>

                <div>
                    <strong>
                        <?= htmlspecialchars($_SESSION['name']) ?>
                    </strong>

                    <small>
                        <?= ucfirst(htmlspecialchars($_SESSION['role'])) ?>
                    </small>
                </div>

            </div>

        </header>

        <section class="page-heading">

            <div>
                <h2>Daftar Produk</h2>

                <p>
                    Lihat dan kelola seluruh produk yang dijual LABITES.
                </p>
            </div>

            <a href="tambah.php" class="btn-add">
                + Tambah Produk
            </a>

        </section>

        <section class="product-table-wrapper">

            <table class="product-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Foto</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($products) > 0): ?>

                        <?php foreach ($products as $index => $product): ?>

                            <tr>

                                <td><?= $index + 1 ?></td>

                                <td>
                                    <?php if (!empty($product['image'])): ?>

                                        <img
                                            src="../../uploads/produk/<?= htmlspecialchars(basename($product['image'])) ?>"
                                            alt="<?= htmlspecialchars($product['name']) ?>"
                                            class="product-image"
                                        >

                                    <?php else: ?>

                                        <div class="no-image">
                                            No Image
                                        </div>

                                    <?php endif; ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars($product['name']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars($product['category_name'] ?? 'Tanpa Kategori') ?>
                                </td>

                                <td>
                                    Rp <?= number_format((float) $product['price'], 0, ',', '.') ?>
                                </td>

                                <td>
                                    <?= (int) $product['stock'] ?>
                                </td>

                                <td>

                                    <?php if ((int) $product['is_active'] === 1): ?>

                                        <span class="status status-active">
                                            Aktif
                                        </span>

                                    <?php else: ?>

                                        <span class="status status-inactive">
                                            Nonaktif
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>
                                    <a
                                        href="edit.php?id=<?= (int) $product['id'] ?>"
                                        class="action-link edit-link">
                                        Edit
                                    </a>

                                    <form action="hapus.php" method="POST"
                                          onsubmit="return confirm('Yakin ingin menghapus produk ini?')">

                                         <input type="hidden" name="id"
                                                value="<?= (int)$product['id'] ?>">

                                         <input type="hidden" name="csrf_token"
                                                value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                         <button type="submit">Hapus</button>
                                    </form>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="empty-data">
                                Belum ada produk yang ditambahkan.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </section>

    </main>

</div>

<script src="../../assets/js/dashboard.js"></script>

</body>
</html>
