<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdminAccess();
require_once __DIR__ . '/../../config/database.php';

// Validasi ID pembayaran dan pesanan
$paymentId = filter_input(INPUT_GET, 'payment_id', FILTER_VALIDATE_INT);
$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);

if (!$paymentId || !$orderId) {
    http_response_code(400);
    exit("Permintaan tidak valid.");
}

try {
    // Pastikan bukti pembayaran milik pesanan yang diminta
    $stmt = $pdo->prepare("
        SELECT proof_file
        FROM payments
        WHERE id = ? AND order_id = ?
        LIMIT 1
    ");
    $stmt->execute([$paymentId, $orderId]);
    $payment = $stmt->fetch();

    if (!$payment || empty($payment['proof_file'])) {
        http_response_code(404);
        exit("Bukti transfer tidak ditemukan.");
    }

    // Ambil nama file saja, bukan jalur dari database
    $fileName = basename($payment['proof_file']);

    $uploadDir = realpath(
        __DIR__ . '/../../uploads/bukti-transfer'
    );

    if ($uploadDir === false) {
        throw new RuntimeException("Folder bukti transfer tidak ditemukan.");
    }

    $filePath = realpath($uploadDir . DIRECTORY_SEPARATOR . $fileName);

    // Pastikan file benar-benar berada di folder bukti transfer
    if (
        $filePath === false ||
        !str_starts_with(
            $filePath,
            $uploadDir . DIRECTORY_SEPARATOR
        ) ||
        !is_file($filePath)
    ) {
        http_response_code(404);
        exit("File bukti transfer tidak tersedia.");
    }

    // Periksa tipe file berdasarkan isi file
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($filePath);

    $allowedTypes = [
        'image/jpeg',
        'image/png',
        'image/webp'
    ];

    if (!in_array($mimeType, $allowedTypes, true)) {
        http_response_code(415);
        exit("Format bukti transfer tidak didukung.");
    }

    // Tampilkan gambar secara aman
    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . filesize($filePath));
    header('Content-Disposition: inline; filename="bukti-transfer"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store, no-cache, must-revalidate');

    readfile($filePath);
    exit;

} catch (Throwable $e) {
    error_log("Lihat bukti transfer LABITES: " . $e->getMessage());

    http_response_code(500);
    exit("Bukti transfer gagal ditampilkan.");
}
