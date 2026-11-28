<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdminAccess();
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$orderId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$status = $_POST['order_status'] ?? '';
$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    exit("Permintaan tidak valid. Silakan kembali dan coba lagi.");
}

$allowedStatuses = [
    'new',
    'processing',
    'shipped',
    'completed',
    'cancelled'
];

if (!$orderId || !in_array($status, $allowedStatuses, true)) {
    exit("Data status pesanan tidak valid.");
}

try {
    $pdo->beginTransaction();

    // Ambil dan kunci pesanan agar tidak diproses bersamaan
    $stmt = $pdo->prepare("
        SELECT id, order_status, stock_deducted, payment_status
        FROM orders
        WHERE id = ?
        FOR UPDATE
    ");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
if (!$order) {
    throw new Exception("Pesanan tidak ditemukan.");
}

// Cegah pembatalan pesanan yang sudah lunas
if (
    $status === 'cancelled' &&
    $order['payment_status'] === 'paid'
) {
    throw new Exception(
        "Pesanan yang sudah dibayar harus melalui proses pengembalian dana terlebih dahulu."
    );
}

// Pesanan yang sudah dibatalkan tidak boleh diaktifkan kembali
if ($order['order_status'] === 'cancelled' && $status !== 'cancelled') {
    throw new Exception(
        "Pesanan yang sudah dibatalkan tidak dapat diaktifkan kembali."
    );
}

    // Pesanan yang sudah dibatalkan tidak boleh diaktifkan kembali
    if ($order['order_status'] === 'cancelled' && $status !== 'cancelled') {
        throw new Exception(
            "Pesanan yang sudah dibatalkan tidak dapat diaktifkan kembali."
        );
    }

    // Jika pesanan dibatalkan, kembalikan stok satu kali
    if (
        $status === 'cancelled' &&
        (int)$order['stock_deducted'] === 1
    ) {
        $stmtItems = $pdo->prepare("
            SELECT
              oi.product_id,
              oi.quantity,
              p.stock AS stock_before
            FROM order_items oi
            INNER JOIN products p ON p.id = oi.product_id
            WHERE oi.order_id = ?
            FOR UPDATE
        ");
        $stmtItems->execute([$orderId]);
        $items = $stmtItems->fetchAll();

        $stmtStock = $pdo->prepare("
          UPDATE products
          SET stock = stock + ?
          WHERE id = ?
        ");

        $stmtStockHistory = $pdo->prepare("
            INSERT INTO stock_movements (
              product_id,
              user_id,
              movement_type,
              quantity,
              stock_before,
              stock_after,
              notes
            ) VALUES (?, NULL, 'cancel', ?, ?, ?, ?)
        ");

        foreach ($items as $item) {
            if ($item['product_id'] !== null) {
                $quantity = (int) $item['quantity'];
                $productId = (int) $item['product_id'];
                $stockBefore = (int) $item['stock_before'];
                $stockAfter = $stockBefore + $quantity;

                $stmtStock->execute([
                    $quantity,
                    $productId
                ]);

                if ($stmtStock->rowCount() !== 1) {
                    throw new Exception('Gagal mengembalikan stok produk.');
                }

                $stmtStockHistory->execute([
                    $productId,
                    $quantity,
                    $stockBefore,
                    $stockAfter,
                    'Pengembalian stok otomatis karena pesanan dibatalkan'
                    ]);

            }
        }

        // Tandai bahwa stok sudah dikembalikan
        $stmt = $pdo->prepare("
            UPDATE orders
            SET order_status = 'cancelled',
                stock_deducted = 0
            WHERE id = ?
        ");
        $stmt->execute([$orderId]);

    } else {
        // Perbarui status biasa
        $stmt = $pdo->prepare("
            UPDATE orders
            SET order_status = ?
            WHERE id = ?
        ");
        $stmt->execute([$status, $orderId]);
    }

    $pdo->commit();

    header("Location: detail.php?id=" . $orderId . "&updated=1");
    exit;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("Update status pesanan: " . $e->getMessage());

    exit(
        "Status pesanan gagal diperbarui. " .
        "Silakan kembali dan periksa data pesanan."
    );
}
