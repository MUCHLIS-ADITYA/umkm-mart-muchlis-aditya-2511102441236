<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/functions.php';

if (isset($_SESSION['user'])) {
    redirect(is_admin() ? '../pages/dashboard.php' : '../index.php');
}

$error = '';
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $nameInput = $_POST['name'] ?? '';
    $name = is_string($nameInput) ? trim($nameInput) : '';

    $emailInput = $_POST['email'] ?? '';
    $email = is_string($emailInput) ? trim($emailInput) : '';

    $passwordInput = $_POST['password'] ?? '';
    $password = is_string($passwordInput) ? $passwordInput : '';

    $isValid = $name !== ''
        && mb_strlen($name, 'UTF-8') <= 120
        && filter_var($email, FILTER_VALIDATE_EMAIL)
        && mb_strlen($email, 'UTF-8') <= 150
        && mb_strlen($password, 'UTF-8') >= 8;

    if (!$isValid) {
        $error = 'Lengkapi data dengan benar. Password minimal 8 karakter.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'customer')"
        );

        try {
            $stmt->execute([$name, $email, $hash]);
        } catch (PDOException $exception) {
            $isDuplicateEmail = $exception->getCode() === '23000'
                && (int) ($exception->errorInfo[1] ?? 0) === 1062;

            if (!$isDuplicateEmail) {
                throw $exception;
            }

            $error = 'Email sudah terdaftar.';
        }

        if ($error === '') {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => $pdo->lastInsertId(),
                'name' => $name,
                'email' => $email,
                'role' => 'customer',
            ];

            redirect('../index.php');
        }
    }
}

$pageTitle = 'Daftar Akun';
$base = '../';
include __DIR__ . '/../includes/header.php';
?>
<main class="auth-page">
    <div class="auth-panel">
        <a class="brand" href="../index.php">
            <span class="brand-mark">U</span> UMKM<span>MART.</span>
        </a>

        <div class="auth-heading">
            <span class="eyebrow">GABUNG BERSAMA KAMI</span>
            <h1>Buat akun<br><em>pelanggan.</em></h1>
            <p>Daftar untuk mulai menjelajahi produk lokal.</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" class="form-card">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

            <label>
                Nama lengkap
                <input
                    type="text"
                    name="name"
                    maxlength="120"
                    required
                    value="<?= e($name) ?>"
                    placeholder="Nama kamu"
                    autocomplete="name"
                >
            </label>

            <label>
                Email
                <input
                    type="email"
                    name="email"
                    maxlength="150"
                    required
                    value="<?= e($email) ?>"
                    placeholder="nama@email.com"
                    autocomplete="email"
                >
            </label>

            <label>
                Password
                <input
                    type="password"
                    name="password"
                    minlength="8"
                    required
                    placeholder="Minimal 8 karakter"
                    autocomplete="new-password"
                >
            </label>

            <button class="btn btn-primary btn-full" type="submit">Buat akun</button>
        </form>

        <p class="auth-foot">
            Sudah punya akun? <a href="login.php">Masuk</a>
        </p>
    </div>

    <div class="auth-aside">
        <div class="aside-shape">✳</div>
        <span>LOCAL BUSINESS<br><b>MATTERS.</b></span>
        <p>Belanja dari sekitar, tumbuhkan peluang bersama.</p>
    </div>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
