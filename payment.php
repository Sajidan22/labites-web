<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/config/database.php';

function payment_e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8'); }
function payment_money(float|int|string $value): string { return 'Rp ' . number_format((float) $value, 0, ',', '.'); }

$code = trim((string) ($_GET['code'] ?? ''));
$order = null;
if ($code !== '') {
    $statement = $conn->prepare('SELECT id,kode_pesanan,nama_pelanggan,no_wa,alamat_pengiriman,catatan,total_harga,status_pembayaran,bukti_pembayaran FROM orders WHERE kode_pesanan=? LIMIT 1');
    $statement->bind_param('s', $code); $statement->execute(); $order = $statement->get_result()->fetch_assoc(); $statement->close();
}
$settings = $conn->query('SELECT nama_bank,nomor_rekening,atas_nama,qris_image,catatan FROM payment_settings WHERE id=1 LIMIT 1')->fetch_assoc() ?: [];
$items = [];
if ($order) {
    $statement = $conn->prepare('SELECT oi.qty,oi.harga_satuan,p.nama FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=? ORDER BY oi.id');
    $statement->bind_param('i', $order['id']); $statement->execute(); $items = $statement->get_result()->fetch_all(MYSQLI_ASSOC); $statement->close();
}
$qrisFile = !empty($settings['qris_image']) && is_file(__DIR__ . '/assets/images/' . basename($settings['qris_image'])) ? 'assets/images/' . rawurlencode(basename($settings['qris_image'])) : null;
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Pembayaran · LABITES</title><link rel="stylesheet" href="referensi/payment.css"></head><body>
<main class="payment-page"><a class="payment-brand" href="index.php">LABITES <small>BITE THE JOY</small></a>
<?php if (!$order): ?><section class="payment-card"><h1>Pesanan tidak ditemukan</h1><p>Periksa kembali kode pesanan atau kembali ke halaman utama.</p><a class="button" href="index.php">Kembali ke toko</a></section>
<?php else: ?><section class="payment-card"><p class="eyebrow">Pesanan <?= payment_e($order['kode_pesanan']) ?></p><h1>Pembayaran pesanan</h1><p class="muted">Pesanan berhasil dibuat. Selesaikan pembayaran sesuai total berikut, lalu unggah bukti transfer.</p><div class="order-summary"><div><span>Pemesan</span><strong><?= payment_e($order['nama_pelanggan']) ?></strong></div><div><span>Total pembayaran</span><strong class="total"><?= payment_money($order['total_harga']) ?></strong></div></div><div class="items"><h2>Rincian item</h2><?php foreach ($items as $item): ?><div class="item"><span><?= payment_e($item['nama']) ?> × <?= (int) $item['qty'] ?></span><strong><?= payment_money((float)$item['harga_satuan'] * (int)$item['qty']) ?></strong></div><?php endforeach; ?></div><div class="payment-methods"><div><h2>Transfer rekening</h2><?php if (!empty($settings['nama_bank']) && !empty($settings['nomor_rekening'])): ?><p><strong><?= payment_e($settings['nama_bank']) ?></strong><br><button class="account-number" type="button" data-account="<?= payment_e($settings['nomor_rekening']) ?>"><?= payment_e($settings['nomor_rekening']) ?></button><br>Atas nama <?= payment_e($settings['atas_nama'] ?: '-') ?></p><button class="copy-button" type="button" data-copy-account>Salin nomor rekening</button><?php else: ?><p class="notice">Informasi rekening belum diatur admin.</p><?php endif; ?></div><div class="qris"><h2>QRIS</h2><?php if ($qrisFile): ?><img src="<?= payment_e($qrisFile) ?>" alt="QRIS pembayaran LABITES"><p>Scan QR untuk membayar.</p><?php else: ?><p class="notice">QRIS belum diatur admin.</p><?php endif; ?></div></div><?php if (!empty($settings['catatan'])): ?><div class="payment-note"><strong>Catatan pembayaran</strong><p><?= nl2br(payment_e($settings['catatan'])) ?></p></div><?php endif; ?><div class="upload-box"><h2>Upload bukti transfer</h2><?php if ($order['status_pembayaran'] === 'menunggu_verifikasi'): ?><p class="notice success">Bukti pembayaran sudah diterima dan menunggu verifikasi admin.</p><?php elseif ($order['status_pembayaran'] === 'terverifikasi'): ?><p class="notice success">Pembayaran sudah diverifikasi admin.</p><?php else: ?><form action="upload-bukti.php" method="post" enctype="multipart/form-data"><input type="hidden" name="kode_pesanan" value="<?= payment_e($order['kode_pesanan']) ?>"><label for="bukti">Bukti transfer <span>JPG, JPEG, PNG, WEBP · maksimal 5 MB</span></label><input id="bukti" type="file" name="bukti_pembayaran" accept="image/jpeg,image/png,image/webp" required><button class="button" type="submit">Kirim bukti pembayaran</button></form><?php endif; ?></div></section><?php endif; ?></main><script>document.querySelector('[data-copy-account]')?.addEventListener('click',async()=>{const value=document.querySelector('[data-account]').dataset.account;await navigator.clipboard.writeText(value);event.currentTarget.textContent='Nomor rekening tersalin';});</script></body></html>
