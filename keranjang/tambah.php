<?php
session_start();

require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

if (!$productId || $productId < 1) {
    header('Location: ../index.php');
    exit;
}

$stmt = $pdo->prepare(
    "SELECT id, name, stock
     FROM products
     WHERE id = ? AND is_active = 1
     LIMIT 1"
);

$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product || $product['stock'] < 1) {
    header('Location: ../detail-produk.php?id=' . $productId);
    exit;
}

if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

$currentQty = (int) ($_SESSION['keranjang'][$productId] ?? 0);

if ($currentQty < (int) $product['stock']) {
    $_SESSION['keranjang'][$productId] = $currentQty + 1;
}

header('Location: index.php');
exit;
