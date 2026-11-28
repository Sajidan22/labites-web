<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdminAccess();
require_once __DIR__ . '/../../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    exit('Permintaan tidak valid. Silakan kembali dan coba lagi.');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: index.php?error=invalid");
    exit;
}

$stmt = $pdo->prepare("SELECT id, image FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    header("Location: index.php?error=notfound");
    exit;
}

// Cek apakah produk sudah digunakan dalam transaksi
$check = $pdo->prepare("SELECT COUNT(*) FROM order_items WHERE product_id = ?");
$check->execute([$id]);

if ((int)$check->fetchColumn() > 0) {
    header("Location: index.php?error=used");
    exit;
}

try {
    $delete = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $delete->execute([$id]);

    // Hapus foto setelah data produk berhasil dihapus
    if (!empty($product['image'])) {
        $fileName = basename($product['image']);
        $imagePath = __DIR__ . '/../../uploads/produk/' . $fileName;

        if (is_file($imagePath)) {
            unlink($imagePath);
        }
    }

    header("Location: index.php?success=deleted");
    exit;

} catch (PDOException $e) {
    header("Location: index.php?error=failed");
    exit;
}
