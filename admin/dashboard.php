
<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdminAccess();

$nama = htmlspecialchars($_SESSION['name']);
$username = htmlspecialchars($_SESSION['username']);
$role = htmlspecialchars($_SESSION['role']);
$inisial = strtoupper(substr($_SESSION['name'], 0, 1));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard LABITES</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>

<div class="dashboard-container">

    <!-- Sidebar -->
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <!-- Overlay untuk tampilan mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Konten utama -->
    <main class="main-content">

        <header class="topbar">

            <div class="topbar-left">
                <button class="menu-toggle" id="menuToggle"
                        type="button" aria-label="Buka menu">
                    ☰
                </button>

                <div>
                    <h1>Dashboard</h1>
                    <p>Ringkasan aktivitas toko LABITES</p>
                </div>
            </div>

            <div class="user-profile">
                <div class="user-avatar">
                    <?= htmlspecialchars($inisial) ?>
                </div>

                <div>
                    <strong><?= $nama ?></strong>
                    <small><?= ucfirst($role) ?></small>
                </div>
            </div>

        </header>

        <!-- Sambutan -->
        <section class="welcome-card">
            <h2>Selamat datang, <?= $nama ?>!</h2>

            <p>
                Selamat datang di halaman pengelolaan LABITES.
                Kelola aktivitas toko kue kering dan hampers
                dengan lebih mudah melalui dashboard ini.
            </p>
        </section>

        <!-- Statistik -->
        <section class="stats-grid">

            <div class="stat-card">
                <span>Total Produk</span>
                <h3>—</h3>
                <p>Data akan ditampilkan setelah fitur produk dibuat.</p>
            </div>

            <div class="stat-card">
                <span>Total Pesanan</span>
                <h3>—</h3>
                <p>Data akan ditampilkan setelah fitur pesanan dibuat.</p>
            </div>

            <div class="stat-card">
                <span>Total Penjualan</span>
                <h3>—</h3>
                <p>Data akan ditampilkan setelah transaksi tercatat.</p>
            </div>

        </section>

        <!-- Informasi aktivitas -->
        <section class="content-panel">
            <h3>Aktivitas Toko</h3>

            <p>
                Informasi pesanan, pembayaran, dan aktivitas penjualan
                akan ditampilkan di bagian ini setelah fitur terkait
                selesai dikembangkan.
            </p>
        </section>

        <!-- Informasi akun -->
        <section class="content-panel">
            <h3>Informasi Akun</h3>

            <p>Nama pengguna: <strong><?= $nama ?></strong></p>
            <p>Username: <strong><?= $username ?></strong></p>
            <p>Hak akses: <strong><?= $role ?></strong></p>

            <a href="../logout.php" class="btn-logout">
                Logout
            </a>
        </section>

    </main>

</div>

<script src="../assets/js/dashboard.js"></script>

</body>
</html>
