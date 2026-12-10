<?php
/* login/login.php - masuk ke akun */
require __DIR__ . '/../config/db.php';

/* Halaman tujuan setelah login, per role.
   Nanti di langkah 4, kalau halaman panel sudah jadi .php, cukup ubah di sini. */
const PANEL = [
        'admin'   => '/level/admin/admin.php',
    'donatur' => '/level/donatur/donatur.html',
        'pembeli' => '/level/pembeli/pembeli.php',
];

function ke_panel(string $role): void
{
    header('Location: ' . BASE_URL . (PANEL[$role] ?? '/index.php'));
    exit;
}

/* Sudah login? Langsung ke panelnya */
$user = current_user();
if ($user !== null) {
    ke_panel($user['role']);
}

$error    = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $st = db()->prepare('SELECT id, password, role, status FROM users WHERE username = ?');
        $st->execute([$username]);
        $row = $st->fetch();

        /* Pesan dibuat sama, supaya orang tidak bisa menebak username mana yang ada */
        if (!$row || !password_verify($password, $row['password'])) {
            $error = 'Username atau password salah.';
        } elseif ($row['status'] === 'menunggu') {
            $error = 'Akun donatur kamu masih menunggu verifikasi admin.';
        } elseif ($row['status'] === 'ditolak') {
            $error = 'Pendaftaran akun ini ditolak admin.';
        } elseif ($row['status'] === 'blokir') {
            $error = 'Akun ini diblokir. Hubungi admin Sisa Baik.';
        } else {
            /* Berhasil: buat ID sesi baru, lalu simpan siapa yang login */
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $row['id'];
            ke_panel($row['role']);
        }
    }
}

$flash = flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Masuk ke akun Sisa Baik.">
    <title>Masuk | Sisa Baik</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="../dashboard/dashboard.css">
    <link rel="stylesheet" href="login.css">
</head>

<body>

    <a class="skip-link" href="#konten">Lewati ke konten</a>

    <!-- ===== NAVBAR (sama dengan halaman lain, versi ringkas) ===== -->
    <nav class="navbar site-nav sticky-top">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                        <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                    </svg>
                </span>
                <span class="brand-text">Sisa Baik</span>
            </a>
            <a class="nav-back" href="../index.php">&larr; Kembali ke beranda</a>
        </div>
    </nav>

    <main id="konten" class="auth-page">
        <div class="container">
            <div class="auth-wrap">

                <div class="auth-intro">
                    <span class="eyebrow">Selamat datang kembali</span>
                    <h1>Masuk ke akunmu</h1>
                    <p>Temukan makanan dan minuman surplus terdekat dengan harga lebih murah atau gratis.</p>
                </div>

                <div class="auth-card">

                    <?php if ($flash): ?>
                        <div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['msg']) ?></div>
                    <?php endif; ?>

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form action="login.php" method="POST" novalidate>
                        <?= csrf_field() ?>

                        <div class="field">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" name="username"
                                   value="<?= e($username) ?>"
                                   autocomplete="username" placeholder="Masukkan username" required autofocus>
                        </div>

                        <div class="field">
                            <label for="password" class="form-label">Password</label>
                            <div class="password-box">
                                <input type="password" class="form-control" id="password" name="password"
                                       autocomplete="current-password" placeholder="Masukkan password" required>
                                <button type="button" class="password-toggle" id="togglePassword"
                                        aria-label="Tampilkan password" aria-pressed="false">Tampilkan</button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-orange w-100">Masuk</button>

                        <div class="auth-links">
                            <p>Belum punya akun? <a href="register.php">Daftar di sini</a></p>
                            <p>Lupa password? <a href="#">Reset password</a></p>
                        </div>

                    </form>
                </div>

            </div>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            <span>© 2026 Sisa Baik</span>
            <span>Masih layak, jangan dibuang.</span>
        </div>
    </footer>

    <script src="../bootstrap/js/bootstrap.bundle.js"></script>
    <script>
        (function () {
            var input = document.getElementById('password');
            var btn = document.getElementById('togglePassword');
            btn.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.textContent = show ? 'Sembunyikan' : 'Tampilkan';
                btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
                btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            });
        })();
    </script>
</body>
</html>
