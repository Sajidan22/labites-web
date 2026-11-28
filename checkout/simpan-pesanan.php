<?php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Pastikan request berasal dari form POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: konfirmasi.php');
    exit;
}

// Pastikan keranjang dan data checkout tersedia
if (
    empty($_SESSION['keranjang']) ||
    empty($_SESSION['checkout'])
) {
    header('Location: index.php');
    exit;
}

// Validasi token CSRF
if (
    empty($_POST['csrf_token']) ||
    empty($_SESSION['csrf_checkout']) ||
    !hash_equals($_SESSION['csrf_checkout'], $_POST['csrf_token'])
) {
    exit('Permintaan tidak valid. Silakan ulangi proses checkout.');
}

$checkout = $_SESSION['checkout'];
$keranjang = $_SESSION['keranjang'];

try {
    $pdo->beginTransaction();

    // Ambil produk dan kunci stok selama transaksi
    $ids = array_keys($keranjang);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $pdo->prepare("
        SELECT id, name, price, stock
        FROM products
        WHERE id IN ($placeholders)
          AND is_active = 1
        FOR UPDATE
    ");
    $stmt->execute($ids);
    $products = $stmt->fetchAll();

    if (count($products) !== count($ids)) {
        throw new Exception('Ada produk yang sudah tidak tersedia.');
    }

    $total = 0;
    $items = [];

    foreach ($products as $product) {
        $id = (int) $product['id'];
        $quantity = (int) ($keranjang[$id] ?? 0);

        if ($quantity < 1 || $quantity > (int) $product['stock']) {
            throw new Exception(
                'Stok produk ' . $product['name'] . ' tidak mencukupi.'
            );
        }

        $subtotal = (float) $product['price'] * $quantity;
        $total += $subtotal;

        $items[] = [
            'id' => $id,
            'name' => $product['name'],
            'price' => $product['price'],
            'quantity' => $quantity,
            'stock_before' => (int) $product['stock'],
            'stock_after' => (int) $product['stock'] - $quantity,
            'subtotal' => $subtotal
        ];
    }

    // Simpan pelanggan
    $stmt = $pdo->prepare("
        INSERT INTO customers (name, phone, email)
        VALUES (?, ?, NULL)
    ");
    $stmt->execute([
        trim($checkout['nama']),
        trim($checkout['whatsapp'])
    ]);

    $customerId = (int) $pdo->lastInsertId();

    // Ambil periode penjualan aktif jika tersedia
    $stmt = $pdo->query("
        SELECT id
        FROM sales_periods
        WHERE status = 'active'
        ORDER BY id DESC
        LIMIT 1
    ");
    $period = $stmt->fetch();
    $periodId = $period ? (int) $period['id'] : null;

    // Buat kode pesanan dan token akses khusus
$orderCode = 'LAB-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));

$accessToken = bin2hex(random_bytes(32));

    // Ongkos kirim sementara Rp0
    $shippingCost = 0;
    $grandTotal = $total + $shippingCost;

    // Simpan pesanan
   $stmt = $pdo->prepare("
    INSERT INTO orders (
        order_code,
        access_token,
        customer_id,
        sales_period_id,
        total_amount,
        shipping_cost,
        grand_total,
        payment_status,
        order_status,
        shipping_address,
        notes,
        stock_deducted
    ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', 'new', ?, ?, 1)
");

$stmt->execute([
    $orderCode,
    $accessToken,
    $customerId,
    $periodId,
    $total,
    $shippingCost,
    $grandTotal,
    trim($checkout['alamat']),
    trim($checkout['catatan'] ?? '')
]);

    $orderId = (int) $pdo->lastInsertId();

    // Simpan rincian produk pesanan dan kurangi stok
    $stmtItem = $pdo->prepare("
        INSERT INTO order_items (
            order_id,
            product_id,
            product_name,
            price,
            quantity,
            subtotal
        ) VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmtStock = $pdo->prepare("
        UPDATE products
        SET stock = stock - ?
        WHERE id = ? AND stock >= ?
    ");

    $stmtStockHistory = $pdo->prepare("
    INSERT INTO stock_movements (
        product_id,
        user_id,
        movement_type,
        quantity,
        stock_before,
        stock_after,
        notes
    ) VALUES (?, NULL, 'sale', ?, ?, ?, ?)
");



    foreach ($items as $item) {
        $stmtItem->execute([
            $orderId,
            $item['id'],
            $item['name'],
            $item['price'],
            $item['quantity'],
            $item['subtotal']
        ]);

        $stmtStock->execute([
            $item['quantity'],
            $item['id'],
            $item['quantity']
        ]);

        if ($stmtStock->rowCount() !== 1) {
            throw new Exception('Gagal memperbarui stok produk.');
        }

        $stmtStockHistory->execute([
        $item['id'],
        $item['quantity'],
        $item['stock_before'],
        $item['stock_after'],
       'Pengurangan stok otomatis dari checkout'
        ]);
    }

    // Buat catatan pembayaran awal
    $stmt = $pdo->prepare("
        INSERT INTO payments (
            order_id,
            payment_method,
            amount,
            payment_status,
            verification_status
        ) VALUES (?, 'SeaBank Transfer', ?, 'pending', 'not_uploaded')
    ");

    $stmt->execute([$orderId, $grandTotal]);

    $pdo->commit();

    // Simpan kode pesanan untuk halaman berikutnya
   $_SESSION['pesanan_berhasil'] = $orderCode;
   $_SESSION['token_pesanan'] = $accessToken;

    unset(
        $_SESSION['keranjang'],
        $_SESSION['checkout'],
        $_SESSION['csrf_checkout']
    );

    header('Location: berhasil.php');
    exit;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Checkout LABITES: ' . $e->getMessage());

    exit(
        'Pesanan belum berhasil dibuat. ' .
        'Silakan kembali dan periksa data checkout. ' .
        '<a href="konfirmasi.php">Kembali</a>'
    );
}
