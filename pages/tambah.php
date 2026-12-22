<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$error = '';
$name = '';
$description = '';
$price = '';
$stock = '0';
$categoryId = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $nameInput = $_POST['name'] ?? '';
    $name = is_string($nameInput) ? trim($nameInput) : '';

    $descriptionInput = $_POST['description'] ?? '';
    $description = is_string($descriptionInput) ? trim($descriptionInput) : '';

    $priceInput = $_POST['price'] ?? '';
    $price = is_string($priceInput) ? trim($priceInput) : '';

    $stockInput = $_POST['stock'] ?? '';
    $stock = is_string($stockInput) ? $stockInput : '';

    $categoryInput = $_POST['category_id'] ?? '';
    $categoryId = is_string($categoryInput) ? $categoryInput : '';

    $validPriceFormat = preg_match('/\A\d+(?:\.\d{1,2})?\z/', $price) === 1;
    $priceAmount = $validPriceFormat ? (float) $price : 0;
    $validatedStock = filter_var(
        $stock,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 0, 'max_range' => 2147483647]]
    );
    $validatedCategoryId = filter_var(
        $categoryId,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($name === '' || mb_strlen($name, 'UTF-8') > 160) {
        $error = 'Nama produk wajib diisi dan maksimal 160 karakter.';
    } elseif (strlen($description) > 65535) {
        $error = 'Deskripsi produk terlalu panjang.';
    } elseif (
        !$validPriceFormat
        || $priceAmount <= 0
        || $priceAmount > 9999999999.99
    ) {
        $error = 'Harga produk tidak valid.';
    } elseif ($validatedStock === false) {
        $error = 'Stok produk harus berupa angka bulat 0 sampai 2147483647.';
    } elseif ($validatedCategoryId === false) {
        $error = 'Pilih kategori yang valid.';
    } else {
        $image = null;
        $saved = false;

        try {
            $categoryCheck = $pdo->prepare('SELECT id FROM categories WHERE id = ?');
            $categoryCheck->execute([$validatedCategoryId]);

            if ($categoryCheck->fetchColumn() === false) {
                throw new RuntimeException('Pilih kategori yang tersedia.');
            }

            $image = upload_image($_FILES['image'] ?? []);
            $stmt = $pdo->prepare(
                'INSERT INTO products
                    (category_id, name, description, price, stock, image, is_active)
                VALUES (?, ?, ?, ?, ?, ?, 1)'
            );
            $stmt->execute([
                $validatedCategoryId,
                $name,
                $description,
                $price,
                $validatedStock,
                $image,
            ]);
            $saved = true;
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        } catch (PDOException $exception) {
            error_log('Product creation failed: ' . $exception->getMessage());
            $error = 'Produk gagal disimpan. Periksa kembali data dan coba lagi.';
        } finally {
            if (!$saved && $image !== null) {
                $imagePath = __DIR__ . '/../assets/uploads/' . $image;

                if (is_file($imagePath) && !@unlink($imagePath)) {
                    error_log('Unable to remove an uploaded image after a failed product creation.');
                }
            }
        }

        if ($saved) {
            redirect('produk.php');
        }
    }
}

$pageTitle = 'Tambah Produk';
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
        <a class="side-link" href="../auth/logout.php">⇥ &nbsp; Keluar</a>
    </aside>

    <main class="admin-main">
        <header class="admin-top">
            <div>
                <span class="eyebrow">KATALOG TOKO</span>
                <h1>Tambah produk</h1>
                <p>Masukkan detail produk baru.</p>
            </div>
            <a class="text-link" href="produk.php">← Kembali</a>
        </header>

        <section class="admin-card form-admin">
            <h2>Informasi produk</h2>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if (!$categories): ?>
                <div class="alert alert-error">
                    Buat kategori sebelum menambahkan produk.
                    <a href="kategori.php">Kelola kategori</a>
                </div>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data" class="form-card">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

                <label>
                    Nama produk
                    <input
                        type="text"
                        name="name"
                        maxlength="160"
                        required
                        value="<?= e($name) ?>"
                    >
                </label>

                <label>
                    Kategori
                    <select name="category_id" required>
                        <option value="">Pilih kategori</option>
                        <?php foreach ($categories as $category): ?>
                            <option
                                value="<?= e($category['id']) ?>"
                                <?= $categoryId === (string) $category['id'] ? 'selected' : '' ?>
                            >
                                <?= e($category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <div class="form-row">
                    <label>
                        Harga (Rp)
                        <input
                            type="number"
                            name="price"
                            min="1"
                            max="9999999999.99"
                            step="0.01"
                            required
                            value="<?= e($price) ?>"
                        >
                    </label>

                    <label>
                        Stok
                        <input
                            type="number"
                            name="stock"
                            min="0"
                            max="2147483647"
                            step="1"
                            required
                            value="<?= e($stock) ?>"
                        >
                    </label>
                </div>

                <label>
                    Deskripsi
                    <textarea
                        name="description"
                        rows="4"
                        maxlength="65535"
                    ><?= e($description) ?></textarea>
                </label>

                <label>
                    Foto produk
                    <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp">
                    <small class="form-hint">
                        Format JPG, PNG, WEBP. Maksimal 2 MB.
                    </small>
                </label>

                <button
                    class="btn btn-primary"
                    type="submit"
                    <?= !$categories ? 'disabled' : '' ?>
                >
                    Simpan produk
                </button>
            </form>
        </section>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
