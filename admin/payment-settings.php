<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php'; require_admin();
$pageTitle = 'Pengaturan Pembayaran'; $activePage = 'payment-settings';
$settings = $conn->query('SELECT * FROM payment_settings WHERE id=1 LIMIT 1')->fetch_assoc() ?: ['nama_bank'=>'','nomor_rekening'=>'','atas_nama'=>'','qris_image'=>null,'catatan'=>''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verify_admin_csrf();
        $bank = trim((string) ($_POST['nama_bank'] ?? '')); $number = trim((string) ($_POST['nomor_rekening'] ?? '')); $owner = trim((string) ($_POST['atas_nama'] ?? '')); $note = trim((string) ($_POST['catatan'] ?? ''));
        $qris = save_payment_qr($_FILES['qris_image'] ?? [], $settings['qris_image'] ?? null);
        $statement = $conn->prepare('UPDATE payment_settings SET nama_bank=?,nomor_rekening=?,atas_nama=?,qris_image=?,catatan=? WHERE id=1'); $statement->bind_param('sssss', $bank, $number, $owner, $qris, $note); $statement->execute(); $statement->close();
        admin_flash('success', 'Pengaturan pembayaran disimpan.'); admin_redirect('payment-settings.php');
    } catch (Throwable $exception) { admin_flash('error', $exception->getMessage()); admin_redirect('payment-settings.php'); }
}
require __DIR__ . '/header.php';
?><section class="form-card"><div class="card-heading"><div><p class="eyebrow">Payment setup</p><h2>QRIS & rekening tujuan</h2><p class="muted">Informasi ini akan tampil otomatis pada halaman pembayaran customer.</p></div></div><form method="post" enctype="multipart/form-data" class="product-form"><input type="hidden" name="csrf_token" value="<?= admin_csrf() ?>"><div class="two-col"><label>Nama bank / e-wallet<input name="nama_bank" maxlength="100" placeholder="Contoh: BCA / GoPay" value="<?= admin_e($settings['nama_bank']) ?>"></label><label>Nomor rekening / akun<input name="nomor_rekening" maxlength="100" value="<?= admin_e($settings['nomor_rekening']) ?>"></label></div><label>Atas nama<input name="atas_nama" maxlength="120" value="<?= admin_e($settings['atas_nama']) ?>"></label><label>QRIS / QR pembayaran <span class="hint">JPG, PNG, WEBP · maksimal 5 MB</span><input type="file" name="qris_image" accept="image/jpeg,image/png,image/webp"></label><?php if (!empty($settings['qris_image']) && is_file(__DIR__ . '/../assets/images/' . basename($settings['qris_image']))): ?><div class="current-image"><p>QR saat ini:</p><img src="../assets/images/<?= admin_e(rawurlencode(basename($settings['qris_image']))) ?>" alt="QRIS pembayaran" style="max-width:240px;max-height:240px;object-fit:contain;border:1px solid var(--line);border-radius:12px"></div><?php endif; ?><label>Catatan / instruksi tambahan<textarea name="catatan" maxlength="1000" placeholder="Contoh: Mohon transfer sesuai total pesanan."><?= admin_e($settings['catatan']) ?></textarea></label><button class="button primary" type="submit">Simpan pengaturan →</button></form></section><?php require __DIR__ . '/footer.php';
