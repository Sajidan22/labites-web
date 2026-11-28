<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdminAccess();

require_once __DIR__ . '/../../config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');

    if ($name === '') {
        $error = 'Nama kategori wajib diisi.';
    } else {

        // Memeriksa apakah kategori sudah tersedia
        $check = $pdo->prepare(
            "SELECT id FROM categories WHERE name = ? LIMIT 1"
        );

        $check->execute([$name]);

        if ($check->fetch()) {
            $error = 'Kategori tersebut sudah tersedia.';
        } else {

            // Menyimpan kategori baru
            $stmt = $pdo->prepare(
                "INSERT INTO categories (name) VALUES (?)"
            );

            $stmt->execute([$name]);

            header("Location: index.php");
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tambah Kategori - LABITES</title>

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
            color: #30352A;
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
            outline: none;
        }

        .form-group input:focus {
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
                    <h1>Tambah Kategori</h1>
                    <p>Tambahkan kategori produk baru</p>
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

            <h2>Form Tambah Kategori</h2>

            <p>
                Masukkan nama kategori yang ingin ditambahkan
                ke dalam katalog LABITES.
            </p>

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
                        placeholder="Contoh: Cookies"
                        value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-actions">

                    <button type="submit" class="btn-save">
                        Simpan Kategori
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
