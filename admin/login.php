<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
if (!empty($_SESSION['admin_id'])) { admin_redirect(); }
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_admin_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $statement = $conn->prepare('SELECT id, nama, username, password FROM admins WHERE username = ? LIMIT 1');
    $statement->bind_param('s', $username);
    $statement->execute();
    $admin = $statement->get_result()->fetch_assoc();
    $statement->close();
    if ($admin && password_verify($password, $admin['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $admin['id'];
        $_SESSION['admin_name'] = $admin['nama'];
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
        admin_redirect();
    }
    $error = 'Username atau password salah.';
}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login Admin · Labites</title><link rel="stylesheet" href="style.css"></head><body class="login-page"><div class="login-card"><a class="admin-brand" href="../index.php"><span>l</span> labites.</a><p class="eyebrow">Private workspace</p><h1>Selamat datang kembali.</h1><p class="muted">Masuk untuk mengelola menu dan pesanan Labites.</p><?php if ($error): ?><div class="alert error"><?= admin_e($error) ?></div><?php endif; ?><form method="post" class="stack"><input type="hidden" name="csrf_token" value="<?= admin_csrf() ?>"><label>Username<input name="username" required autofocus autocomplete="username"></label><label>Password<input type="password" name="password" required autocomplete="current-password"></label><button class="button primary" type="submit">Masuk ke dashboard →</button></form><a class="back-link" href="../index.php">← Kembali ke toko</a></div></body></html>
