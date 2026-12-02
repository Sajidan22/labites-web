<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
if (!isset($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

function labites_e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8'); }
function labites_redirect(string $url = 'index.php'): never { header('Location: ' . $url); exit; }
function labites_json(array $payload): never { header('Content-Type: application/json; charset=utf-8'); echo json_encode($payload); exit; }
function labites_items(mysqli $conn, array $cart): array {
    $items = [];
    $statement = $conn->prepare("SELECT id, nama, harga FROM products WHERE id = ? AND status_po = 'tersedia' LIMIT 1");
    foreach ($cart as $productId => $qty) {
        $productId = (int) $productId; $qty = max(1, min(99, (int) $qty));
        $statement->bind_param('i', $productId); $statement->execute();
        $product = $statement->get_result()->fetch_assoc();
        if ($product) { $product['id'] = (int) $product['id']; $product['qty'] = $qty; $product['subtotal'] = (float) $product['harga'] * $qty; $items[] = $product; }
    }
    $statement->close(); return $items;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals((string) $_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) { http_response_code(419); exit('Sesi formulir kedaluwarsa.'); }
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'add_to_cart') { $id = (int) ($_POST['product_id'] ?? 0); if ($id > 0) $_SESSION['cart'][$id] = min(99, (int) ($_SESSION['cart'][$id] ?? 0) + 1); labites_redirect('index.php#katalog'); }
    if ($action === 'update_cart') { foreach ((array) ($_POST['qty'] ?? []) as $id => $qty) { $qty = min(99, max(0, (int) $qty)); if ($qty) $_SESSION['cart'][(int) $id] = $qty; else unset($_SESSION['cart'][(int) $id]); } labites_redirect('index.php#katalog'); }
    if ($action === 'checkout_json') {
        $name = trim((string) ($_POST['nama_pelanggan'] ?? '')); $phone = trim((string) ($_POST['no_wa'] ?? '')); $address = trim((string) ($_POST['alamat_pengiriman'] ?? '')); $notes = trim((string) ($_POST['catatan'] ?? ''));
        $requested = json_decode((string) ($_POST['cart_json'] ?? '[]'), true);
        if ($name === '' || $phone === '' || $address === '' || !is_array($requested)) labites_json(['ok'=>false,'message'=>'Nama, nomor WhatsApp, dan alamat pengiriman wajib diisi.']);
        $cart = []; foreach ($requested as $item) { $id = (int) ($item['id'] ?? 0); $qty = max(1, min(99, (int) ($item['qty'] ?? 1))); if ($id > 0) $cart[$id] = $qty; }
        $items = labites_items($conn, $cart); if (!$items) labites_json(['ok'=>false,'message'=>'Produk di keranjang sudah tidak tersedia.']);
        $total = array_sum(array_column($items, 'subtotal'));
        try {
            $conn->begin_transaction(); $code = 'LBT-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $order = $conn->prepare('INSERT INTO orders (kode_pesanan,nama_pelanggan,no_wa,alamat_pengiriman,catatan,total_harga) VALUES (?,?,?,?,?,?)'); $order->bind_param('sssssd',$code,$name,$phone,$address,$notes,$total); $order->execute(); $orderId = $conn->insert_id; $order->close();
            $line = $conn->prepare('INSERT INTO order_items (order_id,product_id,qty,harga_satuan) VALUES (?,?,?,?)'); foreach ($items as $item) { $price=(float)$item['harga']; $line->bind_param('iiid',$orderId,$item['id'],$item['qty'],$price); $line->execute(); } $line->close(); $conn->commit(); $_SESSION['cart'] = [];
            labites_json(['ok'=>true,'code'=>$code,'total'=>$total,'redirect'=>'payment.php?code='.rawurlencode($code)]);
        } catch (Throwable $exception) { $conn->rollback(); error_log('Checkout Labites gagal: '.$exception->getMessage()); labites_json(['ok'=>false,'message'=>'Pesanan gagal disimpan.']); }
    }
}

$categoryStatement = $conn->prepare('SELECT id,nama,slug FROM categories WHERE aktif=1 ORDER BY nama ASC');
$categoryStatement->execute(); $databaseCategories = $categoryStatement->get_result()->fetch_all(MYSQLI_ASSOC); $categoryStatement->close();
$productsStatement = $conn->prepare("SELECT p.id,p.nama,p.berat_varian,p.badge,p.harga,p.deskripsi,p.gambar,c.nama AS kategori_nama,c.slug AS kategori_slug FROM products p JOIN categories c ON c.id=p.category_id WHERE p.status_po='tersedia' AND p.aktif=1 AND c.aktif=1 ORDER BY p.id DESC");
$productsStatement->execute(); $databaseProducts = $productsStatement->get_result()->fetch_all(MYSQLI_ASSOC); $productsStatement->close();
$referenceImages = ['kue_kering'=>'https://images.unsplash.com/photo-1558961363-fa8fdf82db35?auto=format&fit=crop&w=800&q=85','dessert'=>'https://images.unsplash.com/photo-1533134242443-d4fd215305ad?auto=format&fit=crop&w=800&q=85','hampers'=>'https://images.unsplash.com/photo-1549465220-1a8b9238cd48?auto=format&fit=crop&w=800&q=85'];
$products = [];
foreach ($databaseProducts as $product) { $localImage = $product['gambar'] && is_file(__DIR__.'/assets/images/'.basename($product['gambar'])) ? 'assets/images/'.rawurlencode(basename($product['gambar'])) : null; $products[] = ['id'=>(string)$product['id'],'name'=>$product['nama'],'category'=>$product['kategori_nama'],'weight'=>$product['berat_varian'] ?: 'Pre-Order Labites','price'=>(float)$product['harga'],'badge'=>$product['badge'] ?: 'Fresh Batch','description'=>$product['deskripsi'],'image'=>$localImage ?: ($referenceImages[$product['kategori_slug']] ?? $referenceImages['kue_kering'])]; }
$html = file_get_contents(__DIR__ . '/referensi/labites_artisanal_cookies_desserts_hampers.html');
$html = preg_replace('~const products = \[.*?\n    \];~s', 'const products = ' . json_encode($products, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) . ';', $html, 1);
$html = str_replace('<title>LABITES â€” Bite The Joy | Artisanal Cookies, Desserts & Hampers</title>', '<title>LABITES — Bite The Joy | Artisanal Cookies, Desserts & Hampers</title>', $html);
$filterButtons = '<button onclick="filterProducts(\'Semua\')" data-category="Semua" class="filter-btn active px-5 py-2.5 rounded-full text-xs sm:text-sm font-semibold transition-all bg-olive text-pistachio shadow-sm">Semua Menu</button>';
foreach ($databaseCategories as $category) { $label = labites_e($category['nama']); $filterButtons .= '<button onclick="filterProducts('.json_encode($category['nama']).')" data-category="'.labites_e($category['nama']).'" class="filter-btn px-5 py-2.5 rounded-full text-xs sm:text-sm font-medium transition-all bg-cream text-olive hover:bg-olive/10 border border-cream-warm">'.$label.'</button>'; }
$html = preg_replace('~<div id="category-filters"[^>]*>.*?</div>~s', '<div id="category-filters" class="flex flex-wrap gap-2">'.$filterButtons.'</div>', $html, 1);
$html = str_replace('Kirim Pesanan via WhatsApp', 'Lanjut ke Pembayaran', $html);
// Corporate Hampers sengaja tidak ditampilkan di halaman customer.
$html = preg_replace('~\s*<section id="kemitraan".*?</section>~s', '', $html, 1);
$html = preg_replace('~\s*<a href="#kemitraan".*?</a>~s', '', $html);
$html = preg_replace('~<li>\s*</li>~', '', $html);
$fields = '<div class="grid grid-cols-1 gap-3"><div><label for="customer-name" class="block text-xs font-semibold text-olive mb-1">Nama Pemesan <span class="text-red-600">*</span></label><input type="text" id="customer-name" placeholder="Nama lengkap" required class="w-full px-3.5 py-2 rounded-xl bg-cream border border-cream-warm text-sm text-charcoal focus:outline-none focus:border-olive" /></div><div><label for="customer-wa" class="block text-xs font-semibold text-olive mb-1">Nomor WhatsApp <span class="text-red-600">*</span></label><input type="tel" id="customer-wa" placeholder="08xx-xxxx-xxxx" required class="w-full px-3.5 py-2 rounded-xl bg-cream border border-cream-warm text-sm text-charcoal focus:outline-none focus:border-olive" /></div><div><label for="customer-address" class="block text-xs font-semibold text-olive mb-1">Alamat Lengkap Pengiriman <span class="text-red-600">*</span></label><textarea id="customer-address" placeholder="Nama jalan, nomor rumah, kecamatan, kota, dan kode pos" required rows="3" class="w-full px-3.5 py-2 rounded-xl bg-cream border border-cream-warm text-sm text-charcoal focus:outline-none focus:border-olive"></textarea></div><div><label for="gift-note" class="block text-xs font-semibold text-olive mb-1">Catatan / Isi Kartu Ucapan (Opsional)</label><input type="text" id="gift-note" placeholder="Contoh: To: Ibu Rina, From: Keluarga Andi" class="w-full px-3.5 py-2 rounded-xl bg-cream border border-cream-warm text-sm text-charcoal focus:outline-none focus:border-olive" /></div></div>';
$html = preg_replace('~<div class="grid grid-cols-1 gap-3">.*?</div>\s*<div class="flex items-center justify-between pt-2 border-t border-cream-warm">~s', $fields . '<div class="flex items-center justify-between pt-2 border-t border-cream-warm">', $html, 1);
$checkoutScript = <<<'JS'
<script>
  const LABITES_CSRF = %s;
  checkoutWhatsApp = async function () {
    if (cart.length === 0) { showToast('Silakan pilih minimal 1 produk di katalog terlebih dahulu.'); return; }
    const name = document.getElementById('customer-name').value.trim(); const phone = document.getElementById('customer-wa').value.trim();
    const address = document.getElementById('customer-address').value.trim();
    if (!name || !phone || !address) { showToast('Nama, nomor WhatsApp, dan alamat wajib diisi.'); return; }
    const payload = new URLSearchParams({action:'checkout_json', csrf_token:LABITES_CSRF, nama_pelanggan:name, no_wa:phone, alamat_pengiriman:address, catatan:document.getElementById('gift-note').value.trim(), cart_json:JSON.stringify(cart.map(item => ({id:item.id, qty:item.qty})))});
    const response = await fetch('index.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:payload}); const result = await response.json();
    if (!result.ok) { showToast(result.message || 'Pesanan belum tersimpan.'); return; }
    cart = []; updateCartUI(); toggleCartDrawer(false); window.location.href = result.redirect;
  };
</script>
JS;
$html = str_replace('</body>', sprintf($checkoutScript, json_encode((string)$_SESSION['csrf_token'])) . '</body>', $html);
echo $html;
