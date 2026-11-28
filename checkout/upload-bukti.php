<?php
session_start();

require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

$token = $_POST['token'] ?? '';
$csrfToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    !preg_match('/^[a-f0-9]{64}$/', $token)
) {
    exit("Link pembayaran tidak valid.");
}

if (
    empty($_SESSION['csrf_upload']) ||
    !is_string($csrfToken) ||
    !hash_equals($_SESSION['csrf_upload'], $csrfToken)
) {
    exit("Permintaan tidak valid. Silakan muat ulang halaman.");
}

if (
    !isset($_FILES['bukti_transfer']) ||
    $_FILES['bukti_transfer']['error'] !== UPLOAD_ERR_OK
) {
    exit("Bukti transfer gagal diunggah. Silakan coba kembali.");
}

$file = $_FILES['bukti_transfer'];

if ($file['size'] > 5 * 1024 * 1024) {
    exit("Ukuran file maksimal 5 MB.");
}

if (!is_uploaded_file($file['tmp_name'])) {
    exit("File unggahan tidak valid.");
}

// Periksa tipe file berdasarkan isi sebenarnya
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($file['tmp_name']);

$allowedTypes = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp'
];

if (!isset($allowedTypes[$mimeType])) {
    exit("Format file harus JPG, PNG, atau WebP.");
}

$uploadDir = realpath(__DIR__ . '/../uploads/bukti-transfer');

if ($uploadDir === false || !is_writable($uploadDir)) {
    exit("Folder penyimpanan bukti transfer tidak tersedia.");
}

$newFileName = bin2hex(random_bytes(24)) . '.' . $allowedTypes[$mimeType];
$destination = $uploadDir . DIRECTORY_SEPARATOR . $newFileName;

if (!move_uploaded_file($file['tmp_name'], $destination)) {
    exit("Bukti transfer gagal disimpan.");
}

try {
    $pdo->beginTransaction();

    // Kunci pesanan agar tidak diproses bersamaan
    $stmt = $pdo->prepare("
        SELECT id, payment_status, order_status
        FROM orders
        WHERE access_token = ?
        FOR UPDATE
    ");
    $stmt->execute([$token]);
    $order = $stmt->fetch();

    if (!$order) {
        throw new RuntimeException("Pesanan tidak ditemukan.");
    }

    if (
        $order['order_status'] === 'cancelled' ||
        $order['payment_status'] === 'paid'
    ) {
        throw new RuntimeException(
            "Pesanan sudah dibatalkan atau pembayarannya sudah lunas."
        );
    }

    // Ambil catatan pembayaran
    $stmt = $pdo->prepare("
        SELECT id, proof_file, verification_status
        FROM payments
        WHERE order_id = ?
        ORDER BY created_at DESC, id DESC
        LIMIT 1
        FOR UPDATE
    ");
    $stmt->execute([$order['id']]);
    $payment = $stmt->fetch();

    if (!$payment) {
        throw new RuntimeException("Catatan pembayaran tidak ditemukan.");
    }

    if ($payment['verification_status'] === 'waiting') {
        throw new RuntimeException(
            "Bukti transfer sedang menunggu verifikasi Admin."
        );
    }

    if ($payment['verification_status'] === 'verified') {
        throw new RuntimeException(
            "Pembayaran sudah diverifikasi."
        );
    }

    // Simpan bukti dan ubah status verifikasi
    $stmt = $pdo->prepare("
        UPDATE payments
        SET proof_file = ?,
            verification_status = 'waiting',
            payment_status = 'pending',
            rejection_note = NULL
        WHERE id = ?
    ");

    $stmt->execute([$newFileName, $payment['id']]);

    $pdo->commit();

    // Hapus bukti lama setelah transaksi berhasil
    if (!empty($payment['proof_file'])) {
        $oldFile = basename($payment['proof_file']);
        $oldPath = $uploadDir . DIRECTORY_SEPARATOR . $oldFile;

        if (is_file($oldPath)) {
            unlink($oldPath);
        }
    }

    unset($_SESSION['csrf_upload']);

    header(
        'Location: pembayaran.php?token=' . urlencode($token) . '&uploaded=1'
    );
    exit;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Hapus file baru jika proses database gagal
    if (is_file($destination)) {
        unlink($destination);
    }

    error_log("Upload bukti transfer LABITES: " . $e->getMessage());

    http_response_code(400);
    exit(
        "Bukti transfer gagal diproses. " .
        "Silakan periksa status pesanan dan coba kembali."
    );
}
