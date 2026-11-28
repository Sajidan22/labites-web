<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/config/database.php';

const CATEGORY_LABELS = [
    'semua' => 'Semua menu',
    'kue_kering' => 'Kue kering',
    'dessert' => 'Dessert',
    'hampers' => 'Hampers',
];

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function money(float|int|string $value): string
{
    return 'Rp ' . number_format((float) $value, 0, ',', '.');
}

function redirect(string $url = 'index.php'): never
{
    header('Location: ' . $url);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function verify_csrf(): void
{
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals((string) $_SESSION['csrf_token'], $token)) {
        http_response_code(419);
        exit('Sesi formulir kedaluwarsa. Silakan muat ulang halaman.');
    }
}

function cart_count(): int
{
    return array_sum(array_map('intval', $_SESSION['cart']));
}

function category_icon(string $category): string
{
    return match ($category) {
        'kue_kering' => '✦',
        'dessert' => '◌',
        'hampers' => '⌁',
        default => '✧',
    };
}

function product_image(?string $filename): ?string
{
    if (!$filename) {
        return null;
    }
    $safeName = basename($filename);
    return is_file(__DIR__ . '/assets/image/' . $safeName)
        ? 'assets/image/' . rawurlencode($safeName)
        : null;
}

$action = (string) ($_POST['action'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if ($action === 'add_to_cart') {
        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
        if ($productId && $productId > 0) {
            $statement = $conn->prepare("SELECT id FROM products WHERE id = ? AND status_po = 'tersedia' LIMIT 1");
            $statement->bind_param('i', $productId);
            $statement->execute();
            $exists = $statement->get_result()->num_rows > 0;
            $statement->close();

            if ($exists) {
                $_SESSION['cart'][$productId] = min(99, (int) ($_SESSION['cart'][$productId] ?? 0) + 1);
                flash('success', 'Menu ditambahkan ke keranjang.');
            }
        }
        redirect('index.php#menu');
    }

    if ($action === 'update_cart') {
        foreach ((array) ($_POST['qty'] ?? []) as $productId => $quantity) {
            $productId = (int) $productId;
            $quantity = max(0, min(99, (int) $quantity));
            if ($quantity === 0) {
                unset($_SESSION['cart'][$productId]);
            } else {
                $_SESSION['cart'][$productId] = $quantity;
            }
        }
        flash('success', 'Keranjang berhasil diperbarui.');
        redirect('index.php#cart');
    }

    if ($action === 'remove_from_cart') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        unset($_SESSION['cart'][$productId]);
        flash('success', 'Menu dihapus dari keranjang.');
        redirect('index.php#cart');
    }

    if ($action === 'checkout') {
        $name = trim((string) ($_POST['nama_pelanggan'] ?? ''));
        $phone = trim((string) ($_POST['no_wa'] ?? ''));
        $notes = trim((string) ($_POST['catatan'] ?? ''));

        if ($name === '' || $phone === '' || cart_count() === 0) {
            flash('error', 'Nama, nomor WhatsApp, dan minimal satu menu wajib diisi.');
            redirect('index.php#checkout');
        }

        $items = [];
        $total = 0.0;
        $itemStatement = $conn->prepare("SELECT id, nama, harga FROM products WHERE id = ? AND status_po = 'tersedia' LIMIT 1");
        foreach ($_SESSION['cart'] as $productId => $quantity) {
            $productId = (int) $productId;
            $quantity = max(1, min(99, (int) $quantity));
            $itemStatement->bind_param('i', $productId);
            $itemStatement->execute();
            $product = $itemStatement->get_result()->fetch_assoc();
            if ($product) {
                $lineTotal = (float) $product['harga'] * $quantity;
                $total += $lineTotal;
                $items[] = [
                    'product_id' => $productId,
                    'qty' => $quantity,
                    'harga_satuan' => (float) $product['harga'],
                ];
            }
        }
        $itemStatement->close();

        if (!$items) {
            $_SESSION['cart'] = [];
            flash('error', 'Menu di keranjang sudah tidak tersedia.');
            redirect('index.php#cart');
        }

        try {
            $conn->begin_transaction();
            $orderCode = 'LBT-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $orderStatement = $conn->prepare(
                "INSERT INTO orders (kode_pesanan, nama_pelanggan, no_wa, catatan, total_harga)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $orderStatement->bind_param('ssssd', $orderCode, $name, $phone, $notes, $total);
            $orderStatement->execute();
            $orderId = $conn->insert_id;
            $orderStatement->close();

            $lineStatement = $conn->prepare(
                "INSERT INTO order_items (order_id, product_id, qty, harga_satuan) VALUES (?, ?, ?, ?)"
            );
            foreach ($items as $item) {
                $lineStatement->bind_param(
                    'iiid',
                    $orderId,
                    $item['product_id'],
                    $item['qty'],
                    $item['harga_satuan']
                );
                $lineStatement->execute();
            }
            $lineStatement->close();
            $conn->commit();
            $_SESSION['cart'] = [];
            $_SESSION['last_order'] = ['code' => $orderCode, 'total' => $total];
            redirect('index.php?success=1#checkout');
        } catch (Throwable $exception) {
            $conn->rollback();
            error_log('Checkout Labites gagal: ' . $exception->getMessage());
            flash('error', 'Pesanan belum tersimpan. Silakan coba lagi.');
            redirect('index.php#checkout');
        }
    }
}

$selectedCategory = (string) ($_GET['kategori'] ?? 'semua');
if (!array_key_exists($selectedCategory, CATEGORY_LABELS)) {
    $selectedCategory = 'semua';
}

if ($selectedCategory === 'semua') {
    $productStatement = $conn->prepare(
        "SELECT id, nama, kategori, harga, deskripsi, gambar FROM products WHERE status_po = 'tersedia' ORDER BY id DESC"
    );
} else {
    $productStatement = $conn->prepare(
        "SELECT id, nama, kategori, harga, deskripsi, gambar FROM products
         WHERE status_po = 'tersedia' AND kategori = ? ORDER BY id DESC"
    );
    $productStatement->bind_param('s', $selectedCategory);
}
$productStatement->execute();
$products = $productStatement->get_result()->fetch_all(MYSQLI_ASSOC);
$productStatement->close();

$cartProducts = [];
$cartTotal = 0.0;
if ($_SESSION['cart']) {
    $cartStatement = $conn->prepare(
        "SELECT id, nama, kategori, harga FROM products WHERE id = ? AND status_po = 'tersedia' LIMIT 1"
    );
    foreach ($_SESSION['cart'] as $productId => $quantity) {
        $productId = (int) $productId;
        $cartStatement->bind_param('i', $productId);
        $cartStatement->execute();
        $product = $cartStatement->get_result()->fetch_assoc();
        if ($product) {
            $product['qty'] = max(1, min(99, (int) $quantity));
            $product['subtotal'] = (float) $product['harga'] * $product['qty'];
            $cartTotal += $product['subtotal'];
            $cartProducts[] = $product;
        }
    }
    $cartStatement->close();
}

$flashMessage = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$orderSuccess = ($_GET['success'] ?? '') === '1' ? ($_SESSION['last_order'] ?? null) : null;
if ($orderSuccess) {
    unset($_SESSION['last_order']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Labites — kue handmade untuk momen yang berarti.">
    <title>Labites — Sweet moments, made slowly</title>
    <style>
        :root { --olive:#2A351E; --olive-2:#465636; --pistachio:#D5E288; --cream:#FAF8F3; --ink:#25291f; --muted:#777b6f; --line:#e9eadf; --white:#fff; }
        * { box-sizing:border-box; }
        html { scroll-behavior:smooth; }
        body { margin:0; color:var(--ink); background:var(--cream); font-family:Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; line-height:1.5; }
        a { color:inherit; text-decoration:none; }
        button, input, textarea { font:inherit; }
        button { cursor:pointer; }
        .container { width:min(1160px, calc(100% - 40px)); margin:auto; }
        .topbar { padding:20px 0; background:var(--cream); }
        .nav { display:flex; align-items:center; justify-content:space-between; gap:24px; }
        .brand { display:flex; align-items:center; gap:11px; color:var(--olive); font-weight:800; letter-spacing:-.04em; font-size:1.34rem; }
        .brand-mark { width:37px; height:37px; border-radius:50% 50% 50% 8px; display:grid; place-items:center; background:var(--pistachio); color:var(--olive); font-family:Georgia,serif; font-size:1.25rem; transform:rotate(-8deg); }
        .nav-links { display:flex; gap:28px; color:#6b705f; font-size:.92rem; }
        .nav-links a:hover { color:var(--olive); }
        .cart-link { display:flex; align-items:center; gap:8px; color:var(--olive); font-weight:700; }
        .cart-badge { min-width:24px; height:24px; padding:0 7px; display:grid; place-items:center; border-radius:20px; background:var(--olive); color:var(--pistachio); font-size:.75rem; }
        .hero { min-height:475px; display:grid; grid-template-columns:1.07fr .93fr; align-items:center; overflow:hidden; border-radius:28px; background:var(--olive); color:var(--cream); }
        .hero-copy { padding:65px 55px; }
        .eyebrow { margin:0 0 16px; color:var(--pistachio); text-transform:uppercase; letter-spacing:.15em; font-weight:800; font-size:.7rem; }
        h1 { max-width:560px; margin:0; font:500 clamp(2.8rem, 6vw, 5.5rem)/.96 Georgia, serif; letter-spacing:-.07em; }
        .hero-copy p:not(.eyebrow) { max-width:430px; margin:25px 0 31px; color:#dfe3d3; font-size:1.02rem; }
        .primary-btn, .outline-btn { border:0; border-radius:999px; padding:14px 22px; font-weight:800; transition:.2s ease; }
        .primary-btn { background:var(--pistachio); color:var(--olive); }
        .primary-btn:hover { transform:translateY(-2px); box-shadow:0 10px 20px #1b241544; }
        .outline-btn { border:1px solid #d4d8c8; background:transparent; color:var(--olive); }
        .hero .outline-btn { border-color:#879376; color:var(--cream); margin-left:8px; }
        .hero .outline-btn:hover { background:#ffffff14; }
        .hero-art { position:relative; align-self:stretch; min-height:475px; overflow:hidden; background:radial-gradient(circle at 55% 38%, #edf2bd 0 13%, transparent 13.5%), radial-gradient(circle at 58% 42%, #bdcc6e 0 28%, transparent 28.5%), linear-gradient(140deg,#c0d174,#71834e); }
        .hero-art:before, .hero-art:after { content:""; position:absolute; border-radius:50%; border:1px solid #f8f8df77; }
        .hero-art:before { width:320px; height:320px; top:17%; left:15%; }
        .hero-art:after { width:210px; height:210px; top:28%; left:27%; border-width:2px; }
        .hero-stamp { position:absolute; right:12%; bottom:13%; width:108px; height:108px; border-radius:50%; display:grid; place-items:center; text-align:center; padding:20px; background:var(--cream); color:var(--olive); font:600 .78rem/1.1 Georgia,serif; transform:rotate(10deg); }
        .section { padding:92px 0; }
        .section-head { display:flex; justify-content:space-between; align-items:end; gap:20px; margin-bottom:30px; }
        .section-kicker { margin:0 0 8px; color:#849055; text-transform:uppercase; letter-spacing:.12em; font-weight:800; font-size:.72rem; }
        h2 { margin:0; color:var(--olive); font:500 clamp(2rem, 4vw, 3.25rem)/1 Georgia,serif; letter-spacing:-.05em; }
        .section-intro { max-width:350px; margin:0; color:var(--muted); font-size:.94rem; }
        .filters { display:flex; flex-wrap:wrap; gap:9px; margin-bottom:30px; }
        .filter { border:1px solid var(--line); border-radius:100px; padding:10px 17px; background:transparent; color:#737868; font-size:.82rem; }
        .filter.active, .filter:hover { border-color:var(--olive); background:var(--olive); color:var(--cream); }
        .product-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:18px; }
        .product-card { overflow:hidden; border:1px solid var(--line); border-radius:18px; background:var(--white); }
        .product-visual { position:relative; min-height:220px; display:grid; place-items:center; background:linear-gradient(145deg,#e4ebac,#bccb75); color:var(--olive); }
        .product-visual.dessert { background:linear-gradient(145deg,#e7d7bf,#c19b73); color:#553c2e; }
        .product-visual.hampers { background:linear-gradient(145deg,#d2dec4,#8ea77d); }
        .product-icon { font:500 5rem/1 Georgia,serif; opacity:.75; }
        .product-image { width:100%; height:220px; object-fit:cover; }
        .product-category { position:absolute; top:15px; left:15px; padding:5px 10px; border-radius:99px; background:#faf8f3dd; color:var(--olive); font-size:.68rem; font-weight:800; }
        .product-body { padding:19px; }
        .product-body h3 { margin:0 0 6px; color:var(--olive); font:600 1.25rem Georgia,serif; }
        .product-body p { min-height:45px; margin:0 0 16px; color:var(--muted); font-size:.81rem; }
        .product-bottom { display:flex; align-items:center; justify-content:space-between; gap:10px; }
        .price { color:var(--olive); font-weight:800; font-size:.92rem; }
        .add-btn { width:37px; height:37px; display:grid; place-items:center; border:0; border-radius:50%; background:var(--olive); color:var(--pistachio); font-size:1.35rem; }
        .add-btn:hover { background:var(--olive-2); transform:rotate(90deg); }
        .empty { grid-column:1/-1; padding:40px; border:1px dashed #c9ccbc; border-radius:18px; text-align:center; color:var(--muted); }
        .order-area { display:grid; grid-template-columns:1.05fr .95fr; gap:24px; align-items:start; }
        .panel { padding:30px; border-radius:22px; background:var(--white); border:1px solid var(--line); }
        .panel h3 { margin:0 0 22px; color:var(--olive); font:500 1.65rem Georgia,serif; }
        .cart-row { display:grid; grid-template-columns:1fr auto auto; align-items:center; gap:14px; padding:15px 0; border-bottom:1px solid var(--line); }
        .cart-row strong { display:block; color:var(--olive); font:600 1rem Georgia,serif; }
        .cart-row small { color:var(--muted); }
        .qty { width:61px; padding:8px; border:1px solid var(--line); border-radius:8px; text-align:center; }
        .remove { border:0; background:transparent; color:#a16a61; font-size:.8rem; }
        .total-row { display:flex; justify-content:space-between; margin-top:21px; color:var(--olive); font-weight:800; }
        .cart-actions { display:flex; justify-content:flex-end; margin-top:20px; }
        .form-grid { display:grid; gap:14px; }
        label { display:grid; gap:7px; color:#626858; font-size:.78rem; font-weight:700; }
        input, textarea { width:100%; border:1px solid var(--line); border-radius:10px; outline:0; padding:12px 13px; background:#fcfcf9; color:var(--ink); }
        input:focus, textarea:focus { border-color:var(--olive); box-shadow:0 0 0 3px #d5e28866; }
        textarea { min-height:90px; resize:vertical; }
        .checkout-btn { width:100%; margin-top:4px; }
        .notice { margin:18px auto 0; padding:13px 17px; border-radius:11px; font-size:.86rem; }
        .notice.success { background:#e4edbd; color:#3e531f; }
        .notice.error { background:#f4dfd8; color:#7c3e35; }
        footer { padding:35px 0; background:var(--olive); color:#dfe3d3; }
        footer .nav { font-size:.78rem; }
        @media (max-width:800px) { .nav-links { display:none; } .hero { grid-template-columns:1fr; } .hero-copy { padding:52px 30px 35px; } .hero-art { min-height:290px; } .hero-stamp { bottom:10%; } .product-grid { grid-template-columns:repeat(2,1fr); } .order-area { grid-template-columns:1fr; } }
        @media (max-width:520px) { .container { width:min(100% - 28px, 1160px); } .hero-copy { padding:42px 24px 30px; } .hero .outline-btn { margin:9px 0 0; } .section { padding:65px 0; } .section-head { display:block; } .section-intro { margin-top:14px; } .product-grid { grid-template-columns:1fr; } .panel { padding:21px; } .cart-row { grid-template-columns:1fr auto; } .cart-row .remove { grid-column:2; grid-row:1; } }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="container nav">
            <a class="brand" href="index.php"><span class="brand-mark">L</span><span>labites.</span></a>
            <nav class="nav-links" aria-label="Navigasi utama"><a href="#menu">Menu</a><a href="#story">Our story</a><a href="#checkout">Pesan sekarang</a></nav>
            <a class="cart-link" href="#cart" aria-label="Buka keranjang">Keranjang <span class="cart-badge"><?= cart_count() ?></span></a>
        </div>
    </header>

    <main>
        <div class="container">
            <section class="hero" id="story">
                <div class="hero-copy">
                    <p class="eyebrow">Handmade with a little extra love</p>
                    <h1>Sweet moments, made slowly.</h1>
                    <p>Kue kecil, rasa yang hangat, dan cerita yang ingin dibagikan. Temukan manis favoritmu di Labites.</p>
                    <a class="primary-btn" href="#menu">Lihat menu <span aria-hidden="true">→</span></a>
                    <a class="outline-btn" href="#checkout">Pre-order</a>
                </div>
                <div class="hero-art" aria-label="Ilustrasi dekoratif Labites"><div class="hero-stamp">baked<br>for your<br>best days</div></div>
            </section>

            <?php if ($flashMessage): ?>
                <div class="notice <?= e($flashMessage['type']) ?> container" role="status"><?= e($flashMessage['message']) ?></div>
            <?php endif; ?>
            <?php if ($orderSuccess): ?>
                <div class="notice success container" role="status">Pesanan <strong><?= e($orderSuccess['code']) ?></strong> berhasil diterima. Total <?= money($orderSuccess['total']) ?>.</div>
            <?php endif; ?>

            <section class="section" id="menu">
                <div class="section-head"><div><p class="section-kicker">A little sweetness</p><h2>Made for sharing.</h2></div><p class="section-intro">Pilih sesuatu yang dibuat dengan bahan baik dan waktu yang cukup untuk menjadi istimewa.</p></div>
                <div class="filters" aria-label="Filter kategori produk">
                    <?php foreach (CATEGORY_LABELS as $value => $label): ?>
                        <a class="filter <?= $selectedCategory === $value ? 'active' : '' ?>" href="index.php<?= $value === 'semua' ? '' : '?kategori=' . e($value) ?>#menu"><?= e($label) ?></a>
                    <?php endforeach; ?>
                </div>
                <div class="product-grid">
                    <?php if (!$products): ?>
                        <div class="empty">Belum ada menu tersedia untuk kategori ini.</div>
                    <?php endif; ?>
                    <?php foreach ($products as $product): ?>
                        <?php $image = product_image($product['gambar']); ?>
                        <article class="product-card">
                            <div class="product-visual <?= e($product['kategori']) ?>">
                                <?php if ($image): ?><img class="product-image" src="<?= e($image) ?>" alt="<?= e($product['nama']) ?>"><?php else: ?><span class="product-icon" aria-hidden="true"><?= category_icon($product['kategori']) ?></span><?php endif; ?>
                                <span class="product-category"><?= e(CATEGORY_LABELS[$product['kategori']] ?? $product['kategori']) ?></span>
                            </div>
                            <div class="product-body"><h3><?= e($product['nama']) ?></h3><p><?= e($product['deskripsi']) ?></p><div class="product-bottom"><span class="price"><?= money($product['harga']) ?></span><form method="post"><input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="add_to_cart"><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"><button class="add-btn" type="submit" aria-label="Tambah <?= e($product['nama']) ?> ke keranjang">+</button></form></div></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="section" id="checkout" style="padding-top:0;">
                <div class="section-head"><div><p class="section-kicker">Make it yours</p><h2>Ready when you are.</h2></div><p class="section-intro">Isi detail singkat di bawah, lalu kami siapkan pesananmu dengan penuh perhatian.</p></div>
                <div class="order-area">
                    <div class="panel" id="cart"><h3>Your little basket <span style="font-size:.8rem;color:var(--muted)">(<?= cart_count() ?> item)</span></h3>
                        <?php if (!$cartProducts): ?><p style="color:var(--muted);font-size:.9rem;">Keranjangmu masih kosong. Yuk, pilih menu favoritmu.</p><?php else: ?>
                            <form method="post"><input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="update_cart">
                                <?php foreach ($cartProducts as $item): ?><div class="cart-row"><div><strong><?= e($item['nama']) ?></strong><small><?= money($item['harga']) ?> / item</small></div><input class="qty" type="number" min="0" max="99" name="qty[<?= (int) $item['id'] ?>]" value="<?= (int) $item['qty'] ?>" aria-label="Jumlah <?= e($item['nama']) ?>"><div style="text-align:right"><strong><?= money($item['subtotal']) ?></strong><button class="remove" name="remove_product_id" value="<?= (int) $item['id'] ?>" type="submit" formaction="index.php" onclick="this.form.action='index.php'; this.form.querySelector('[name=action]').value='remove_from_cart'; this.form.insertAdjacentHTML('beforeend','<input type=hidden name=product_id value='+this.value+'>')">hapus</button></div></div><?php endforeach; ?>
                                <div class="total-row"><span>Total sementara</span><span><?= money($cartTotal) ?></span></div><div class="cart-actions"><button class="outline-btn" type="submit">Perbarui keranjang</button></div>
                            </form>
                        <?php endif; ?>
                    </div>
                    <div class="panel"><h3>Checkout</h3><form class="form-grid" method="post"><input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="checkout"><label>Nama lengkap<input name="nama_pelanggan" required maxlength="120" autocomplete="name" placeholder="Nama kamu"></label><label>Nomor WhatsApp<input name="no_wa" required maxlength="25" autocomplete="tel" placeholder="08xx-xxxx-xxxx"></label><label>Catatan <span style="font-weight:400;color:var(--muted)">(opsional)</span><textarea name="catatan" maxlength="1000" placeholder="Tanggal ambil, ucapan kartu, atau request lainnya..."></textarea></label><button class="primary-btn checkout-btn" type="submit">Kirim pesanan <?= $cartTotal ? '· ' . money($cartTotal) : '' ?> <span aria-hidden="true">→</span></button></form></div>
                </div>
            </section>
        </div>
    </main>
    <footer><div class="container nav"><span>© <?= date('Y') ?> labites. made with love.</span><span>Pre-order • Handmade • Heartmade</span></div></footer>
</body>
</html>
