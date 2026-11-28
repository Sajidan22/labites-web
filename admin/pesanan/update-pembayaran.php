<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdminAccess();
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
$paymentId = filter_input(INPUT_POST, 'payment_id', FILTER_VALIDATE_INT);
$action = $_POST['action'] ?? '';
$rejectionNote = trim($_POST['rejection_note'] ?? '');
$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    exit("Permintaan tidak valid. Silakan kembali dan coba lagi.");
}

if (!$orderId || !$paymentId) {
    exit("Data pembayaran tidak valid.");
}

if (!in_array($action, ['verify', 'reject'], true)) {
    exit("Tindakan pembayaran tidak valid.");
}

if ($action === 'reject') {
    if ($rejectionNote === '') {
        exit("Alasan penolakan wajib diisi.");
    }

    if (mb_strlen($rejectionNote) > 500) {
        exit("Alasan penolakan maksimal 500 karakter.");
    }
}

try {
    $pdo->beginTransaction();

    // Kunci pesanan terlebih dahulu
    $stmt = $pdo->prepare("
        SELECT id, payment_status, order_status
        FROM orders
        WHERE id = ?
        FOR UPDATE
    ");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        throw new RuntimeException("Pesanan tidak ditemukan.");
    }

    if (
        $order['order_status'] === 'cancelled' ||
        $order['payment_status'] === 'paid'
    ) {
        throw new RuntimeException(
            "Pesanan sudah dibatalkan atau sudah dibayar."
        );
    }

    // Ambil dan kunci data pembayaran
    $stmt = $pdo->prepare("
        SELECT id, order_id, proof_file,
               verification_status, payment_status
        FROM payments
        WHERE id = ? AND order_id = ?
        FOR UPDATE
    ");
    $stmt->execute([$paymentId, $orderId]);
    $payment = $stmt->fetch();

    if (!$payment) {
        throw new RuntimeException("Data pembayaran tidak ditemukan.");
    }

    if ($action === 'verify') {

        // Bukti transfer wajib tersedia
        if (
            empty($payment['proof_file']) ||
            $payment['verification_status'] !== 'waiting'
        ) {
            throw new RuntimeException(
                "Pembayaran belum memiliki bukti transfer yang menunggu verifikasi."
            );
        }

        $stmt = $pdo->prepare("
            UPDATE payments
            SET payment_status = 'paid',
                verification_status = 'verified',
                rejection_note = NULL,
                paid_at = NOW(),
                verified_by = ?,
                verified_at = NOW()
            WHERE id = ? AND order_id = ?
        ");

        $stmt->execute([
            $_SESSION['user_id'],
            $paymentId,
            $orderId
        ]);

        $stmt = $pdo->prepare("
            UPDATE orders
            SET payment_status = 'paid'
            WHERE id = ?
        ");
        $stmt->execute([$orderId]);

    } else {

        // Penolakan hanya untuk bukti yang sedang menunggu
        if (
            $payment['verification_status'] !== 'waiting' ||
            empty($payment['proof_file'])
        ) {
            throw new RuntimeException(
                "Tidak ada bukti transfer yang menunggu penolakan."
            );
        }

        $stmt = $pdo->prepare("
            UPDATE payments
            SET payment_status = 'pending',
                verification_status = 'rejected',
                rejection_note = ?,
                paid_at = NULL,
                verified_by = ?,
                verified_at = NOW()
            WHERE id = ? AND order_id = ?
        ");

        $stmt->execute([
            $rejectionNote,
            $_SESSION['user_id'],
            $paymentId,
            $orderId
        ]);

        $stmt = $pdo->prepare("
            UPDATE orders
            SET payment_status = 'pending'
            WHERE id = ?
        ");
        $stmt->execute([$orderId]);
    }

    $pdo->commit();

    header(
        "Location: detail.php?id=" . $orderId . "&payment_updated=1"
    );
    exit;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("Verifikasi pembayaran LABITES: " . $e->getMessage());

    http_response_code(400);
    exit(
        "Verifikasi pembayaran gagal. " .
        "Silakan periksa status dan bukti pembayaran."
    );
}
