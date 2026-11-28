<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdminAccess();

require_once __DIR__ . '/../../config/database.php';

// Mengambil seluruh data kategori
$stmt = $pdo->query(
    "SELECT id, name, created_at
     FROM categories
     ORDER BY id DESC"
);

$categories = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kelola Kategori - LABITES</title>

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

        .btn-add:hover {
            background: #46552D;
        }

        .category-table-wrapper {
            background: white;
            padding: 22px;
            border-radius: 14px;
            border: 1px solid #E9E9DF;
            overflow-x: auto;
        }

        .category-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 500px;
        }

        .category-table th {
            background: #F7F6EE;
            color: #2D371D;
            text-align: left;
            padding: 15px;
            font-size: 13px;
        }

        .category-table td {
            padding: 15px;
            border-bottom: 1px solid #E9E9DF;
            font-size: 13px;
        }

        .category-table tr:last-child td {
            border-bottom: none;
        }

        .empty-data {
            text-align: center;
            color: #85897D;
            padding: 30px !important;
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
                    <h1>Kelola Kategori</h1>
                    <p>Pengaturan kategori produk LABITES</p>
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
                <h2>Daftar Kategori</h2>

                <p>
                    Kelola kategori untuk mengelompokkan produk LABITES.
                </p>
            </div>

            <a href="tambah.php" class="btn-add">
                + Tambah Kategori
            </a>

        </section>
        <?php if (isset($_GET['success']) && $_GET['success'] === 'deleted'): ?>
    <p style="background:#E8F3E5; color:#286B35; padding:12px; border-radius:8px; margin-bottom:15px;">
        Kategori berhasil dihapus.
    </p>
<?php endif; ?>

<?php if (isset($_GET['error']) && $_GET['error'] === 'category_used'): ?>
    <p style="background:#FCE8E5; color:#B42318; padding:12px; border-radius:8px; margin-bottom:15px;">
        Kategori tidak dapat dihapus karena masih digunakan oleh produk.
    </p>
<?php endif; ?>

        <section class="category-table-wrapper">

            <table class="category-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Kategori</th>
                        <th>Tanggal Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($categories) > 0): ?>

                        <?php foreach ($categories as $index => $category): ?>

                            <tr>
                                <td><?= $index + 1 ?></td>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars($category['name']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= date(
                                        'd-m-Y H:i',
                                        strtotime($category['created_at'])
                                    ) ?>
                                </td>

                                <td>
                                    <a
                                        href="edit.php?id=<?= (int) $category['id'] ?>"
                                        class="action-link edit-link">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          action="hapus.php"
                                          style="display:inline;"
                                          onsubmit="return confirm('Yakin ingin menghapus kategori ini?');">

                                          <input type="hidden"
                                                 name="id"
                                                 value="<?= (int) $category['id'] ?>">

                                          <button type="submit"
                                                  class="action-link delete-link"
                                                  style="border:none; cursor:pointer;">
                                              Hapus
                                          </button>

                                    </form>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" class="empty-data">
                                Belum ada kategori yang ditambahkan.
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
