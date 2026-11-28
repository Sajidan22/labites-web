
<?php

// Memulai session
session_start();

// Menghapus seluruh data session
$_SESSION = [];

// Menghapus session
session_destroy();

// Mengarahkan pengguna kembali ke halaman login
header("Location: login.php");
exit;

