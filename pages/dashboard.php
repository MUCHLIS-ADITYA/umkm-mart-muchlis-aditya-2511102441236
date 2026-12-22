<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$totalProducts = (int) $pdo
    ->query('SELECT COUNT(*) FROM products')
    ->fetchColumn();
$totalOrders = (int) $pdo
    ->query('SELECT COUNT(*) FROM orders')
    ->fetchColumn();
$pendingOrders = (int) $pdo
    ->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")
    ->fetchColumn();
$revenue = (float) $pdo
    ->query(
        "SELECT COALESCE(SUM(total), 0)
        FROM orders
        WHERE status IN ('confirmed', 'processing', 'completed')"
    )
    ->fetchColumn();
$orders = $pdo
    ->query(
        'SELECT id, customer_name, created_at, total, status
        FROM orders
        ORDER BY created_at DESC
        LIMIT 8'
    )
    ->fetchAll();

$adminName = $_SESSION['user']['name'] ?? '';
$adminName = is_string($adminName) ? $adminName : '';
$adminInitial = $adminName !== ''
    ? mb_strtoupper(mb_substr($adminName, 0, 1, 'UTF-8'), 'UTF-8')
    : '';

$pageTitle = 'Dashboard Admin';
$base = '../';
include __DIR__ . '/../includes/header.php';
?>
<div class="admin-shell">
    <aside class="sidebar">
        <a class="brand" href="../index.php">
            <span class="brand-mark">U</span> UMKM<span>MART.</span>
        </a>
        <span class="side-label">MENU UTAMA</span>
        <a class="side-link active" href="dashboard.php">▦ &nbsp; Dashboard</a>
        <a class="side-link" href="produk.php">▤ &nbsp; Produk</a>
        <a class="side-link" href="kategori.php">◫ &nbsp; Kategori</a>
        <a class="side-link" href="pesanan.php">
            ▧ &nbsp; Pesanan <i><?= $pendingOrders ?></i>
        </a>

        <span class="side-label side-bottom">LAINNYA</span>
        <a class="side-link" href="../index.php">↗ &nbsp; Lihat website</a>
        <a class="side-link" href="../auth/logout.php">⇥ &nbsp; Keluar</a>

        <div class="sidebar-user">
            <div class="user-avatar"><?= e($adminInitial) ?></div>
            <div>
                <b><?= e($adminName) ?></b>
                <small>Administrator</small>
            </div>
        </div>
    </aside>

    <main class="admin-main">
        <header class="admin-top">
            <div>
                <span class="eyebrow">OVERVIEW</span>
                <h1>Dashboard</h1>
                <p>Ringkasan aktivitas toko kamu hari ini.</p>
            </div>
            <a class="btn btn-dark" href="produk.php">+ Tambah produk</a>
        </header>

        <div class="stats-grid">
            <article class="stat-card">
                <span>Total produk</span>
                <b><?= $totalProducts ?></b>
                <small>Produk terdaftar</small>
                <i>▤</i>
            </article>
            <article class="stat-card">
                <span>Total pesanan</span>
                <b><?= $totalOrders ?></b>
                <small>Semua pesanan masuk</small>
                <i>▧</i>
            </article>
            <article class="stat-card">
                <span>Perlu diproses</span>
                <b><?= $pendingOrders ?></b>
                <small>Pesanan menunggu</small>
                <i>◷</i>
            </article>
            <article class="stat-card">
                <span>Omzet terkonfirmasi</span>
                <b class="stat-money"><?= rupiah($revenue) ?></b>
                <small>Dikonfirmasi, diproses, atau selesai</small>
                <i>↗</i>
            </article>
        </div>

        <section class="admin-card">
            <div class="table-heading">
                <div>
                    <h2>Pesanan terbaru</h2>
                    <p>Aktivitas pesanan yang baru masuk.</p>
                </div>
                <a class="text-link" href="pesanan.php">Lihat semua ↗</a>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>No. Pesanan</th>
                            <th>Pelanggan</th>
                            <th>Tanggal</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><b>#<?= e($order['id']) ?></b></td>
                                <td><?= e($order['customer_name']) ?></td>
                                <td><?= e(date('d M Y', strtotime($order['created_at']))) ?></td>
                                <td><?= rupiah($order['total']) ?></td>
                                <td>
                                    <span class="status status-<?= e($order['status']) ?>">
                                        <?= e(ucfirst($order['status'])) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (!$orders): ?>
                            <tr>
                                <td colspan="5" class="table-empty">
                                    Belum ada pesanan masuk.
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
