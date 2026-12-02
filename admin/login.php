<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
if (!empty($_SESSION['admin_id'])) admin_redirect();
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_admin_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $statement = $conn->prepare('SELECT id, nama, username, password FROM admins WHERE username = ? LIMIT 1');
    $statement->bind_param('s', $username); $statement->execute(); $admin = $statement->get_result()->fetch_assoc(); $statement->close();
    if ($admin && password_verify($password, $admin['password'])) {
        session_regenerate_id(true); $_SESSION['admin_id'] = (int) $admin['id']; $_SESSION['admin_name'] = $admin['nama']; $_SESSION['admin_csrf'] = bin2hex(random_bytes(32)); admin_redirect();
    }
    $error = 'Username atau password salah.';
}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login Admin · Labites</title><link rel="stylesheet" href="style.css"></head><body class="login-page"><div class="login-card"><a class="admin-brand" href="../index.php" aria-label="LABITES"><svg viewBox="0 0 265 68" role="img" aria-label="LABITES — Bite The Joy"><text x="2" y="42" fill="#2A351E" font-family="Georgia, serif" font-weight="900" font-size="42" letter-spacing="2.5">LABITES</text><circle cx="3.5" cy="24" r="4.2" fill="#FAF8F3"/><circle cx="3.5" cy="31" r="4.2" fill="#FAF8F3"/><circle cx="238" cy="14" r="6.5" stroke="#2A351E" stroke-width="1.4"/><text x="234.8" y="17.2" fill="#2A351E" font-family="sans-serif" font-weight="700" font-size="9">R</text><line x1="2" y1="49" x2="230" y2="49" stroke="#2A351E" stroke-width="1.8"/><text x="142" y="62" fill="#2A351E" font-family="Arial, sans-serif" font-weight="500" font-size="9.5" letter-spacing="2.8">BITE THE JOY</text></svg></a><p class="eyebrow">Private workspace</p><h1>Selamat datang kembali.</h1><p class="muted">Masuk untuk mengelola menu dan pesanan Labites.</p><?php if ($error): ?><div class="alert error"><?= admin_e($error) ?></div><?php endif; ?><form method="post" class="stack"><input type="hidden" name="csrf_token" value="<?= admin_csrf() ?>"><label>Username<input name="username" required autofocus autocomplete="username"></label><label>Password<input type="password" name="password" required autocomplete="current-password"></label><button class="button primary" type="submit">Masuk ke dashboard →</button></form><a class="back-link" href="../index.php">← Kembali ke toko</a></div></body></html>
