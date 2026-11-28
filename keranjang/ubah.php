<?php
session_start();

require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
$action = $_POST['action'] ?? '';

if (!$productId || !in_array($action, ['tambah', 'kurang', 'hapus'], true)) {
    header('Location: index.php');
    exit;
}

if (!isset($_SESSION['keranjang'][$productId])) {
    header('Location: index.php');
    exit;
}

if ($action === 'hapus') {
    unset($_SESSION['keranjang'][$productId]);
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT stock, is_active
    FROM products
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product || !(int)$product['is_active'] || (int)$product['stock'] < 1) {
    unset($_SESSION['keranjang'][$productId]);
    header('Location: index.php');
    exit;
}

$currentQty = (int) $_SESSION['keranjang'][$productId];

if ($action === 'tambah') {
    if ($currentQty < (int)$product['stock']) {
        $_SESSION['keranjang'][$productId] = $currentQty + 1;
    }
}

if ($action === 'kurang') {
    if ($currentQty > 1) {
        $_SESSION['keranjang'][$productId] = $currentQty - 1;
    } else {
        unset($_SESSION['keranjang'][$productId]);
    }
}

header('Location: index.php');
exit;
