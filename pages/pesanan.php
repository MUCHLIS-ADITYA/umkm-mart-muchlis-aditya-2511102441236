<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$allowedStatuses = [
    'pending',
    'confirmed',
    'processing',
    'completed',
    'cancelled',
];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $idInput = $_POST['id'] ?? null;
    $orderId = is_string($idInput)
        ? filter_var(
            $idInput,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 4294967295]]
        )
        : false;

    $statusInput = $_POST['status'] ?? null;
    $status = is_string($statusInput) ? $statusInput : '';

    if ($orderId === false) {
        $error = 'ID pesanan tidak valid.';
    } elseif (!in_array($status, $allowedStatuses, true)) {
        $error = 'Status pesanan tidak valid.';
    } else {
        try {
            $exists = $pdo->prepare('SELECT id FROM orders WHERE id = ?');
            $exists->execute([$orderId]);

            if ($exists->fetchColumn() === false) {
                $error = 'Pesanan tidak ditemukan.';
            } else {
                $update = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
                $update->execute([$status, $orderId]);
                redirect('pesanan.php');
            }
        } catch (PDOException $exception) {
            error_log('Order status update failed: ' . $exception->getMessage());
            $error = 'Status pesanan gagal diperbarui. Silakan coba lagi.';
        }
    }
}

$orders = $pdo
    ->query(
        "SELECT orders.id, orders.customer_name, orders.phone, orders.address,
            orders.total, orders.status, orders.created_at,
            (
                SELECT GROUP_CONCAT(
                    CONCAT(products.name, ' × ', order_items.quantity)
                    ORDER BY order_items.id
                    SEPARATOR ', '
                )
                FROM order_items
                JOIN products ON products.id = order_items.product_id
                WHERE order_items.order_id = orders.id
            ) AS items
        FROM orders
        ORDER BY orders.created_at DESC"
    )
    ->fetchAll();

$pageTitle = 'Pesanan Masuk';
$base = '../';
include __DIR__ . '/../includes/header.php';
?>
<div class="admin-shell">
    <aside class="sidebar">
        <a class="brand" href="../index.php">
            <span class="brand-mark">U</span> UMKM<span>MART.</span>
        </a>
        <span class="side-label">MENU UTAMA</span>
        <a class="side-link" href="dashboard.php">▦ &nbsp; Dashboard</a>
        <a class="side-link" href="produk.php">▤ &nbsp; Produk</a>
        <a class="side-link" href="kategori.php">◫ &nbsp; Kategori</a>
        <a class="side-link active" href="pesanan.php">▧ &nbsp; Pesanan</a>
        <a class="side-link" href="../auth/logout.php">⇥ &nbsp; Keluar</a>
    </aside>

    <main class="admin-main">
        <header class="admin-top">
            <div>
                <span class="eyebrow">TRANSAKSI TOKO</span>
                <h1>Pesanan masuk</h1>
                <p>Periksa detail dan perbarui status pesanan pelanggan.</p>
            </div>
        </header>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <section class="admin-card">
            <div class="table-heading">
                <div>
                    <h2>Semua pesanan</h2>
                    <p><?= count($orders) ?> pesanan tercatat.</p>
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Pesanan</th>
                            <th>Pelanggan</th>
                            <th>Produk</th>
                            <th>Kontak & alamat</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>
                                    <b>#<?= e($order['id']) ?></b>
                                    <small>
                                        <?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?>
                                    </small>
                                </td>
                                <td><?= e($order['customer_name']) ?></td>
                                <td><?= e($order['items'] ?? '-') ?></td>
                                <td>
                                    <?= e($order['phone']) ?>
                                    <small><?= e($order['address']) ?></small>
                                </td>
                                <td><?= rupiah($order['total']) ?></td>
                                <td>
                                    <form method="post" class="status-form">
                                        <input
                                            type="hidden"
                                            name="csrf"
                                            value="<?= e(csrf_token()) ?>"
                                        >
                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= e($order['id']) ?>"
                                        >
                                        <select
                                            name="status"
                                            aria-label="Status pesanan #<?= e($order['id']) ?>"
                                            onchange="this.form.submit()"
                                        >
                                            <?php foreach ($allowedStatuses as $statusOption): ?>
                                                <option
                                                    value="<?= e($statusOption) ?>"
                                                    <?= $order['status'] === $statusOption ? 'selected' : '' ?>
                                                >
                                                    <?= e(ucfirst($statusOption)) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (!$orders): ?>
                            <tr>
                                <td colspan="6" class="table-empty">
                                    Belum ada pesanan yang masuk.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
