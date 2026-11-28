<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdminAccess();

require_once __DIR__ . '/../../config/database.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: index.php");
    exit;
}

// Mengambil kategori berdasarkan ID
$stmt = $pdo->prepare(
    "SELECT id, name FROM categories WHERE id = ? LIMIT 1"
);
$stmt->execute([$id]);
$category = $stmt->fetch();

if (!$category) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');

    if ($name === '') {
        $error = 'Nama kategori wajib diisi.';
    } else {

        // Memeriksa nama kategori yang sama
        $check = $pdo->prepare(
            "SELECT id FROM categories
             WHERE name = ? AND id != ?
             LIMIT 1"
        );

        $check->execute([$name, $id]);

        if ($check->fetch()) {
            $error = 'Nama kategori sudah digunakan.';
        } else {

            // Memperbarui kategori
            $update = $pdo->prepare(
                "UPDATE categories SET name = ? WHERE id = ?"
            );

            $update->execute([$name, $id]);

            header("Location: index.php");
            exit;
        }
    }

    $category['name'] = $name;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Kategori - LABITES</title>

    <link rel="stylesheet" href="../../assets/css/dashboard.css">

    <style>
        .form-card {
            background: white;
            padding: 28px;
            border-radius: 14px;
            border: 1px solid #E9E9DF;
            max-width: 650px;
        }

        .form-card h2 {
            color: #2D371D;
            font-size: 21px;
            margin-bottom: 10px;
        }

        .form-card p {
            color: #85897D;
            font-size: 13px;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 9px;
        }

        .form-group input {
            width: 100%;
            padding: 13px;
            border: 1px solid #E0E2D8;
            border-radius: 8px;
            font-size: 14px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #2D371D;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }

        .btn-save,
        .btn-cancel {
            padding: 12px 18px;
            border-radius: 8px;
            text-decoration: none;
            border: none;
            cursor: pointer;
            font-size: 13px;
            font-weight: bold;
        }

        .btn-save {
            background: #2D371D;
            color: white;
        }

        .btn-cancel {
            background: #F0F0E9;
            color: #30352A;
        }

        .error-message {
            background: #FCE8E5;
            color: #B42318;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
        }
    </style>
</head>

<body>

<div class="dashboard-container">

    <aside class="sidebar" id="sidebar">

        <div class="sidebar-header">
            <img src="../../assets/images/logo-labites.png" alt="Logo LABITES">

            <div>
                <h2>LABITES</h2>
                <p>Artisan Cookies & Hampers</p>
            </div>
        </div>

        <ul class="sidebar-menu">

            <li>
                <a href="../dashboard.php">◈ &nbsp; Dashboard</a>
            </li>

            <li class="menu-label">Manajemen Toko</li>

            <li>
                <a href="index.php" class="active">▧ &nbsp; Kelola Kategori</a>
            </li>

            <li>
                <a href="#" class="coming-soon">▧ &nbsp; Kelola Produk</a>
            </li>

            <li>
                <a href="#" class="coming-soon">▤ &nbsp; Kelola Stok</a>
            </li>

            <li>
                <a href="#" class="coming-soon">▣ &nbsp; Kelola Pesanan</a>
            </li>

            <li>
                <a href="#" class="coming-soon">◉ &nbsp; Pembayaran</a>
            </li>

            <li class="menu-label">Laporan</li>

            <li>
                <a href="#" class="coming-soon">▥ &nbsp; Laporan Penjualan</a>
            </li>

            <?php if ($_SESSION['role'] === 'owner'): ?>
                <li class="menu-label">Pengaturan</li>
                <li>
                    <a href="../pengaturan.php">⚙ &nbsp; Pengaturan Toko</a>
                </li>
            <?php endif; ?>

        </ul>

    </aside>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <main class="main-content">

        <header class="topbar">

            <div class="topbar-left">
                <button class="menu-toggle" id="menuToggle" type="button">
                    ☰
                </button>

                <div>
                    <h1>Edit Kategori</h1>
                    <p>Perbarui informasi kategori produk</p>
                </div>
            </div>

            <div class="user-profile">
                <div class="user-avatar">
                    <?= strtoupper(substr($_SESSION['name'], 0, 1)) ?>
                </div>

                <div>
                    <strong><?= htmlspecialchars($_SESSION['name']) ?></strong>
                    <small><?= ucfirst(htmlspecialchars($_SESSION['role'])) ?></small>
                </div>
            </div>

        </header>

        <section class="form-card">

            <h2>Form Edit Kategori</h2>

            <p>Ubah nama kategori sesuai kebutuhan toko LABITES.</p>

            <?php if ($error !== ''): ?>
                <div class="error-message">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="form-group">
                    <label for="name">Nama Kategori</label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        maxlength="100"
                        value="<?= htmlspecialchars($category['name']) ?>"
                        required
                    >
                </div>

                <div class="form-actions">

                    <button type="submit" class="btn-save">
                        Simpan Perubahan
                    </button>

                    <a href="index.php" class="btn-cancel">
                        Batal
                    </a>

                </div>

            </form>

        </section>

    </main>

</div>

<script src="../../assets/js/dashboard.js"></script>

</body>
</html>
