<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_admin();

$pageTitle = 'Laporan Penjualan';
$activePage = 'reports';

function report_query(mysqli $conn, string $sql, string $types, array $params): array
{
    $statement = $conn->prepare($sql);
    if ($types !== '') {
        $bindings = [$types];
        foreach ($params as $index => $value) $bindings[] = &$params[$index];
        call_user_func_array([$statement, 'bind_param'], $bindings);
    }
    $statement->execute();
    $rows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    $statement->close();
    return $rows;
}

function report_date(string $value, string $fallback): string
{
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value ? $value : $fallback;
}

$today = date('Y-m-d');
$monthStart = date('Y-m-01');
$startDate = report_date((string) ($_GET['start_date'] ?? $monthStart), $monthStart);
$endDate = report_date((string) ($_GET['end_date'] ?? $today), $today);
if ($startDate > $endDate) [$startDate, $endDate] = [$endDate, $startDate];
$typeFilter = (string) ($_GET['tipe'] ?? 'all');
if (!in_array($typeFilter, ['all', 'customer', 'reseller'], true)) $typeFilter = 'all';
$endExclusive = (new DateTime($endDate))->modify('+1 day')->format('Y-m-d');

$where = "o.status_pembayaran = ? AND o.status_pesanan <> 'dibatalkan' AND o.tanggal_pesan >= ? AND o.tanggal_pesan < ?";
$types = 'sss';
$params = ['terverifikasi', $startDate, $endExclusive];
if ($typeFilter !== 'all') { $where .= ' AND o.tipe_pesanan = ?'; $types .= 's'; $params[] = $typeFilter; }

$summaryRows = report_query($conn, "SELECT COUNT(*) AS order_count, COALESCE(SUM(o.total_harga), 0) AS revenue FROM orders o WHERE {$where}", $types, $params);
$itemRows = report_query($conn, "SELECT COALESCE(SUM(CAST(oi.qty AS UNSIGNED)), 0) AS item_count FROM order_items oi INNER JOIN orders o ON o.id = oi.order_id WHERE {$where}", $types, $params);
$breakdownRows = report_query($conn, "SELECT o.tipe_pesanan, COUNT(*) AS order_count, COALESCE(SUM(o.total_harga), 0) AS revenue FROM orders o WHERE {$where} GROUP BY o.tipe_pesanan ORDER BY o.tipe_pesanan", $types, $params);
$bestSellers = report_query($conn, "SELECT p.nama, COALESCE(c.nama, 'Tanpa kategori') AS kategori, SUM(oi.qty) AS qty_sold, COALESCE(SUM(oi.qty * oi.harga_satuan), 0) AS revenue FROM order_items oi JOIN orders o ON o.id = oi.order_id JOIN products p ON p.id = oi.product_id LEFT JOIN categories c ON c.id = p.category_id WHERE {$where} GROUP BY p.id, p.nama, c.nama ORDER BY qty_sold DESC, revenue DESC, p.nama ASC LIMIT 10", $types, $params);

$summary = $summaryRows[0] ?? ['order_count' => 0, 'revenue' => 0];
$itemCount = (int) ($itemRows[0]['item_count'] ?? 0);
$maxQty = 0;
foreach ($bestSellers as $product) $maxQty = max($maxQty, (int) $product['qty_sold']);
$breakdown = ['customer' => ['order_count' => 0, 'revenue' => 0], 'reseller' => ['order_count' => 0, 'revenue' => 0]];
foreach ($breakdownRows as $row) if (isset($breakdown[$row['tipe_pesanan']])) $breakdown[$row['tipe_pesanan']] = $row;

$reportsPrintCss = <<<'CSS'
@media print {
  @page { size: A4; margin: 16mm 14mm; }
  html, body { margin: 0 !important; padding: 0 !important; width: 100% !important; max-width: 100% !important; background: #ffffff !important; color: #111827 !important; }
  .sidebar, .admin-top, .admin-user, nav, header, .report-filters, .print-hide, .alert, .button, .logout, .store-link, .print-only, .report-meta { display: none !important; }
  .admin-main { margin: 0 !important; margin-left: 0 !important; padding: 0 !important; padding-left: 0 !important; width: 100% !important; max-width: 100% !important; background: #ffffff !important; color: #111827 !important; box-shadow: none !important; }
  .print-report-header { display: block !important; width: 100% !important; margin: 0 0 20px !important; padding: 0 0 12px !important; background: #ffffff !important; color: #111827 !important; border-bottom: 2px solid #2A351E; break-inside: avoid; page-break-inside: avoid; }
  .print-report-header h1 { margin: 0 0 8px !important; color: #111827 !important; font: 700 22pt/1.15 Georgia, serif !important; }
  .print-report-header div { display: flex !important; align-items: center; gap: 10px; color: #111827 !important; font: 10pt/1.4 Arial, sans-serif; }
  .print-report-header p { margin: 7px 0 0 !important; color: #374151 !important; font: 9pt/1.4 Arial, sans-serif; }
  .stats, .report-summary { display: grid !important; grid-template-columns: repeat(4, minmax(0, 1fr)) !important; gap: 10px !important; width: 100% !important; }
  .stat-card, .content-card { background: #ffffff !important; color: #111827 !important; border: 1px solid #d1d5db !important; box-shadow: none !important; break-inside: avoid; page-break-inside: avoid; }
  .stat-card { padding: 13px !important; }
  .stat-card.accent { background: #2A351E !important; color: #ffffff !important; }
  .stat-card span, .stat-card small, .stat-card strong, .content-card h2, .content-card p, .content-card td, .content-card th { color: #111827 !important; }
  .stat-card.accent span, .stat-card.accent small, .stat-card.accent strong { color: #ffffff !important; }
  .report-split { display: grid !important; grid-template-columns: 1fr 1fr !important; gap: 14px !important; width: 100% !important; }
  .report-split > .content-card { margin-bottom: 14px; }
  .table-wrap { overflow: visible !important; width: 100% !important; }
  table { width: 100% !important; min-width: 0 !important; table-layout: fixed !important; border-collapse: collapse; color: #111827 !important; font: 9pt/1.35 Arial, sans-serif; }
  thead { display: table-header-group; }
  tr { break-inside: avoid; page-break-inside: avoid; }
  th, td { padding: 8px 7px !important; border-bottom: 1px solid #d1d5db; color: #111827 !important; overflow-wrap: anywhere; vertical-align: top; }
  .table-note { color: #4b5563 !important; white-space: normal !important; }
}
CSS;
require __DIR__ . '/header.php';
?>
<style id="reports-print-css"><?= $reportsPrintCss ?></style>
<style id="reports-print-sheet-css">
  #print-report-sheet { display: none; }
  .print-sheet-table { width: 100%; border-collapse: collapse; }
  .print-sheet-table th, .print-sheet-table td { padding: 8px 10px; border: 1px solid #d1d5db; text-align: left; vertical-align: top; }
  .print-sheet-table th { background: #f3f4f6; font-weight: 700; }
  .print-sheet-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin: 20px 0; }
  .print-sheet-summary > div { border: 1px solid #d1d5db; padding: 12px; break-inside: avoid; page-break-inside: avoid; }
  .print-sheet-summary small { display: block; color: #4b5563; font-size: 9pt; }
  .print-sheet-summary strong { display: block; margin-top: 5px; color: #111827; font-size: 14pt; }
  .print-sheet-section { margin-top: 18px; break-inside: avoid; page-break-inside: avoid; }
  .print-sheet-section h2 { margin: 0 0 9px; color: #111827; font: 700 13pt/1.2 Arial, sans-serif; }
  @media print {
    @page { size: A4 portrait; margin: 14mm; }
    html, body { width: 100% !important; min-width: 0 !important; margin: 0 !important; padding: 0 !important; background: #fff !important; color: #111827 !important; }
    body > .sidebar, body > .admin-main > *:not(#print-report-sheet) { display: none !important; }
    body > .admin-main { display: block !important; width: 100% !important; max-width: 100% !important; margin: 0 !important; margin-left: 0 !important; padding: 0 !important; padding-left: 0 !important; background: #fff !important; color: #111827 !important; box-shadow: none !important; }
    #print-report-sheet { display: block !important; width: 100% !important; max-width: 100% !important; margin: 0 !important; padding: 0 !important; background: #fff !important; color: #111827 !important; font: 10pt/1.4 Arial, sans-serif; }
    #print-report-sheet h1 { margin: 0 0 8px; color: #111827; font: 700 20pt/1.15 Georgia, serif; letter-spacing: .02em; }
    #print-report-sheet .print-sheet-meta { display: flex; flex-wrap: wrap; gap: 8px 12px; padding-bottom: 12px; border-bottom: 2px solid #2A351E; }
    #print-report-sheet .print-sheet-meta span { color: #374151; }
    #print-report-sheet .print-sheet-table { width: 100%; border-collapse: collapse; table-layout: fixed; page-break-inside: auto; }
    #print-report-sheet .print-sheet-table tr { break-inside: avoid; page-break-inside: avoid; }
    #print-report-sheet .print-sheet-table th, #print-report-sheet .print-sheet-table td { padding: 7px 8px; border: 1px solid #9ca3af; color: #111827; overflow-wrap: anywhere; }
    #print-report-sheet .print-sheet-table th { background: #f3f4f6; }
    #print-report-sheet .print-sheet-summary { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; margin: 16px 0; }
    #print-report-sheet .print-sheet-summary > div { padding: 10px; border: 1px solid #9ca3af; }
  }
</style>
<div id="print-report-sheet">
  <h1>LAPORAN PENJUALAN LABITES</h1>
  <div class="print-sheet-meta"><span>Periode: <?= admin_e($startDate) ?> s/d <?= admin_e($endDate) ?></span><span>•</span><span>Filter: <?= admin_e($typeFilter === 'all' ? 'Semua tipe' : ucfirst($typeFilter)) ?></span><span>•</span><span>Dicetak: <?= admin_e(date('d-m-Y H:i')) ?></span></div>
  <div class="print-sheet-summary">
    <div><small>Total Pemasukan</small><strong><?= admin_money($summary['revenue']) ?></strong></div>
    <div><small>Pesanan Valid</small><strong><?= number_format((int) $summary['order_count']) ?></strong></div>
    <div><small>Item Terjual</small><strong><?= number_format($itemCount) ?></strong></div>
    <div><small>Rata-rata Pesanan</small><strong><?= (int) $summary['order_count'] > 0 ? admin_money((float) $summary['revenue'] / (int) $summary['order_count']) : 'Rp 0' ?></strong></div>
  </div>
  <section class="print-sheet-section"><h2>Produk Terlaris</h2><table class="print-sheet-table"><thead><tr><th style="width:7%">No</th><th>Produk</th><th>Kategori</th><th style="width:14%">Terjual</th><th style="width:20%">Pendapatan</th></tr></thead><tbody><?php if (!$bestSellers): ?><tr><td colspan="5">Belum ada penjualan valid pada periode ini.</td></tr><?php else: foreach ($bestSellers as $index => $product): ?><tr><td><?= $index + 1 ?></td><td><?= admin_e($product['nama']) ?></td><td><?= admin_e($product['kategori']) ?></td><td><?= number_format((int) $product['qty_sold']) ?> item</td><td><?= admin_money($product['revenue']) ?></td></tr><?php endforeach; endif; ?></tbody></table></section>
  <section class="print-sheet-section"><h2>Customer vs Reseller</h2><table class="print-sheet-table"><thead><tr><th>Tipe Pesanan</th><th>Jumlah Order</th><th>Pemasukan</th></tr></thead><tbody><tr><td>Customer</td><td><?= number_format((int) $breakdown['customer']['order_count']) ?></td><td><?= admin_money($breakdown['customer']['revenue']) ?></td></tr><tr><td>Reseller</td><td><?= number_format((int) $breakdown['reseller']['order_count']) ?></td><td><?= admin_money($breakdown['reseller']['revenue']) ?></td></tr></tbody></table></section>
</div>
<section class="print-report-header"><h1>Laporan Penjualan Labites</h1><div><span>Periode: <?= admin_e($startDate) ?> s/d <?= admin_e($endDate) ?></span><span class="report-meta-separator">•</span><span>Filter: <?= admin_e($typeFilter === 'all' ? 'Semua tipe' : ucfirst($typeFilter)) ?></span></div><p>Dicetak: <?= admin_e(date('d-m-Y H:i')) ?></p></section>
<div class="print-only report-meta"><span>Periode: <?= admin_e($startDate) ?> s/d <?= admin_e($endDate) ?></span><span class="report-meta-separator">•</span><span>Filter: <?= admin_e($typeFilter === 'all' ? 'Semua tipe' : ucfirst($typeFilter)) ?></span></div>
<section class="content-card print-hide"><div class="card-heading"><div><p class="eyebrow">Sales intelligence</p><h2>Filter laporan</h2><p class="muted">Pemasukan menghitung pembayaran terverifikasi dan mengecualikan pesanan dibatalkan.</p></div><button type="button" class="button outline" onclick="window.print()">Cetak laporan</button></div><form method="get" class="report-filters"><label class="filter-field">Mulai tanggal<input class="filter-control" type="date" name="start_date" value="<?= admin_e($startDate) ?>"></label><label class="filter-field">Sampai tanggal<input class="filter-control" type="date" name="end_date" value="<?= admin_e($endDate) ?>"></label><label class="filter-field">Tipe pesanan<select class="filter-control" name="tipe"><option value="all" <?= $typeFilter === 'all' ? 'selected' : '' ?>>Semua tipe</option><option value="customer" <?= $typeFilter === 'customer' ? 'selected' : '' ?>>Customer</option><option value="reseller" <?= $typeFilter === 'reseller' ? 'selected' : '' ?>>Reseller</option></select></label><button class="button primary filter-submit" type="submit">Terapkan filter</button></form></section>
<section class="stats report-summary"><article class="stat-card accent"><span>Total pemasukan</span><strong><?= admin_money($summary['revenue']) ?></strong><small>Pesanan valid pada periode aktif</small></article><article class="stat-card"><span>Pesanan valid</span><strong><?= number_format((int) $summary['order_count']) ?></strong><small>Pembayaran terverifikasi</small></article><article class="stat-card"><span>Item terjual</span><strong><?= number_format($itemCount) ?></strong><small>Akumulasi seluruh produk</small></article><article class="stat-card"><span>Rata-rata pesanan</span><strong><?= (int) $summary['order_count'] > 0 ? admin_money((float) $summary['revenue'] / (int) $summary['order_count']) : 'Rp 0' ?></strong><small>Nilai rata-rata order</small></article></section>
<section class="report-split"><article class="content-card"><div class="card-heading"><div><p class="eyebrow">Best sellers</p><h2>Produk terlaris</h2></div><span class="muted">Top <?= count($bestSellers) ?> produk</span></div><div class="table-wrap"><table><thead><tr><th>#</th><th>Produk</th><th>Terjual</th><th>Pendapatan</th></tr></thead><tbody><?php if (!$bestSellers): ?><tr><td colspan="4" class="empty-cell">Belum ada penjualan valid pada periode ini.</td></tr><?php else: foreach ($bestSellers as $index => $product): ?><tr><td><?= $index + 1 ?></td><td><strong><?= admin_e($product['nama']) ?></strong><small class="table-note"><?= admin_e($product['kategori']) ?></small></td><td><?= number_format((int) $product['qty_sold']) ?> item</td><td><?= admin_money($product['revenue']) ?></td></tr><?php endforeach; endif; ?></tbody></table></div></article><article class="content-card print-hide"><div class="card-heading"><div><p class="eyebrow">Performance</p><h2>Produk paling laku</h2></div></div><?php if (!$bestSellers): ?><p class="empty-cell">Grafik tersedia setelah ada penjualan valid.</p><?php else: ?><div class="report-bar-list"><?php foreach (array_slice($bestSellers, 0, 6) as $product): $width = $maxQty > 0 ? ((int) $product['qty_sold'] / $maxQty) * 100 : 0; ?><div class="report-bar-row"><div class="report-bar-label"><strong><?= admin_e($product['nama']) ?></strong><span><?= number_format((int) $product['qty_sold']) ?> item</span></div><div class="report-bar-track"><div class="report-bar-fill" style="width:<?= number_format($width, 2, '.', '') ?>%"></div></div></div><?php endforeach; ?></div><?php endif; ?></article></section>
<section class="content-card"><div class="card-heading"><div><p class="eyebrow">Order mix</p><h2>Customer vs reseller</h2><p class="muted">Perbandingan berdasarkan filter periode dan tipe aktif.</p></div></div><div class="report-split"><div class="table-wrap"><table><thead><tr><th>Tipe pesanan</th><th>Jumlah order</th><th>Pemasukan</th></tr></thead><tbody><tr><td><strong>Customer</strong></td><td><?= number_format((int) $breakdown['customer']['order_count']) ?></td><td><?= admin_money($breakdown['customer']['revenue']) ?></td></tr><tr><td><strong>Reseller</strong></td><td><?= number_format((int) $breakdown['reseller']['order_count']) ?></td><td><?= admin_money($breakdown['reseller']['revenue']) ?></td></tr></tbody></table></div><div><div class="report-meta"><span>Customer</span><strong><?= number_format((int) $breakdown['customer']['order_count']) ?> order</strong></div><div class="report-bar-track" style="margin:8px 0 18px"><div class="report-bar-fill" style="width:<?= (int) $summary['order_count'] > 0 ? number_format(((int) $breakdown['customer']['order_count'] / (int) $summary['order_count']) * 100, 2, '.', '') : 0 ?>%"></div></div><div class="report-meta"><span>Reseller</span><strong><?= number_format((int) $breakdown['reseller']['order_count']) ?> order</strong></div><div class="report-bar-track" style="margin-top:8px"><div class="report-bar-fill" style="width:<?= (int) $summary['order_count'] > 0 ? number_format(((int) $breakdown['reseller']['order_count'] / (int) $summary['order_count']) * 100, 2, '.', '') : 0 ?>%;background:var(--pistachio)"></div></div></div></div></section>
<?php require __DIR__ . '/footer.php'; ?>
