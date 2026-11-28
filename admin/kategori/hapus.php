<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdminAccess();

require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: index.php");
    exit;
}

// Periksa apakah kategori masih digunakan oleh produk
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM products WHERE category_id = ?"
);
$stmt->execute([$id]);

if ((int) $stmt->fetchColumn() > 0) {
    header("Location: index.php?error=category_used");
    exit;
}

// Hapus kategori
$delete = $pdo->prepare(
    "DELETE FROM categories WHERE id = ?"
);
$delete->execute([$id]);

header("Location: index.php?success=deleted");
exit;
