<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/functions.php';

if (isset($_SESSION['user'])) {
    redirect(is_admin() ? '../pages/dashboard.php' : '../index.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $emailInput = $_POST['email'] ?? '';
    $email = is_string($emailInput) ? trim($emailInput) : '';

    $passwordInput = $_POST['password'] ?? '';
    $password = is_string($passwordInput) ? $passwordInput : '';

    $stmt = $pdo->prepare(
        'SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];

        redirect($user['role'] === 'admin' ? '../pages/dashboard.php' : '../index.php');
    }

    $error = 'Email atau password tidak sesuai.';
}

$pageTitle = 'Masuk Admin';
$base = '../';
include __DIR__ . '/../includes/header.php';
?>
<main class="auth-page">
    <div class="auth-panel">
        <a class="brand" href="../index.php">
            <span class="brand-mark">U</span> UMKM<span>MART.</span>
        </a>

        <div class="auth-heading">
            <span class="eyebrow">AREA PENGELOLA</span>
            <h1>Selamat<br><em>datang kembali.</em></h1>
            <p>Masuk untuk mengelola produk dan pesanan UMKM.</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" class="form-card">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

            <label>
                Email
                <input
                    type="email"
                    name="email"
                    required
                    placeholder="admin@ummart.test"
                    value="<?= e($email) ?>"
                >
            </label>

            <label>
                Password
                <input
                    type="password"
                    name="password"
                    required
                    placeholder="Masukkan password"
                >
            </label>

            <button class="btn btn-primary btn-full" type="submit">
                Masuk ke dashboard
            </button>
        </form>

        <p class="auth-foot">
            Belum punya akun? <a href="register.php">Daftar sebagai pelanggan</a>
        </p>
    </div>

    <div class="auth-aside">
        <div class="aside-shape">U</div>
        <span>YOUR STORE,<br><b>YOUR STORY.</b></span>
        <p>Kelola usaha lokal dengan lebih praktis.</p>
    </div>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
