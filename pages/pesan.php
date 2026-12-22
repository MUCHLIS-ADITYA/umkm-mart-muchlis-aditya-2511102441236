<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/functions.php';

$idInput = $_GET['id'] ?? null;
$id = is_string($idInput)
    ? filter_var(
        $idInput,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 4294967295]]
    )
    : false;

if ($id === false) {
    http_response_code(404);
    exit('Produk tidak ditemukan.');
}

$stmt = $pdo->prepare(
    'SELECT products.id, products.name, products.description, products.price,
        products.stock, products.image, categories.name AS category_name
    FROM products
    JOIN categories ON categories.id = products.category_id
    WHERE products.id = ? AND products.is_active = 1'
);
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    exit('Produk tidak ditemukan.');
}

$error = '';
$success = '';
$user = $_SESSION['user'] ?? null;
$name = is_array($user) && is_string($user['name'] ?? null)
    ? $user['name']
    : '';
$phone = '';
$address = '';
$quantity = '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $nameInput = $_POST['customer_name'] ?? '';
    $name = is_string($nameInput) ? trim($nameInput) : '';

    $phoneInput = $_POST['phone'] ?? '';
    $phone = is_string($phoneInput) ? trim($phoneInput) : '';

    $addressInput = $_POST['address'] ?? '';
    $address = is_string($addressInput) ? trim($addressInput) : '';

    $quantityInput = $_POST['quantity'] ?? '';
    $quantity = is_string($quantityInput) ? $quantityInput : '';
    $validatedQuantity = filter_var(
        $quantity,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 100]]
    );

    if ($name === '' || mb_strlen($name, 'UTF-8') > 120) {
        $error = 'Nama pemesan wajib diisi dan maksimal 120 karakter.';
    } elseif ($phone === '' || mb_strlen($phone, 'UTF-8') > 30) {
        $error = 'Nomor WhatsApp wajib diisi dan maksimal 30 karakter.';
    } elseif ($address === '' || strlen($address) > 65535) {
        $error = 'Alamat pengiriman wajib diisi dan tidak boleh terlalu panjang.';
    } elseif ($validatedQuantity === false) {
        $error = 'Jumlah pesanan minimal 1 dan maksimal 100.';
    } elseif ($validatedQuantity > (int) $product['stock']) {
        $error = 'Stok produk tidak mencukupi.';
    } else {
        $priceParts = explode('.', (string) $product['price'], 2);
        $priceFraction = str_pad($priceParts[1] ?? '', 2, '0');
        $unitPriceCents = ((int) $priceParts[0] * 100)
            + (int) substr($priceFraction, 0, 2);
        $totalCents = $unitPriceCents * $validatedQuantity;

        if ($totalCents > 999999999999) {
            $error = 'Total pesanan melebihi batas. Kurangi jumlah produk.';
        } else {
            $total = intdiv($totalCents, 100)
                . '.'
                . str_pad((string) ($totalCents % 100), 2, '0', STR_PAD_LEFT);

            try {
                $pdo->beginTransaction();

                $order = $pdo->prepare(
                    "INSERT INTO orders (customer_name, phone, address, total, status)
                    VALUES (?, ?, ?, ?, 'pending')"
                );
                $order->execute([$name, $phone, $address, $total]);
                $orderId = $pdo->lastInsertId();

                $item = $pdo->prepare(
                    'INSERT INTO order_items (order_id, product_id, quantity, price)
                    VALUES (?, ?, ?, ?)'
                );
                $item->execute([
                    $orderId,
                    $id,
                    $validatedQuantity,
                    $product['price'],
                ]);

                $stockUpdate = $pdo->prepare(
                    'UPDATE products
                    SET stock = stock - ?
                    WHERE id = ? AND stock >= ? AND is_active = 1'
                );
                $stockUpdate->execute([$validatedQuantity, $id, $validatedQuantity]);

                if ($stockUpdate->rowCount() !== 1) {
                    throw new RuntimeException(
                        'Produk tidak tersedia atau stok berubah. Silakan muat ulang halaman.'
                    );
                }

                $pdo->commit();
                $success = 'Pesanan berhasil dikirim! Nomor pesanan: #'
                    . $orderId
                    . '. Admin akan segera menghubungi kamu.';
            } catch (PDOException $exception) {
                error_log('Order creation failed: ' . $exception->getMessage());
                $error = 'Pesanan gagal diproses. Silakan coba lagi.';
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();
            } finally {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
            }
        }
    }
}

$pageTitle = 'Pesan Produk';
$base = '../';
include __DIR__ . '/../includes/header.php';
?>
<nav class="navbar">
    <div class="container nav-inner">
        <a class="brand" href="../index.php">
            <span class="brand-mark">U</span> UMKM<span>MART.</span>
        </a>
        <a class="text-link" href="../index.php">← Kembali ke katalog</a>
    </div>
</nav>

<main class="order-page container">
    <div class="order-intro">
        <span class="eyebrow">PEMESANAN PRODUK</span>
        <h1>Satu langkah lagi<br><em>menuju produkmu.</em></h1>
        <p>Isi informasi berikut agar penjual dapat memproses pesanan.</p>
    </div>

    <div class="order-layout">
        <section class="order-product">
            <div class="order-photo">
                <?php if ($product['image']): ?>
                    <img
                        src="../assets/uploads/<?= e($product['image']) ?>"
                        alt="<?= e($product['name']) ?>"
                    >
                <?php else: ?>
                    <div class="placeholder-art">
                        <span>✳</span>
                        <small>PRODUK LOKAL</small>
                    </div>
                <?php endif; ?>
            </div>

            <span class="eyebrow"><?= e($product['category_name']) ?></span>
            <h2><?= e($product['name']) ?></h2>
            <p><?= e($product['description']) ?></p>
            <strong><?= rupiah($product['price']) ?></strong>
            <small>Stok tersedia: <?= (int) $product['stock'] ?></small>
        </section>

        <section class="order-form">
            <h2>Detail pemesan</h2>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($success !== ''): ?>
                <div class="alert alert-success"><?= e($success) ?></div>
                <a class="btn btn-primary btn-full" href="../index.php">
                    Kembali ke katalog
                </a>
            <?php else: ?>
                <form method="post" class="form-card">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

                    <label>
                        Nama lengkap
                        <input
                            type="text"
                            name="customer_name"
                            maxlength="120"
                            required
                            value="<?= e($name) ?>"
                            placeholder="Nama penerima"
                            autocomplete="name"
                        >
                    </label>

                    <label>
                        Nomor WhatsApp
                        <input
                            type="tel"
                            name="phone"
                            maxlength="30"
                            required
                            value="<?= e($phone) ?>"
                            placeholder="08xxxxxxxxxx"
                            autocomplete="tel"
                        >
                    </label>

                    <label>
                        Alamat pengiriman
                        <textarea
                            name="address"
                            rows="3"
                            required
                            placeholder="Alamat lengkap penerima"
                        ><?= e($address) ?></textarea>
                    </label>

                    <label>
                        Jumlah
                        <input
                            type="number"
                            name="quantity"
                            min="1"
                            max="100"
                            step="1"
                            value="<?= e($quantity) ?>"
                            required
                        >
                    </label>

                    <div class="order-total">
                        <span>Harga satuan</span>
                        <b><?= rupiah($product['price']) ?></b>
                    </div>

                    <button
                        class="btn btn-primary btn-full"
                        type="submit"
                        <?= (int) $product['stock'] < 1 ? 'disabled' : '' ?>
                    >
                        Kirim pesanan ↗
                    </button>
                    <small class="form-hint">
                        Pembayaran dan konfirmasi akan dikoordinasikan langsung oleh admin.
                    </small>
                </form>
            <?php endif; ?>
        </section>
    </div>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
