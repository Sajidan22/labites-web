<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_admin();

$pageTitle = 'Konten Customer';
$activePage = 'storefront-settings';
$fields = [
    'hero_badge' => ['label' => 'Badge hero / pengumuman PO', 'type' => 'text', 'help' => 'Contoh: BATCH PRE-ORDER MINGGU INI: DIBUKA'],
    'hero_title' => ['label' => 'Judul hero', 'type' => 'textarea', 'help' => 'Gunakan tanda | untuk memisahkan baris judul.'],
    'hero_description' => ['label' => 'Deskripsi hero', 'type' => 'textarea', 'help' => 'Deskripsi singkat yang tampil di area hero.'],
    'preorder_notice' => ['label' => 'Info operasional singkat', 'type' => 'textarea', 'help' => 'Teks informasi singkat untuk komunikasi toko.'],
    'about_title' => ['label' => 'Judul Tentang Labites', 'type' => 'textarea', 'help' => 'Judul brand story.'],
    'about_description' => ['label' => 'Deskripsi Tentang Labites', 'type' => 'textarea', 'help' => 'Cerita singkat brand dan sistem pre-order.'],
    'operational_info' => ['label' => 'Informasi dapur / operasional', 'type' => 'text', 'help' => 'Contoh: Dapur Produksi: Jakarta Selatan & Sekitarnya'],
    'whatsapp' => ['label' => 'Nomor WhatsApp pemesanan', 'type' => 'text', 'help' => 'Ditampilkan di footer customer.'],
    'store_address' => ['label' => 'Alamat / area layanan', 'type' => 'text', 'help' => 'Ditampilkan di footer customer.'],
    'store_hours' => ['label' => 'Jadwal operasional / pengiriman', 'type' => 'text', 'help' => 'Ditampilkan di footer customer.'],
    'footer_description' => ['label' => 'Deskripsi footer', 'type' => 'textarea', 'help' => 'Deskripsi singkat bisnis di footer.']
];
$defaults = ['hero_layout' => 'split', 'catalog_columns' => '3', 'show_announcement' => '1', 'show_operations' => '1', 'color_preset' => 'labites', 'hero_image' => ''];
$settings = $defaults;
$result = $conn->query('SELECT setting_key, setting_value FROM store_settings');
while ($row = $result->fetch_assoc()) $settings[$row['setting_key']] = (string) $row['setting_value'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verify_admin_csrf();
        $allowedLayout = ['split', 'centered']; $allowedColumns = ['3', '4']; $allowedPresets = ['labites', 'ramadan', 'cocoa'];
        $values = [];
        foreach ($fields as $key => $_meta) $values[$key] = trim((string) ($_POST[$key] ?? ''));
        $values['hero_layout'] = in_array($_POST['hero_layout'] ?? '', $allowedLayout, true) ? (string) $_POST['hero_layout'] : 'split';
        $values['catalog_columns'] = in_array($_POST['catalog_columns'] ?? '', $allowedColumns, true) ? (string) $_POST['catalog_columns'] : '3';
        $values['color_preset'] = in_array($_POST['color_preset'] ?? '', $allowedPresets, true) ? (string) $_POST['color_preset'] : 'labites';
        $values['show_announcement'] = isset($_POST['show_announcement']) ? '1' : '0';
        $values['show_operations'] = isset($_POST['show_operations']) ? '1' : '0';
        $values['hero_image'] = save_storefront_image($_FILES['hero_image'] ?? [], $settings['hero_image'] ?? null) ?? '';
        $statement = $conn->prepare('INSERT INTO store_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
        foreach ($values as $key => $value) { $statement->bind_param('ss', $key, $value); $statement->execute(); }
        $statement->close();
        admin_flash('success', 'Pengaturan storefront berhasil diperbarui.');
    } catch (Throwable $exception) {
        error_log('Storefront settings gagal disimpan: ' . $exception->getMessage());
        admin_flash('error', $exception->getMessage());
    }
    admin_redirect('storefront-settings.php');
}
$heroPreview = '';
if (!empty($settings['hero_image']) && is_file(__DIR__ . '/../assets/images/storefront/' . basename($settings['hero_image']))) $heroPreview = '../assets/images/storefront/' . rawurlencode(basename($settings['hero_image']));
require __DIR__ . '/header.php';
?>
<section class="form-card">
  <div class="card-heading"><div><p class="eyebrow">Customer storefront</p><h2>Pengaturan konten halaman customer</h2><p class="muted">Atur konten, gambar, dan preset tampilan tanpa mengubah katalog, reseller, atau alur pembayaran.</p></div></div>
  <form method="post" enctype="multipart/form-data" class="product-form">
    <input type="hidden" name="csrf_token" value="<?= admin_csrf() ?>">
    <div class="form-card" style="margin:0 0 1rem"><h3>Kontrol tampilan</h3>
      <label>Layout hero <span class="hint">Pilih komposisi hero yang sudah disiapkan.</span><select name="hero_layout"><option value="split" <?= ($settings['hero_layout'] ?? '') === 'split' ? 'selected' : '' ?>>Split — teks dan gambar</option><option value="centered" <?= ($settings['hero_layout'] ?? '') === 'centered' ? 'selected' : '' ?>>Centered — fokus tengah</option></select></label>
      <label>Kolom katalog desktop <span class="hint">Berlaku mulai lebar layar desktop.</span><select name="catalog_columns"><option value="3" <?= ($settings['catalog_columns'] ?? '') === '3' ? 'selected' : '' ?>>3 kolom</option><option value="4" <?= ($settings['catalog_columns'] ?? '') === '4' ? 'selected' : '' ?>>4 kolom</option></select></label>
      <label>Preset warna <span class="hint">Preset aman dengan kontras yang sudah ditentukan.</span><select name="color_preset"><option value="labites" <?= ($settings['color_preset'] ?? '') === 'labites' ? 'selected' : '' ?>>Labites — Deep Olive</option><option value="ramadan" <?= ($settings['color_preset'] ?? '') === 'ramadan' ? 'selected' : '' ?>>Ramadan — Midnight Blue &amp; Gold</option><option value="cocoa" <?= ($settings['color_preset'] ?? '') === 'cocoa' ? 'selected' : '' ?>>Cocoa — Artisan Brown</option></select></label>
      <label class="checkbox-label"><input type="checkbox" name="show_announcement" value="1" <?= ($settings['show_announcement'] ?? '1') === '1' ? 'checked' : '' ?>> Tampilkan badge pengumuman / promo</label>
      <label class="checkbox-label"><input type="checkbox" name="show_operations" value="1" <?= ($settings['show_operations'] ?? '1') === '1' ? 'checked' : '' ?>> Tampilkan section informasi operasional</label>
    </div>
    <label>Gambar hero / banner utama <span class="hint">JPG, PNG, atau WEBP, maksimal 5 MB. Gambar disimpan sebagai aset internal.</span><input type="file" name="hero_image" accept="image/jpeg,image/png,image/webp"></label>
    <?php if ($heroPreview !== ''): ?><div><p class="hint">Preview gambar hero saat ini</p><img src="<?= admin_e($heroPreview) ?>" alt="Preview gambar hero" style="display:block;max-width:360px;max-height:220px;object-fit:cover;border-radius:14px"></div><?php endif; ?>
    <?php foreach ($fields as $key => $meta): $value = $settings[$key] ?? ''; ?><label><?= admin_e($meta['label']) ?><span class="hint"><?= admin_e($meta['help']) ?></span><?php if ($meta['type'] === 'textarea'): ?><textarea name="<?= admin_e($key) ?>" rows="<?= in_array($key, ['hero_title', 'hero_description', 'about_title'], true) ? '3' : '5' ?>"><?= admin_e($value) ?></textarea><?php else: ?><input type="text" name="<?= admin_e($key) ?>" maxlength="1000" value="<?= admin_e($value) ?>"><?php endif; ?></label><?php endforeach; ?>
    <button class="button primary" type="submit">Simpan pengaturan →</button>
  </form>
</section>
<?php require __DIR__ . '/footer.php';
