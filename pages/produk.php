<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$queryInput = $_GET['q'] ?? '';
$query = is_string($queryInput) ? trim($queryInput) : '';

$stmt = $pdo->prepare(
    'SELECT products.id, products.name, products.image, products.price,
        products.stock, products.is_active, categories.name AS category_name
    FROM products
    JOIN categories ON categories.id = products.category_id
    WHERE products.name LIKE ?
    ORDER BY products.created_at DESC'
);
$stmt->execute(['%' . $query . '%']);
$products = $stmt->fetchAll();

$pageTitle = 'Kelola Produk';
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
        <a class="side-link active" href="produk.php">▤ &nbsp; Produk</a>
        <a class="side-link" href="kategori.php">◫ &nbsp; Kategori</a>
        <a class="side-link" href="pesanan.php">▧ &nbsp; Pesanan</a>

        <span class="side-label side-bottom">LAINNYA</span>
        <a class="side-link" href="../index.php">↗ &nbsp; Lihat website</a>
        <a class="side-link" href="../auth/logout.php">⇥ &nbsp; Keluar</a>
    </aside>

    <main class="admin-main">
        <header class="admin-top">
            <div>
                <span class="eyebrow">INVENTARIS TOKO</span>
                <h1>Kelola produk</h1>
                <p>Atur katalog dan informasi produk UMKM.</p>
            </div>
            <a class="btn btn-primary" href="tambah.php">+ Tambah produk</a>
        </header>

        <section class="admin-card">
            <div class="table-heading">
                <div>
                    <h2>Daftar produk</h2>
                    <p><?= count($products) ?> produk ditemukan.</p>
                </div>

                <form class="admin-search" method="get">
                    <input
                        type="search"
                        name="q"
                        value="<?= e($query) ?>"
                        placeholder="Cari produk..."
                        aria-label="Cari nama produk"
                    >
                    <button class="btn btn-dark" type="submit">Cari</button>
                </form>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <?php
                            $isActive = (int) $product['is_active'] === 1;
                            $statusClass = $isActive ? 'status-completed' : 'status-cancelled';
                            $statusLabel = $isActive ? 'Aktif' : 'Nonaktif';
                            ?>
                            <tr>
                                <td>
                                    <div class="table-product">
                                        <?php if (!empty($product['image'])): ?>
                                            <img
                                                src="../assets/uploads/<?= e($product['image']) ?>"
                                                alt="<?= e($product['name']) ?>"
                                            >
                                        <?php else: ?>
                                            <span class="mini-placeholder" aria-hidden="true">✳</span>
                                        <?php endif; ?>
                                        <b><?= e($product['name']) ?></b>
                                    </div>
                                </td>
                                <td><?= e($product['category_name']) ?></td>
                                <td><?= rupiah($product['price']) ?></td>
                                <td><?= (int) $product['stock'] ?></td>
                                <td>
                                    <span class="status <?= e($statusClass) ?>">
                                        <?= e($statusLabel) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-links">
                                        <a href="edit.php?id=<?= e($product['id']) ?>">Edit</a>
                                        <form
                                            method="post"
                                            action="hapus.php"
                                            onsubmit="return confirm('Hapus produk ini?')"
                                        >
                                            <input
                                                type="hidden"
                                                name="csrf"
                                                value="<?= e(csrf_token()) ?>"
                                            >
                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= e($product['id']) ?>"
                                            >
                                            <button type="submit">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (!$products): ?>
                            <tr>
                                <td colspan="6" class="table-empty">
                                    <?php if ($query !== ''): ?>
                                        Produk dengan kata kunci “<?= e($query) ?>” tidak ditemukan.
                                        <a class="text-link" href="produk.php">Reset pencarian</a>
                                    <?php else: ?>
                                        Belum ada produk. Tambahkan produk pertama kamu.
                                    <?php endif; ?>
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
