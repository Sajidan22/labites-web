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

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    exit('ID produk tidak valid.');
}

// Ambil data produk
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    exit('Produk tidak ditemukan.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        exit('Permintaan tidak valid. Silakan muat ulang halaman.');
    }

    $name = trim($_POST['name'] ?? '');
    $categoryId = $_POST['category_id'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $price = $_POST['price'] ?? '';
    $stock = $_POST['stock'] ?? '';
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if ($name === '') {
        $error = 'Nama produk wajib diisi.';
    } elseif (!is_numeric($price) || (float)$price <= 0) {
        $error = 'Harga produk harus lebih dari 0.';
    } elseif (filter_var($stock, FILTER_VALIDATE_INT) === false || (int)$stock < 0) {
        $error = 'Stok harus berupa angka bulat minimal 0.';
    }

    // Validasi kategori
    if ($error === '' && $categoryId !== '') {
        $checkCategory = $pdo->prepare("SELECT id FROM categories WHERE id = ?");
        $checkCategory->execute([$categoryId]);

        if (!$checkCategory->fetch()) {
            $error = 'Kategori yang dipilih tidak ditemukan.';
        }
    }

    $newImage = $product['image'];
    $uploadedPath = null;

    // Proses foto baru jika dipilih
    if ($error === '' && isset($_FILES['image']) &&
        $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {

        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Upload foto gagal. Periksa ukuran dan file foto.';
        } elseif ($_FILES['image']['size'] > 2 * 1024 * 1024) {
            $error = 'Ukuran foto maksimal 2 MB.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['image']['tmp_name']);

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowedTypes[$mime])) {
                $error = 'Format foto harus JPG, PNG, atau WEBP.';
            } else {
                $uploadDir = __DIR__ . '/../../uploads/produk/';

                if (!is_dir($uploadDir) || !is_writable($uploadDir)) {
                    $error = 'Folder upload belum tersedia atau tidak dapat ditulis.';
                } else {
                    $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];
                    $uploadedPath = $uploadDir . $fileName;

                    if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadedPath)) {
                        $newImage = $fileName;
                    } else {
                        $error = 'Foto baru gagal disimpan.';
                        $uploadedPath = null;
                    }
                }
            }
        }
    }

    if ($error === '') {
        try {
            $categoryValue = $categoryId === '' ? null : (int)$categoryId;

            $update = $pdo->prepare("
                UPDATE products
                SET category_id = ?,
                    name = ?,
                    description = ?,
                    price = ?,
                    stock = ?,
                    image = ?,
                    is_active = ?
                WHERE id = ?
            ");

            $update->execute([
                $categoryValue,
                $name,
                $description,
                $price,
                (int)$stock,
                $newImage,
                $isActive,
                $id
            ]);

            // Hapus foto lama hanya setelah database berhasil diperbarui
            if ($uploadedPath && !empty($product['image'])) {
                $oldFile = basename($product['image']);
                $oldPath = __DIR__ . '/../../uploads/produk/' . $oldFile;

                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }

            header("Location: index.php?success=updated");
            exit;

        } catch (PDOException $e) {
            // Hapus foto baru jika proses database gagal
            if ($uploadedPath && is_file($uploadedPath)) {
                unlink($uploadedPath);
            }

            $error = 'Produk gagal diperbarui. Silakan coba kembali.';
        }
    }
}

// Ambil kategori
$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product['name'] = $name;
    $product['category_id'] = $categoryId;
    $product['description'] = $description;
    $product['price'] = $price;
    $product['stock'] = $stock;
    $product['is_active'] = $isActive;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Produk - LABITES</title>
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <style>
        .form-card {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            max-width: 750px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-weight: 600;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 11px;
            border: 1px solid #ddd;
            border-radius: 7px;
            box-sizing: border-box;
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .current-image {
            width: 130px;
            height: 130px;
            object-fit: cover;
            border-radius: 8px;
            display: block;
            margin-bottom: 12px;
        }

        .error-message {
            color: #a12626;
            background: #ffecec;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 15px;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .form-actions button,
        .form-actions a {
            padding: 11px 18px;
            border: 0;
            border-radius: 7px;
            text-decoration: none;
            cursor: pointer;
        }

        .save-button {
            background: #2D371D;
            color: white;
        }

        .cancel-button {
            background: #eee;
            color: #333;
        }
    </style>
</head>
<body>

<div class="dashboard-container">

    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="../../assets/images/logo-labites.png" alt="LABITES" style="max-width:150px;">
        </div>

        <nav class="sidebar-menu">
            <a href="../dashboard.php">Dashboard</a>
            <a href="../kategori/index.php">Kategori</a>
            <a href="index.php" class="active">Produk</a>

            <?php if ($_SESSION['role'] === 'owner'): ?>
                <a href="../pengaturan.php">Pengaturan</a>
            <?php endif; ?>

            <a href="../../logout.php">Logout</a>
        </nav>
    </aside>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <main class="main-content">
        <header class="topbar">
            <button type="button" id="menuToggle" class="menu-toggle">☰</button>
            <h2>Edit Produk</h2>
        </header>

        <section class="content">
            <div class="form-card">

                <?php if ($error): ?>
                    <div class="error-message">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                    <div class="form-group">
                        <label>Nama Produk</label>
                        <input type="text" name="name"
                               value="<?= htmlspecialchars($product['name']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Kategori</label>
                        <select name="category_id">
                            <option value="">Tanpa Kategori</option>

                            <?php foreach ($categories as $category): ?>
                                <option value="<?= $category['id'] ?>"
                                    <?= (string)$product['category_id'] === (string)$category['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($category['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea name="description"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Harga (Rp)</label>
                        <input type="number" name="price" min="1" step="1"
                               value="<?= htmlspecialchars((string)$product['price']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Stok</label>
                        <input type="number" name="stock" min="0" step="1"
                               value="<?= htmlspecialchars((string)$product['stock']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Foto Produk Saat Ini</label>

                        <?php if (!empty($product['image'])): ?>
                            <img class="current-image"
                                 src="../../uploads/produk/<?= rawurlencode(basename($product['image'])) ?>"
                                 alt="Foto produk">
                        <?php else: ?>
                            <p>Produk belum memiliki foto.</p>
                        <?php endif; ?>

                        <label>Ganti Foto Produk (Opsional)</label>
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
                        <small>Format JPG, PNG, atau WEBP. Maksimal 2 MB.</small>
                    </div>

                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="is_active" value="1"
                                <?= (int)$product['is_active'] === 1 ? 'checked' : '' ?>>
                            Produk Aktif
                        </label>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="save-button">Simpan Perubahan</button>
                        <a href="index.php" class="cancel-button">Batal</a>
                    </div>
                </form>
            </div>
        </section>
    </main>
</div>

<script src="../../assets/js/dashboard.js"></script>
</body>
</html>
