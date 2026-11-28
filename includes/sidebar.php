<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$currentFolder = basename(dirname($_SERVER['PHP_SELF']));

function menuActive(string $folder, string $targetFolder): string
{
    return ($folder === $targetFolder) ? 'active' : '';
}
?>

<aside class="sidebar" id="sidebar">

    <?php
$sidebarLogo = '/labites/assets/images/logo_labites%20(2).png';

try {
    if (!isset($pdo)) {
        require_once __DIR__ . '/../config/database.php';
    }

    $stmtLogo = $pdo->prepare("
        SELECT setting_value
        FROM settings
        WHERE setting_key = 'store_logo'
        LIMIT 1
    ");
    $stmtLogo->execute();

    $savedLogo = $stmtLogo->fetchColumn();

    if ($savedLogo) {
        $sidebarLogo = '/labites/' . ltrim($savedLogo, '/');
    }
} catch (PDOException $e) {
    // Gunakan logo bawaan jika pengaturan logo tidak tersedia.
}
?>

<div class="sidebar-header">
    <img src="<?= htmlspecialchars($sidebarLogo) ?>" alt="Logo LABITES">
</div>

    <ul class="sidebar-menu">

        <li>
            <a href="/labites/admin/dashboard.php"
               class="<?= ($currentFolder === 'admin' && $currentPage === 'dashboard.php') ? 'active' : '' ?>">
                ◈ &nbsp; Dashboard
            </a>
        </li>

        <li class="menu-label">Manajemen Toko</li>

        <li>
            <a href="/labites/admin/kategori/index.php"
               class="<?= menuActive($currentFolder, 'kategori') ?>">
                ▧ &nbsp; Kelola Kategori
            </a>
        </li>

        <li>
            <a href="/labites/admin/produk/index.php"
               class="<?= menuActive($currentFolder, 'produk') ?>">
                ▧ &nbsp; Kelola Produk
            </a>
        </li>

        <li>
            <a href="/labites/admin/stok/index.php"
               class="<?= ($currentFolder === 'stok' && $currentPage === 'index.php') ? 'active' : '' ?>">
                ▤ &nbsp; Kelola Stok
            </a>
        </li>

        <li>
            <a href="/labites/admin/stok/riwayat.php"
               class="<?= ($currentFolder === 'stok' && $currentPage === 'riwayat.php') ? 'active' : '' ?>">
                ▤ &nbsp; Riwayat Stok
            </a>
        </li>

        <li>
            <a href="/labites/admin/pesanan/index.php"
               class="<?= menuActive($currentFolder, 'pesanan') ?>">
                ▣ &nbsp; Kelola Pesanan
            </a>
        </li>

        <li>
            <a href="/labites/admin/pembayaran/index.php"
               class="<?= menuActive($currentFolder, 'pembayaran') ?>">
                ◉ &nbsp; Pembayaran
            </a>
        </li>

        <li class="menu-label">Laporan</li>

        <li>
            <a href="/labites/admin/laporan/index.php"
               class="<?= menuActive($currentFolder, 'laporan') ?>">
                ▥ &nbsp; Laporan Penjualan
            </a>
        </li>

        <?php if ($_SESSION['role'] === 'owner'): ?>
            <li class="menu-label">Pengaturan</li>

            <li>
                <a href="/labites/admin/pengaturan.php"
                   class="<?= ($currentFolder === 'admin' && $currentPage === 'pengaturan.php') ? 'active' : '' ?>">
                    ⚙ &nbsp; Pengaturan Toko
                </a>
            </li>
        <?php endif; ?>

    </ul>

</aside>
