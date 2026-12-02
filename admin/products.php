<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php'; require_admin();
$pageTitle = 'Produk'; $activePage = 'products';
$categories = admin_categories($conn, false);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_admin_csrf(); $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'save') {
            $id=(int)($_POST['id']??0); $name=trim((string)($_POST['nama']??'')); $categoryId=(int)($_POST['category_id']??0); $weight=trim((string)($_POST['berat_varian']??'')); $badge=trim((string)($_POST['badge']??'')); $price=(float)($_POST['harga']??0); $description=trim((string)($_POST['deskripsi']??'')); $status=(string)($_POST['status_po']??'tersedia'); $active=isset($_POST['aktif'])?1:0;
            if($name===''||$categoryId<1||$price<0||!in_array($status,['tersedia','tutup'],true)) throw new RuntimeException('Data produk belum valid.');
            $check=$conn->prepare('SELECT id FROM categories WHERE id=? AND aktif=1');$check->bind_param('i',$categoryId);$check->execute();if(!$check->get_result()->num_rows)throw new RuntimeException('Kategori tidak aktif.');$check->close();
            $old=null;if($id){$find=$conn->prepare('SELECT gambar FROM products WHERE id=?');$find->bind_param('i',$id);$find->execute();$row=$find->get_result()->fetch_assoc();$old=$row['gambar']??null;$find->close();}$image=save_product_image($_FILES['gambar']??[],$old);
            if($id){$statement=$conn->prepare('UPDATE products SET nama=?,category_id=?,berat_varian=?,badge=?,harga=?,deskripsi=?,gambar=?,status_po=?,aktif=? WHERE id=?');$statement->bind_param('sissdsssii',$name,$categoryId,$weight,$badge,$price,$description,$image,$status,$active,$id);}else{$statement=$conn->prepare('INSERT INTO products (nama,category_id,kategori,berat_varian,badge,harga,deskripsi,gambar,status_po,aktif) SELECT ?,id,slug,?,?,?,?,?,?,? FROM categories WHERE id=?');$statement->bind_param('sssdsssii',$name,$weight,$badge,$price,$description,$image,$status,$active,$categoryId);}
            $statement->execute();$statement->close();admin_flash('success',$id?'Produk berhasil diperbarui.':'Produk berhasil ditambahkan.');
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0); $find = $conn->prepare('SELECT gambar FROM products WHERE id=?'); $find->bind_param('i',$id); $find->execute(); $row=$find->get_result()->fetch_assoc(); $find->close();
            $statement=$conn->prepare('DELETE FROM products WHERE id=?'); $statement->bind_param('i',$id); $statement->execute(); $statement->close(); remove_product_image($row['gambar']??null); admin_flash('success','Produk berhasil dihapus.');
        }
    } catch (Throwable $exception) { admin_flash('error','Produk tidak dapat dihapus. Pastikan belum dipakai pesanan.'); }
    admin_redirect('products.php');
}
$products = $conn->query('SELECT p.id,p.nama,p.berat_varian,p.badge,p.harga,p.gambar,p.status_po,p.aktif,c.nama AS kategori_nama FROM products p JOIN categories c ON c.id=p.category_id ORDER BY p.id DESC')->fetch_all(MYSQLI_ASSOC);
foreach ($products as &$product) { if (!$product['gambar'] || !is_file(__DIR__.'/../assets/images/'.basename($product['gambar']))) $product['gambar'] = null; }
unset($product);
require __DIR__ . '/header.php';
?><section class="content-card"><div class="card-heading"><div><p class="eyebrow">Catalog management</p><h2>Semua produk</h2><p class="muted">Perubahan di sini langsung tampil di katalog customer.</p></div><a class="button primary" href="product-form.php">+ Tambah produk</a></div><div class="table-wrap"><table><thead><tr><th>Produk</th><th>Kategori</th><th>Detail</th><th>Harga</th><th>Status</th><th>Aksi</th></tr></thead><tbody><?php if (!$products): ?><tr><td colspan="6" class="empty-cell">Belum ada produk.</td></tr><?php else: foreach ($products as $product): ?><tr><td><div class="product-cell"><?php if ($product['gambar']): ?><img src="../assets/images/<?= admin_e(rawurlencode($product['gambar'])) ?>" alt=""><?php else: ?><span>✦</span><?php endif; ?><strong><?= admin_e($product['nama']) ?></strong></div></td><td><?= admin_e($product['kategori_nama']) ?></td><td><small><?= admin_e($product['berat_varian'] ?: '-') ?><?= $product['badge'] ? ' · '.admin_e($product['badge']) : '' ?></small></td><td><?= admin_money($product['harga']) ?></td><td><span class="status <?= $product['aktif'] ? admin_e($product['status_po']) : 'tutup' ?>"><?= $product['aktif'] ? admin_e(ucfirst($product['status_po'])) : 'Nonaktif' ?></span></td><td class="actions"><a href="product-form.php?id=<?= (int)$product['id'] ?>">Edit</a><form method="post" onsubmit="return confirm('Hapus produk ini?')"><input type="hidden" name="csrf_token" value="<?= admin_csrf() ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$product['id'] ?>"><button type="submit">Hapus</button></form></td></tr><?php endforeach; endif; ?></tbody></table></div></section><?php require __DIR__ . '/footer.php';
