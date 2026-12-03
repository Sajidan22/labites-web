<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_csrf'])) {
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
}

function admin_e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function admin_csrf(): string
{
    return admin_e((string) $_SESSION['admin_csrf']);
}

function require_admin(): void
{
    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}

function verify_admin_csrf(): void
{
    if (!hash_equals((string) $_SESSION['admin_csrf'], (string) ($_POST['csrf_token'] ?? ''))) {
        http_response_code(419);
        exit('Sesi formulir kedaluwarsa. Silakan muat ulang halaman.');
    }
}

function admin_flash(string $type, string $message): void
{
    $_SESSION['admin_flash'] = ['type' => $type, 'message' => $message];
}

function admin_redirect(string $url = 'index.php'): never
{
    header('Location: ' . $url);
    exit;
}

function admin_money(float|int|string $value): string
{
    return 'Rp ' . number_format((float) $value, 0, ',', '.');
}

function admin_categories(mysqli $conn, bool $activeOnly = false): array
{
    $sql = 'SELECT id, nama, slug, deskripsi, aktif FROM categories';
    if ($activeOnly) $sql .= ' WHERE aktif = 1';
    $sql .= ' ORDER BY nama ASC';
    return $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
}

function save_product_image(array $file, ?string $oldFile = null): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $oldFile;
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 3 * 1024 * 1024) {
        throw new RuntimeException('Gambar wajib valid dan berukuran maksimal 3 MB.');
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Format gambar harus JPG, PNG, atau WEBP.');
    }
    $directory = __DIR__ . '/../assets/images';
    if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
        throw new RuntimeException('Folder upload tidak dapat dibuat.');
    }
    $filename = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
        throw new RuntimeException('Gambar gagal disimpan.');
    }
    if ($oldFile && is_file($directory . '/' . basename($oldFile))) {
        unlink($directory . '/' . basename($oldFile));
    }
    return $filename;
}

function remove_product_image(?string $filename): void
{
    if ($filename && is_file(__DIR__ . '/../assets/images/' . basename($filename))) {
        unlink(__DIR__ . '/../assets/images/' . basename($filename));
    }
}

function save_payment_qr(array $file, ?string $oldFile = null): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return $oldFile;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 5 * 1024 * 1024) throw new RuntimeException('QRIS harus berupa gambar maksimal 5 MB.');
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) throw new RuntimeException('Format QRIS harus JPG, PNG, atau WEBP.');
    $directory = __DIR__ . '/../assets/images';
    if (!is_dir($directory) && !mkdir($directory, 0755, true)) throw new RuntimeException('Folder upload tidak dapat dibuat.');
    $filename = 'qris-' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) throw new RuntimeException('QRIS gagal disimpan.');
    if ($oldFile && is_file($directory . '/' . basename($oldFile))) unlink($directory . '/' . basename($oldFile));
    return $filename;
}

function save_storefront_image(array $file, ?string $oldFile = null): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return $oldFile;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Gambar hero harus valid dan berukuran maksimal 5 MB.');
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Format gambar hero harus JPG, PNG, atau WEBP.');
    }
    $directory = __DIR__ . '/../assets/images/storefront';
    if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
        throw new RuntimeException('Folder gambar storefront tidak dapat dibuat.');
    }
    $filename = 'hero-' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
        throw new RuntimeException('Gambar hero gagal disimpan.');
    }
    if ($oldFile && is_file($directory . '/' . basename($oldFile))) unlink($directory . '/' . basename($oldFile));
    return $filename;
}
