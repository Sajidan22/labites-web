<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php'; require_admin();
$pageTitle = 'Produk'; $activePage = 'products';
$categories = ['kue_kering' => 'Kue kering', 'dessert' => 'Dessert', 'hampers' => 'Hampers'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_admin_csrf(); $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0); $find = $conn->prepare('SELECT gambar FROM products WHERE id = ?'); $find->bind_param('i', $id); $find->execute(); $row = $find->get_result()->fetch_assoc(); $old = $row['gambar'] ?? null; $find->close(); $statement = $conn->prepare('DELETE FROM products WHERE id = ?'); $statement->bind_param('i', $id); $statement->execute(); $statement->close(); remove_product_image($old); admin_flash('success', 'Produk berhasil dihapus.');
        } elseif ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0); $name = trim((string) ($_POST['nama'] ?? '')); $category = (string) ($_POST['kategori'] ?? ''); $price = (float) ($_POST['harga'] ?? 0); $description = trim((string) ($_POST['deskripsi'] ?? '')); $status = (string) ($_POST['status_po'] ?? 'tersedia');
            if ($name === '' || !isset($categories[$category]) || $price < 0 || !in_array($status, ['tersedia', 'tutup'], true)) throw new RuntimeException('Data produk belum valid.');
            $old = null; if ($id) { $find = $conn->prepare('SELECT gambar FROM products WHERE id = ?'); $find->bind_param('i', $id); $find->execute(); $row = $find->get_result()->fetch_assoc(); $old = $row['gambar'] ?? null; $find->close(); }
            $image = save_product_image($_FILES['gambar'] ?? [], $old);
            if ($id) { $statement = $conn->prepare('UPDATE products SET nama=?, kategori=?, harga=?, deskripsi=?, gambar=?, status_po=? WHERE id=?'); $statement->bind_param('ssdsssi', $name, $category, $price, $description, $image, $status, $id); } else { $statement = $conn->prepare('INSERT INTO products (nama,kategori,harga,deskripsi,gambar,status_po) VALUES (?,?,?,?,?,?)'); $statement->bind_param('ssdsss', $name, $category, $price, $description, $image, $status); }
            $statement->execute(); $statement->close(); admin_flash('success', $id ? 'Produk berhasil diperbarui.' : 'Produk berhasil ditambahkan.');
        }
    } catch (Throwable $exception) { error_log('Admin produk: ' . $exception->getMessage()); admin_flash('error', $exception->getMessage()); }
    admin_redirect('products.php');
}
$products = $conn->query('SELECT id,nama,kategori,harga,gambar,status_po FROM products ORDER BY id DESC')->fetch_all(MYSQLI_ASSOC);
require __DIR__ . '/header.php';
?><section class="content-card"><div class="card-heading"><div><p class="eyebrow">Catalog management</p><h2>Semua produk</h2></div><a class="button primary" href="product-form.php">+ Tambah produk</a></div><div class="table-wrap"><table><thead><tr><th>Produk</th><th>Kategori</th><th>Harga</th><th>Status PO</th><th>Aksi</th></tr></thead><tbody><?php if (!$products): ?><tr><td colspan="5" class="empty-cell">Belum ada produk.</td></tr><?php else: foreach ($products as $product): ?><tr><td><div class="product-cell"><?php if ($product['gambar']): ?><img src="../assets/images/<?= admin_e(rawurlencode($product['gambar'])) ?>" alt=""><?php else: ?><span>✦</span><?php endif; ?><strong><?= admin_e($product['nama']) ?></strong></div></td><td><?= admin_e($categories[$product['kategori']] ?? $product['kategori']) ?></td><td><?= admin_money($product['harga']) ?></td><td><span class="status <?= admin_e($product['status_po']) ?>"><?= admin_e(ucfirst($product['status_po'])) ?></span></td><td class="actions"><a href="product-form.php?id=<?= (int) $product['id'] ?>">Edit</a><form method="post" onsubmit="return confirm('Hapus produk ini?')"><input type="hidden" name="csrf_token" value="<?= admin_csrf() ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $product['id'] ?>"><button type="submit">Hapus</button></form></td></tr><?php endforeach; endif; ?></tbody></table></div></section><?php require __DIR__ . '/footer.php';
