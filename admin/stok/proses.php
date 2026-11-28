<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdminAccess();
require_once __DIR__ . '/../../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Hanya menerima request POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Validasi CSRF
if (
    empty($_POST['csrf_token']) ||
    empty($_SESSION['csrf_stock']) ||
    !hash_equals($_SESSION['csrf_stock'], $_POST['csrf_token'])
) {
    exit('Permintaan tidak valid. Silakan muat ulang halaman.');
}

$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
$movementType = $_POST['movement_type'] ?? '';
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
$notes = trim($_POST['notes'] ?? '');
$userId = (int) $_SESSION['user_id'];

$allowedTypes = ['in', 'out', 'adjustment'];

if (
    !$productId ||
    $quantity === false ||
    $quantity < 0 ||
    ($movementType !== 'adjustment' && $quantity < 1)
) {
    exit('Data produk atau jumlah stok tidak valid.');
}

if (!in_array($movementType, $allowedTypes, true)) {
    exit('Jenis perubahan stok tidak valid.');
}

if ($movementType === 'adjustment' && $quantity < 0) {
    exit('Jumlah stok penyesuaian tidak valid.');
}

try {
    $pdo->beginTransaction();

    // Ambil dan kunci data produk
    $stmt = $pdo->prepare("
        SELECT id, name, stock
        FROM products
        WHERE id = ?
        FOR UPDATE
    ");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if (!$product) {
        throw new Exception('Produk tidak ditemukan.');
    }

    $stockBefore = (int) $product['stock'];

    // Tentukan stok baru
    if ($movementType === 'in') {
        $stockAfter = $stockBefore + $quantity;
        $movementQuantity = $quantity;

    } elseif ($movementType === 'out') {
        if ($quantity > $stockBefore) {
            throw new Exception('Jumlah pengurangan melebihi stok tersedia.');
        }

        $stockAfter = $stockBefore - $quantity;
        $movementQuantity = $quantity;

    } else {
        // adjustment: quantity adalah jumlah stok akhir
        $stockAfter = $quantity;
        $movementQuantity = abs($stockAfter - $stockBefore);
    }

    // Perbarui stok produk
    $stmt = $pdo->prepare("
        UPDATE products
        SET stock = ?
        WHERE id = ?
    ");
    $stmt->execute([$stockAfter, $productId]);

    // Catat riwayat perubahan stok
    $stmt = $pdo->prepare("
        INSERT INTO stock_movements (
            product_id,
            user_id,
            movement_type,
            quantity,
            stock_before,
            stock_after,
            notes
        ) VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $productId,
        $userId,
        $movementType,
        $movementQuantity,
        $stockBefore,
        $stockAfter,
        $notes !== '' ? $notes : null
    ]);

    $pdo->commit();

    unset($_SESSION['csrf_stock']);

    header('Location: index.php?status=success');
    exit;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Perubahan stok LABITES: ' . $e->getMessage());

    $_SESSION['stock_error'] = $e->getMessage();

    header('Location: index.php?status=error');
    exit;
}
