<?php
/**
 * FutsalKota Mataram - Register Page
 */
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// Redirect jika sudah login
if (isLoggedIn()) {
    redirect('/user/dashboard.php');
}

$errors = [];
$old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['password_confirm'] ?? '';

    $old = ['name' => $name, 'email' => $email, 'phone' => $phone];

    // Validasi
    if (empty($name))     $errors[] = 'Nama lengkap wajib diisi.';
    if (strlen($name) < 3) $errors[] = 'Nama minimal 3 karakter.';
    if (empty($email))    $errors[] = 'Email wajib diisi.';
    if (!isValidEmail($email)) $errors[] = 'Format email tidak valid.';
    if (empty($phone))    $errors[] = 'Nomor HP wajib diisi.';
    if (!isValidPhone($phone)) $errors[] = 'Format nomor HP tidak valid.';
    if (empty($password)) $errors[] = 'Password wajib diisi.';
    if (strlen($password) < 6) $errors[] = 'Password minimal 6 karakter.';
    if ($password !== $confirm) $errors[] = 'Konfirmasi password tidak cocok.';

    // Cek duplikat email
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'Email sudah terdaftar. Gunakan email lain atau login.';
        }
    }

    // Register
    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, phone, role, status) VALUES (?, ?, ?, ?, 'user', 'active')");
        $stmt->execute([$name, $email, $hashedPassword, $phone]);

        setFlash('success', 'Registrasi berhasil! Silakan login.');
        redirect('/login.php');
    }
}

$pageTitle = 'Daftar Akun';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar | FutsalKota Mataram</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-logo">
            <div class="logo-icon">⚽</div>
            <h3>Buat Akun Baru</h3>
            <p>Daftar untuk mulai booking lapangan futsal</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?= implode('<br>', array_map('htmlspecialchars', $errors)) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST" action="" id="registerForm">
            <div class="mb-3">
                <label class="form-label"><i class="bi bi-person me-1"></i> Nama Lengkap</label>
                <input type="text" name="name" class="form-control" placeholder="Masukkan nama lengkap"
                       value="<?= htmlspecialchars($old['name'] ?? '') ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label"><i class="bi bi-envelope me-1"></i> Email</label>
                <input type="email" name="email" class="form-control" placeholder="nama@email.com"
                       value="<?= htmlspecialchars($old['email'] ?? '') ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label"><i class="bi bi-phone me-1"></i> Nomor HP</label>
                <input type="text" name="phone" class="form-control" placeholder="08xxxxxxxxxx"
                       value="<?= htmlspecialchars($old['phone'] ?? '') ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label"><i class="bi bi-lock me-1"></i> Password</label>
                <div class="input-group">
                    <input type="password" name="password" class="form-control" id="regPassword"
                           placeholder="Minimal 6 karakter" required minlength="6">
                    <button class="btn btn-outline-secondary" type="button" onclick="togglePass('regPassword', this)">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label"><i class="bi bi-lock-fill me-1"></i> Konfirmasi Password</label>
                <div class="input-group">
                    <input type="password" name="password_confirm" class="form-control" id="regPasswordConfirm"
                           placeholder="Ulangi password" required>
                    <button class="btn btn-outline-secondary" type="button" onclick="togglePass('regPasswordConfirm', this)">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-auth mt-2">
                <i class="bi bi-person-plus me-2"></i> Daftar Sekarang
            </button>
        </form>

        <div class="text-center mt-4">
            <p class="mb-0" style="font-size:0.9rem;color:var(--gray-500);">
                Sudah punya akun?
                <a href="<?= BASE_URL ?>/login.php" style="color:var(--primary);font-weight:600;">Login</a>
            </p>
        </div>

        <div class="text-center mt-3">
            <a href="<?= BASE_URL ?>/index.php" style="color:var(--gray-500);font-size:0.85rem;">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
            </a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePass(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
}
</script>
</body>
</html>
