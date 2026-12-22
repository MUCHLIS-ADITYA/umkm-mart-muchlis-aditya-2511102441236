<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('produk.php');
}

verify_csrf();

$idInput = $_POST['id'] ?? null;
$id = is_string($idInput)
    ? filter_var(
        $idInput,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 4294967295]]
    )
    : false;

if ($id === false) {
    http_response_code(400);
    exit('ID produk tidak valid.');
}

$stmt = $pdo->prepare('SELECT image FROM products WHERE id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    exit('Produk tidak ditemukan.');
}

try {
    $delete = $pdo->prepare('DELETE FROM products WHERE id = ?');
    $delete->execute([$id]);
} catch (PDOException $exception) {
    $driverCode = (int) ($exception->errorInfo[1] ?? 0);

    if ($exception->getCode() === '23000' && $driverCode === 1451) {
        http_response_code(409);
        exit('Produk tidak dapat dihapus karena sudah tercatat dalam pesanan.');
    }

    error_log('Product deletion failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Produk gagal dihapus. Silakan coba lagi.');
}

$image = $product['image'] ?? null;

if (
    is_string($image)
    && preg_match('/\A[a-f0-9]{24}\.(?:jpg|png|webp)\z/', $image) === 1
) {
    $imagePath = __DIR__ . '/../assets/uploads/' . $image;

    if (is_file($imagePath) && !@unlink($imagePath)) {
        error_log('Unable to remove the image for a deleted product.');
    }
}

redirect('produk.php');
