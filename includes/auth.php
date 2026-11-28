
<?php

// Memulai session jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Memastikan pengguna sudah login
function requireLogin(): void
{
    if (empty($_SESSION['user_id'])) {
        header("Location: /labites/login.php");
        exit;
    }
}

// Membatasi akses khusus Owner
function requireOwner(): void
{
    requireLogin();

    if ($_SESSION['role'] !== 'owner') {
        http_response_code(403);
        exit("Akses ditolak. Fitur ini khusus Owner LABITES.");
    }
}

// Mengizinkan Owner dan Admin
function requireAdminAccess(): void
{
    requireLogin();

    if (!in_array($_SESSION['role'], ['owner', 'admin'], true)) {
        http_response_code(403);
        exit("Akses ditolak.");
    }
}
