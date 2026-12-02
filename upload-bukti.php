<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/config/database.php';
function upload_e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8'); }
$code = trim((string) ($_POST['kode_pesanan'] ?? ''));
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $code === '') { header('Location: index.php'); exit; }
$statement = $conn->prepare('SELECT id FROM orders WHERE kode_pesanan=? LIMIT 1'); $statement->bind_param('s', $code); $statement->execute(); $order = $statement->get_result()->fetch_assoc(); $statement->close();
$error = null;
if (!$order) $error = 'Pesanan tidak ditemukan.';
$file = $_FILES['bukti_pembayaran'] ?? null;
if (!$error && (!$file || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024)) $error = 'File wajib berupa gambar dan berukuran maksimal 5 MB.';
if (!$error) {
    $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp']; $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) $error = 'Format bukti harus JPG, JPEG, PNG, atau WEBP.';
}
if (!$error) {
    $directory = __DIR__ . '/assets/images/payment-proofs'; if (!is_dir($directory)) mkdir($directory, 0755, true);
    $filename = 'proof-' . bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) $error = 'Bukti pembayaran gagal disimpan.';
    else { $update = $conn->prepare("UPDATE orders SET bukti_pembayaran=?, status_pembayaran='menunggu_verifikasi' WHERE id=?"); $update->bind_param('si',$filename,$order['id']); $update->execute(); $update->close(); }
}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Upload Bukti · LABITES</title><link rel="stylesheet" href="referensi/payment.css"></head><body><main class="payment-page"><a class="payment-brand" href="index.php">LABITES <small>BITE THE JOY</small></a><section class="payment-card"><h1><?= $error ? 'Upload belum berhasil' : 'Bukti pembayaran diterima' ?></h1><p class="notice <?= $error ? '' : 'success' ?>"><?= upload_e($error ?: 'Bukti pembayaran tersimpan dan menunggu verifikasi admin.') ?></p><a class="button" href="payment.php?code=<?= rawurlencode($code) ?>">Kembali ke pembayaran</a></section></main></body></html>
