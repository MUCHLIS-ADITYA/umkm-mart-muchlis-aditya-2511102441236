<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rupiah($value): string
{
    return 'Rp ' . number_format((float) $value, 0, ',', '.');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function is_admin(): bool
{
    $user = $_SESSION['user'] ?? null;

    return is_array($user) && ($user['role'] ?? null) === 'admin';
}

function require_admin(): void
{
    if (!is_admin()) {
        redirect('../auth/login.php');
    }
}

function csrf_token(): string
{
    $token = $_SESSION['csrf'] ?? null;

    if (!is_string($token) || $token === '') {
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf'] = $token;
    }

    return $token;
}

function verify_csrf(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }

    $sessionToken = $_SESSION['csrf'] ?? null;
    $submittedToken = $_POST['csrf'] ?? null;

    if (
        !is_string($sessionToken)
        || !is_string($submittedToken)
        || !hash_equals($sessionToken, $submittedToken)
    ) {
        http_response_code(403);
        exit('Permintaan tidak valid. Silakan muat ulang halaman.');
    }
}

function upload_image(array $file): ?string
{
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload gambar gagal.');
    }

    $temporaryPath = $file['tmp_name'] ?? null;
    $size = $file['size'] ?? null;

    if (
        !is_string($temporaryPath)
        || $temporaryPath === ''
        || !is_uploaded_file($temporaryPath)
        || !is_int($size)
        || $size < 0
    ) {
        throw new RuntimeException('Upload gambar gagal.');
    }

    if ($size > 2 * 1024 * 1024) {
        throw new RuntimeException('Ukuran gambar maksimal 2 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($temporaryPath);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!is_string($mime) || !isset($allowed[$mime])) {
        throw new RuntimeException('Format gambar harus JPG, PNG, atau WEBP.');
    }

    $name = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    $destination = __DIR__ . '/../assets/uploads/' . $name;

    if (!move_uploaded_file($temporaryPath, $destination)) {
        throw new RuntimeException('Gambar tidak dapat disimpan.');
    }

    return $name;
}
