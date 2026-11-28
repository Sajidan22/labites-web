<?php
require_once __DIR__ . '/../includes/auth.php';
requireOwner();
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CSRF token
if (empty($_SESSION['csrf_settings'])) {
    $_SESSION['csrf_settings'] = bin2hex(random_bytes(32));
}

// Mengambil seluruh pengaturan toko
$stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
$settingsRows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$store = [
    'store_name' => $settingsRows['store_name'] ?? 'LABITES',
    'store_description' => $settingsRows['store_description'] ?? '',
    'store_address' => $settingsRows['store_address'] ?? '',
    'store_whatsapp' => $settingsRows['store_whatsapp'] ?? '',
    'store_email' => $settingsRows['store_email'] ?? '',
    'store_logo' => $settingsRows['store_logo'] ?? ''
];

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_settings'], $token)) {
        $error = 'Permintaan tidak valid. Silakan muat ulang halaman.';
    } else {
        $store['store_name'] = trim($_POST['store_name'] ?? '');
        $store['store_description'] = trim($_POST['store_description'] ?? '');
        $store['store_address'] = trim($_POST['store_address'] ?? '');
        $store['store_whatsapp'] = trim($_POST['store_whatsapp'] ?? '');
        $store['store_email'] = trim($_POST['store_email'] ?? '');

        if ($store['store_name'] === '') {
            $error = 'Nama toko wajib diisi.';
        } elseif (
            $store['store_email'] !== '' &&
            !filter_var($store['store_email'], FILTER_VALIDATE_EMAIL)
        ) {
            $error = 'Format email tidak valid.';
        } else {
            $newLogo = null;

            // Proses upload logo
            if (
                isset($_FILES['store_logo']) &&
                $_FILES['store_logo']['error'] !== UPLOAD_ERR_NO_FILE
            ) {
                $file = $_FILES['store_logo'];

                if ($file['error'] !== UPLOAD_ERR_OK) {
                    $error = 'Upload logo gagal. Silakan coba kembali.';
                } elseif ($file['size'] > 2 * 1024 * 1024) {
                    $error = 'Ukuran logo maksimal 2 MB.';
                } else {
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($file['tmp_name']);

                    $allowed = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp'
                    ];

                    if (!isset($allowed[$mime]) || getimagesize($file['tmp_name']) === false) {
                        $error = 'Logo harus berupa gambar JPG, PNG, atau WEBP.';
                    } else {
                        $uploadDir = __DIR__ . '/../assets/uploads/';

                        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
                            $error = 'Folder upload tidak dapat dibuat.';
                        } else {
                            $filename = 'logo-toko-' . bin2hex(random_bytes(12))
                                . '.' . $allowed[$mime];

                            if (move_uploaded_file(
                                $file['tmp_name'],
                                $uploadDir . $filename
                            )) {
                                $newLogo = 'assets/uploads/' . $filename;
                            } else {
                                $error = 'Logo gagal disimpan.';
                            }
                        }
                    }
                }
            }

            if ($error === '') {
                try {
                    $pdo->beginTransaction();

                    if ($newLogo !== null) {
                        $store['store_logo'] = $newLogo;
                    }

                    $save = $pdo->prepare("
                        INSERT INTO settings (setting_key, setting_value)
                        VALUES (?, ?)
                        ON DUPLICATE KEY UPDATE
                            setting_value = VALUES(setting_value)
                    ");

                    foreach ($store as $key => $value) {
                        $save->execute([$key, $value]);
                    }

                    $pdo->commit();

                    // Hapus logo lama setelah penyimpanan berhasil
                    if (
                        $newLogo !== null &&
                        !empty($settingsRows['store_logo']) &&
                        strpos($settingsRows['store_logo'], 'assets/uploads/') === 0
                    ) {
                        $oldLogo = realpath(
                            __DIR__ . '/../' . $settingsRows['store_logo']
                        );

                        $uploadReal = realpath(__DIR__ . '/../assets/uploads');

                        if (
                            $oldLogo &&
                            $uploadReal &&
                            strpos($oldLogo, $uploadReal . DIRECTORY_SEPARATOR) === 0 &&
                            is_file($oldLogo)
                        ) {
                            unlink($oldLogo);
                        }
                    }

                    $success = 'Pengaturan toko berhasil disimpan.';
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }

                    if ($newLogo !== null) {
                        $newLogoPath = __DIR__ . '/../' . $newLogo;
                        if (is_file($newLogoPath)) {
                            unlink($newLogoPath);
                        }
                    }

                    $error = 'Terjadi kesalahan saat menyimpan pengaturan toko.';
                }
            }
        }
    }
}

$logoUrl = !empty($store['store_logo'])
    ? '/' . ltrim($store['store_logo'], '/')
    : '/labites/assets/images/logo_labites%20(2).png';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pengaturan Toko - LABITES</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">

    <style>
        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .topbar .menu-toggle {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            width: 43px;
            height: 43px;
            background: white;
            color: #2D371D;
            border: none;
            border-radius: 10px;
            font-size: 22px;
            cursor: pointer;
        }

        .settings-card {
            background: white;
            border: 1px solid #E9E9DF;
            border-radius: 14px;
            padding: 25px;
            margin-bottom: 22px;
        }

        .settings-card h2 {
            color: #2D371D;
            font-size: 19px;
            margin-bottom: 8px;
        }

        .settings-card > p {
            color: #85897D;
            font-size: 13px;
            margin-bottom: 22px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            color: #55594D;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #E0E1D7;
            border-radius: 8px;
            font-size: 13px;
            font-family: inherit;
            box-sizing: border-box;
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #2D371D;
        }

        .logo-preview {
            width: 180px;
            height: 130px;
            border: 1px dashed #D5D8C8;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 12px;
            margin-bottom: 12px;
            background: #F7F6EE;
        }

        .logo-preview img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .logo-preview.empty {
            color: #85897D;
            font-size: 12px;
        }

        .form-group input[type="file"] {
            padding: 9px;
        }

        .form-hint {
            color: #85897D;
            font-size: 11px;
            margin-top: 7px;
        }

        .btn-save {
            background: #2D371D;
            color: white;
            padding: 12px 22px;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-save:hover {
            background: #414F2B;
        }

        .alert {
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .alert-success {
            background: #E8F3E5;
            color: #286B35;
        }

        .alert-error {
            background: #FCE8E5;
            color: #B42318;
        }

        @media (max-width: 600px) {
            .settings-card {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<div class="dashboard-container">

    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <main class="main-content">

        <header class="topbar">

            <div class="topbar-left">
                <button type="button" id="menuToggle" class="menu-toggle">
                    ☰
                </button>

                <div>
                    <h1>Pengaturan Toko</h1>
                    <p>Kelola informasi dan identitas toko LABITES</p>
                </div>
            </div>

            <div class="user-profile">
                <div class="user-avatar">
                    <?= strtoupper(substr($_SESSION['name'] ?? 'O', 0, 1)) ?>
                </div>

                <div>
                    <strong>
                        <?= htmlspecialchars($_SESSION['name'] ?? 'Owner') ?>
                    </strong>
                    <small>Owner</small>
                </div>
            </div>

        </header>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <section class="settings-card">

            <h2>Informasi Toko</h2>
            <p>Perbarui identitas dan informasi resmi toko LABITES.</p>

            <form method="POST" enctype="multipart/form-data">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_settings']) ?>"
                >

                <div class="form-group">
                    <label for="store_name">Nama Toko</label>
                    <input
                        type="text"
                        id="store_name"
                        name="store_name"
                        value="<?= htmlspecialchars($store['store_name']) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="store_description">Deskripsi Toko</label>
                    <textarea
                        id="store_description"
                        name="store_description"
                    ><?= htmlspecialchars($store['store_description']) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="store_address">Alamat Toko</label>
                    <textarea
                        id="store_address"
                        name="store_address"
                    ><?= htmlspecialchars($store['store_address']) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="store_whatsapp">Nomor WhatsApp</label>
                    <input
                        type="text"
                        id="store_whatsapp"
                        name="store_whatsapp"
                        value="<?= htmlspecialchars($store['store_whatsapp']) ?>"
                        placeholder="Contoh: 081234567890"
                    >
                </div>

                <div class="form-group">
                    <label for="store_email">Email Toko</label>
                    <input
                        type="email"
                        id="store_email"
                        name="store_email"
                        value="<?= htmlspecialchars($store['store_email']) ?>"
                        placeholder="Contoh: labites@email.com"
                    >
                </div>

                <div class="form-group">
                    <label>Logo Toko</label>

                    <div class="logo-preview">
                        <img
                            id="logoPreview"
                            src="<?= htmlspecialchars($logoUrl) ?>"
                            alt="Logo LABITES"
                        >
                    </div>

                    <input
                        type="file"
                        id="store_logo"
                        name="store_logo"
                        accept="image/png,image/jpeg,image/webp"
                    >

                    <p class="form-hint">
                        Format JPG, PNG, atau WEBP. Maksimal 2 MB.
                    </p>
                </div>

                <button type="submit" class="btn-save">
                    Simpan Pengaturan
                </button>

            </form>

        </section>

    </main>

</div>

<script src="../assets/js/dashboard.js"></script>

<script>
document.getElementById('store_logo').addEventListener('change', function () {
    const file = this.files[0];

    if (!file) {
        return;
    }

    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

    if (!allowedTypes.includes(file.type) || file.size > 2 * 1024 * 1024) {
        alert('Pilih gambar JPG, PNG, atau WEBP dengan ukuran maksimal 2 MB.');
        this.value = '';
        return;
    }

    const reader = new FileReader();

    reader.onload = function (event) {
        document.getElementById('logoPreview').src = event.target.result;
    };

    reader.readAsDataURL(file);
});
</script>

</body>
</html>
