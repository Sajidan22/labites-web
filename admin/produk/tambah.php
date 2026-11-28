<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdminAccess();

require_once __DIR__ . '/../../config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $categoryId = $_POST['category_id'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $price = $_POST['price'] ?? '';
    $stock = $_POST['stock'] ?? '0';

    if ($name === '' || $price === '' || !is_numeric($price)
        || !ctype_digit((string) $stock) || (int) $stock < 0) {
        $error = 'Periksa kembali nama, harga, dan stok produk.';
    } elseif ((float) $price <= 0) {
        $error = 'Harga produk harus lebih dari 0.';
    } else {

        // Validasi kategori
        $categoryId = ($categoryId === '') ? null : (int) $categoryId;

        if ($categoryId !== null) {
            $checkCategory = $pdo->prepare(
                "SELECT id FROM categories WHERE id = ? LIMIT 1"
            );
            $checkCategory->execute([$categoryId]);

            if (!$checkCategory->fetch()) {
                $error = 'Kategori yang dipilih tidak ditemukan.';
            }
        }

        $imageName = null;
        $uploadedPath = null;

        // Validasi foto produk
        if ($error === '' && !empty($_FILES['image']['name'])) {

            if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                $error = 'Upload foto gagal. Silakan coba kembali.';
            } elseif ($_FILES['image']['size'] > 2 * 1024 * 1024) {
                $error = 'Ukuran foto maksimal 2 MB.';
            } else {

                $allowedTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                $fileInfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $fileInfo->file($_FILES['image']['tmp_name']);

                if (!isset($allowedTypes[$mimeType])) {
                    $error = 'Format foto harus JPG, PNG, atau WEBP.';
                } else {

                    $uploadDirectory = __DIR__ . '/../../uploads/produk/';

                    if (!is_dir($uploadDirectory) || !is_writable($uploadDirectory)) {
                        $error = 'Folder upload belum tersedia atau tidak dapat ditulis.';
                    } else {

                        $imageName = bin2hex(random_bytes(16))
                            . '.' . $allowedTypes[$mimeType];

                        $uploadedPath = $uploadDirectory . $imageName;

                        if (!move_uploaded_file(
                            $_FILES['image']['tmp_name'],
                            $uploadedPath
                        )) {
                            $error = 'Foto produk gagal disimpan.';
                            $uploadedPath = null;
                            $imageName = null;
                        }
                    }
                }
            }
        }

        // Simpan produk ke database
        if ($error === '') {

            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO products
                    (category_id, name, description, price, stock, image)
                    VALUES (?, ?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    $categoryId,
                    $name,
                    $description !== '' ? $description : null,
                    $price,
                    (int) $stock,
                    $imageName
                ]);

                header("Location: index.php?success=added");
                exit;

            } catch (PDOException $e) {

                // Hapus foto jika penyimpanan database gagal
                if ($uploadedPath !== null && is_file($uploadedPath)) {
                    unlink($uploadedPath);
                }

                $error = 'Produk gagal disimpan. Silakan periksa data kembali.';
            }
        }
    }
}

// Mengambil kategori dari database
$stmt = $pdo->query(
    "SELECT id, name FROM categories ORDER BY name ASC"
);
$categories = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tambah Produk - LABITES</title>

    <link rel="stylesheet" href="../../assets/css/dashboard.css">

    <style>
        .form-card {
            background: white;
            padding: 28px;
            border-radius: 14px;
            border: 1px solid #E9E9DF;
            max-width: 750px;
        }

        .form-card h2 {
            color: #2D371D;
            font-size: 21px;
            margin-bottom: 10px;
        }

        .form-card > p {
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
            color: #30352A;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 13px;
            border: 1px solid #E0E2D8;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #2D371D;
        }

        .form-group small {
            display: block;
            color: #85897D;
            font-size: 11px;
            margin-top: 7px;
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

        .image-preview {
            display: none;
            width: 140px;
            height: 140px;
            object-fit: cover;
            border-radius: 10px;
            margin-top: 12px;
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
                <a href="../kategori/index.php">▧ &nbsp; Kelola Kategori</a>
            </li>

            <li>
                <a href="index.php" class="active">▧ &nbsp; Kelola Produk</a>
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
                    <h1>Tambah Produk</h1>
                    <p>Tambahkan produk baru ke katalog LABITES</p>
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

            <h2>Form Tambah Produk</h2>

            <p>
                Lengkapi informasi produk yang akan ditampilkan
                dalam katalog LABITES.
            </p>

            <?php if ($error !== ''): ?>
                <div class="error-message">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">

                <div class="form-group">
                    <label for="name">Nama Produk</label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        maxlength="150"
                        placeholder="Contoh: Almond Cheese"
                        value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="category_id">Kategori Produk</label>

                    <select id="category_id" name="category_id">
                        <option value="">Pilih Kategori</option>

                        <?php foreach ($categories as $category): ?>
                            <option
                                value="<?= (int) $category['id'] ?>"
                                <?= (string)($category['id']) === (string)($_POST['category_id'] ?? '') ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($category['name']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label for="description">Deskripsi Produk</label>

                    <textarea
                        id="description"
                        name="description"
                        placeholder="Tuliskan deskripsi produk..."
                    ><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label for="price">Harga Produk (Rp)</label>

                    <input
                        type="number"
                        id="price"
                        name="price"
                        min="1"
                        step="0.01"
                        placeholder="Contoh: 75000"
                        value="<?= htmlspecialchars($_POST['price'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="stock">Jumlah Stok</label>

                    <input
                        type="number"
                        id="stock"
                        name="stock"
                        min="0"
                        step="1"
                        value="<?= htmlspecialchars($_POST['stock'] ?? '0') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="image">Foto Produk</label>

                    <input
                        type="file"
                        id="image"
                        name="image"
                        accept=".jpg,.jpeg,.png,.webp"
                    >

                    <small>
                        Format JPG, PNG, atau WEBP. Maksimal ukuran 2 MB.
                    </small>

                    <img id="imagePreview" class="image-preview" alt="Preview foto produk">
                </div>

                <div class="form-actions">

                    <button type="submit" class="btn-save">
                        Simpan Produk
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

<script>
document.getElementById('image').addEventListener('change', function () {
    const preview = document.getElementById('imagePreview');
    const file = this.files[0];

    if (file) {
        preview.src = URL.createObjectURL(file);
        preview.style.display = 'block';
    } else {
        preview.removeAttribute('src');
        preview.style.display = 'none';
    }
});
</script>

</body>
</html>
