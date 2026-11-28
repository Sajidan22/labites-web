<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdminAccess();
require_once __DIR__ . '/../../config/database.php';

$sql = "
    SELECT
        sm.id,
        sm.user_id,
        p.name AS product_name,
        u.name AS user_name,
        sm.movement_type,
        sm.quantity,
        sm.stock_before,
        sm.stock_after,
        sm.notes,
        sm.created_at
    FROM stock_movements sm
    LEFT JOIN products p ON sm.product_id = p.id
    LEFT JOIN users u ON sm.user_id = u.id
    ORDER BY sm.created_at DESC, sm.id DESC
";

$stmt = $pdo->query($sql);
$movements = $stmt->fetchAll();

function movementLabel(string $type): string
{
    $labels = [
        'in' => 'Tambah Stok',
        'out' => 'Kurangi Stok',
        'adjustment' => 'Penyesuaian',
        'sale' => 'Penjualan',
        'cancel' => 'Pembatalan'
    ];

    return $labels[$type] ?? $type;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Stok | LABITES</title>
    <link rel="stylesheet" href="/labites/assets/css/dashboard.css">
</head>
<body>

<div class="dashboard-layout">

    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

   <main class="main-content">

    <header class="topbar">
        <div class="topbar-left">
            <button type="button" id="menuToggle" class="menu-toggle">
                ☰
            </button>

            <div>
                <h1>Riwayat Stok</h1>
                <p>Riwayat perubahan persediaan produk LABITES</p>
            </div>
        </div>
    </header>

    <section class="content">

            <div class="page-heading">
                <h2>Riwayat Perubahan Stok</h2>
                <p>Catatan seluruh aktivitas perubahan persediaan produk LABITES.</p>
            </div>

            <div class="stock-summary">

                <div class="stock-history-container">
                    <table class="stock-history-table">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Produk</th>
                                <th>Jenis Aktivitas</th>
                                <th>Jumlah</th>
                                <th>Stok Sebelum</th>
                                <th>Stok Sesudah</th>
                                <th>Pengguna</th>
                                <th>Keterangan</th>
                                <th>Waktu</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if (count($movements) > 0): ?>
                                <?php foreach ($movements as $index => $movement): ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>

                                        <td>
                                            <?= htmlspecialchars($movement['product_name'] ?? 'Produk dihapus') ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(movementLabel($movement['movement_type'])) ?>
                                        </td>

                                        <td>
                                            <?= (int) $movement['quantity'] ?>
                                        </td>

                                        <td>
                                            <?= (int) $movement['stock_before'] ?>
                                        </td>

                                        <td>
                                            <?= (int) $movement['stock_after'] ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                            $movement['user_id'] === null
                                            ? 'Sistem' 
                                            : ($movement['user_name'] ?? 'Pengguna tidak tersedia')
                                             ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($movement['notes'] ?? '-') ?>
                                        </td>

                                        <td>
                                            <?= date('d-m-Y H:i', strtotime($movement['created_at'])) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>

                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="history-empty">
                                        Belum ada riwayat perubahan stok.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>

        </section>

    </main>

</div>

<script src="/labites/assets/js/dashboard.js"></script>

</body>
</html>
