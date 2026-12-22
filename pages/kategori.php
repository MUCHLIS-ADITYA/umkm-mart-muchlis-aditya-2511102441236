<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$error = '';
$newCategoryName = '';
$editedCategoryId = null;
$editedCategoryName = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $actionInput = $_POST['action'] ?? '';
    $action = is_string($actionInput) ? $actionInput : '';

    if ($action === 'add' || $action === 'edit') {
        $nameInput = $_POST['name'] ?? '';
        $name = is_string($nameInput) ? trim($nameInput) : '';

        if ($action === 'add') {
            $newCategoryName = $name;
        } else {
            $idInput = $_POST['id'] ?? null;
            $editedCategoryId = is_string($idInput)
                ? filter_var(
                    $idInput,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1, 'max_range' => 4294967295]]
                )
                : false;
            $editedCategoryName = $name;
        }

        if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
            $error = 'Nama kategori harus diisi dan maksimal 100 karakter.';
        } elseif ($action === 'edit' && $editedCategoryId === false) {
            $error = 'ID kategori tidak valid.';
        } else {
            try {
                if ($action === 'add') {
                    $stmt = $pdo->prepare('INSERT INTO categories (name) VALUES (?)');
                    $stmt->execute([$name]);
                } else {
                    $exists = $pdo->prepare('SELECT id FROM categories WHERE id = ?');
                    $exists->execute([$editedCategoryId]);

                    if ($exists->fetchColumn() === false) {
                        $error = 'Kategori tidak ditemukan.';
                    } else {
                        $stmt = $pdo->prepare(
                            'UPDATE categories SET name = ? WHERE id = ?'
                        );
                        $stmt->execute([$name, $editedCategoryId]);
                    }
                }

                if ($error === '') {
                    redirect('kategori.php');
                }
            } catch (PDOException $exception) {
                $driverCode = (int) ($exception->errorInfo[1] ?? 0);

                if ($exception->getCode() === '23000' && $driverCode === 1062) {
                    $error = 'Nama kategori sudah digunakan.';
                } else {
                    error_log('Category save failed: ' . $exception->getMessage());
                    $error = 'Kategori gagal disimpan. Silakan coba lagi.';
                }
            }
        }
    } elseif ($action === 'delete') {
        $idInput = $_POST['id'] ?? null;
        $id = is_string($idInput)
            ? filter_var(
                $idInput,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 4294967295]]
            )
            : false;

        if ($id === false) {
            $error = 'ID kategori tidak valid.';
        } else {
            try {
                $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
                $stmt->execute([$id]);

                if ($stmt->rowCount() === 0) {
                    $error = 'Kategori tidak ditemukan.';
                } else {
                    redirect('kategori.php');
                }
            } catch (PDOException $exception) {
                $driverCode = (int) ($exception->errorInfo[1] ?? 0);

                if ($exception->getCode() === '23000' && $driverCode === 1451) {
                    $error = 'Kategori tidak dapat dihapus karena masih digunakan produk.';
                } else {
                    error_log('Category deletion failed: ' . $exception->getMessage());
                    $error = 'Kategori gagal dihapus. Silakan coba lagi.';
                }
            }
        }
    } else {
        $error = 'Permintaan tidak valid.';
    }
}

$categories = $pdo
    ->query(
        'SELECT categories.id, categories.name, COUNT(products.id) AS product_count
        FROM categories
        LEFT JOIN products ON products.category_id = categories.id
        GROUP BY categories.id, categories.name
        ORDER BY categories.name'
    )
    ->fetchAll();

$pageTitle = 'Kelola Kategori';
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
        <a class="side-link active" href="kategori.php">◫ &nbsp; Kategori</a>
        <a class="side-link" href="pesanan.php">▧ &nbsp; Pesanan</a>
        <a class="side-link" href="../auth/logout.php">⇥ &nbsp; Keluar</a>
    </aside>

    <main class="admin-main">
        <header class="admin-top">
            <div>
                <span class="eyebrow">PENGELOMPOKAN PRODUK</span>
                <h1>Kelola kategori</h1>
                <p>Atur kategori untuk memudahkan pengunjung menemukan produk.</p>
            </div>
        </header>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <div class="category-layout">
            <section class="admin-card">
                <h2>Tambah kategori</h2>
                <form method="post" class="form-card">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="add">

                    <label>
                        Nama kategori
                        <input
                            type="text"
                            name="name"
                            maxlength="100"
                            required
                            placeholder="Contoh: Makanan & Minuman"
                            value="<?= e($newCategoryName) ?>"
                        >
                    </label>

                    <button class="btn btn-primary" type="submit">Tambah kategori</button>
                </form>
            </section>

            <section class="admin-card">
                <div class="table-heading">
                    <div>
                        <h2>Daftar kategori</h2>
                        <p><?= count($categories) ?> kategori terdaftar.</p>
                    </div>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Nama kategori</th>
                                <th>Jumlah produk</th>
                                <th>Ubah nama</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $category): ?>
                                <?php
                                $editName = $category['name'];
                                if (
                                    $editedCategoryId === (int) $category['id']
                                    && $editedCategoryName !== null
                                ) {
                                    $editName = $editedCategoryName;
                                }
                                ?>
                                <tr>
                                    <td><b><?= e($category['name']) ?></b></td>
                                    <td><?= (int) $category['product_count'] ?> produk</td>
                                    <td>
                                        <form method="post" class="category-edit">
                                            <input
                                                type="hidden"
                                                name="csrf"
                                                value="<?= e(csrf_token()) ?>"
                                            >
                                            <input type="hidden" name="action" value="edit">
                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= e($category['id']) ?>"
                                            >
                                            <input
                                                type="text"
                                                name="name"
                                                maxlength="100"
                                                required
                                                value="<?= e($editName) ?>"
                                            >
                                            <button type="submit">Simpan</button>
                                        </form>
                                    </td>
                                    <td>
                                        <form
                                            method="post"
                                            onsubmit="return confirm('Hapus kategori ini?')"
                                        >
                                            <input
                                                type="hidden"
                                                name="csrf"
                                                value="<?= e(csrf_token()) ?>"
                                            >
                                            <input type="hidden" name="action" value="delete">
                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= e($category['id']) ?>"
                                            >
                                            <button class="danger-link" type="submit">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if (!$categories): ?>
                                <tr>
                                    <td colspan="4" class="table-empty">
                                        Belum ada kategori.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
