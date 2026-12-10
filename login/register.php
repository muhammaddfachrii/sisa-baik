<?php
/* login/register.php - daftar akun baru (pembeli atau donatur) */
require __DIR__ . '/../config/db.php';

/* Ambil teks dari form dengan aman (kalau bukan teks, dianggap kosong) */
function input(string $key): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

$roles  = ['pembeli', 'donatur'];   // admin TIDAK boleh dipilih dari sini
$errors = [];
$old    = ['nama' => '', 'username' => '', 'email' => '', 'role' => 'pembeli'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $old['nama']     = input('nama');
    $old['username'] = input('username');
    $old['email']    = input('email');
    $old['role']     = input('role');
    $password  = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';
    if (!is_string($password))  { $password = ''; }
    if (!is_string($password2)) { $password2 = ''; }

    /* 1. Cek isian satu per satu */
    if (mb_strlen($old['nama']) < 3 || mb_strlen($old['nama']) > 120) {
        $errors[] = 'Nama harus 3 sampai 120 karakter.';
    }
    if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $old['username'])) {
        $errors[] = 'Username 3 sampai 50 karakter, hanya huruf, angka, dan garis bawah (_).';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 120) {
        $errors[] = 'Format email tidak valid.';
    }
    if (strlen($password) < 8 || strlen($password) > 72) {
        $errors[] = 'Password minimal 8 karakter (maksimal 72).';
    }
    if ($password !== $password2) {
        $errors[] = 'Konfirmasi password tidak sama.';
    }
    if (!in_array($old['role'], $roles, true)) {
        $errors[] = 'Pilih daftar sebagai pembeli atau donatur.';
        $old['role'] = 'pembeli';
    }

    /* 2. Cek username/email sudah dipakai atau belum */
    if (!$errors) {
        $st = db()->prepare('SELECT username, email FROM users WHERE username = ? OR email = ?');
        $st->execute([$old['username'], $old['email']]);
        foreach ($st->fetchAll() as $row) {
            if (strcasecmp($row['username'], $old['username']) === 0) {
                $errors[] = 'Username sudah dipakai, coba yang lain.';
            }
            if (strcasecmp($row['email'], $old['email']) === 0) {
                $errors[] = 'Email sudah terdaftar. Silakan masuk.';
            }
        }
    }

    /* 3. Simpan ke database */
    if (!$errors) {
        $status = $old['role'] === 'donatur' ? 'menunggu' : 'aktif';
        try {
            $st = db()->prepare(
                'INSERT INTO users (username, nama, email, password, role, status) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $st->execute([
                $old['username'],
                $old['nama'],
                $old['email'],
                password_hash($password, PASSWORD_DEFAULT),
                $old['role'],
                $status,
            ]);

            if ($status === 'aktif') {
                flash('success', 'Akun berhasil dibuat. Silakan masuk.');
            } else {
                flash('success', 'Pendaftaran donatur terkirim. Kamu bisa masuk setelah akunmu diverifikasi admin.');
            }
           header('Location: login.php');
            exit;
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {   // dobel karena didaftarkan bersamaan
                $errors[] = 'Username atau email sudah dipakai.';
            } else {
                throw $ex;
            }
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
    <meta name="description" content="Daftar akun Sisa Baik.">
    <title>Daftar | Sisa Baik</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="../dashboard/dashboard.css">
    <link rel="stylesheet" href="login.css">
</head>

<body>

    <a class="skip-link" href="#konten">Lewati ke konten</a>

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
                    <span class="eyebrow">Gabung Sisa Baik</span>
                    <h1>Buat akun baru</h1>
                    <p>Daftar sebagai pembeli untuk memesan makanan surplus, atau sebagai donatur untuk membagikan makanan dari tokomu.</p>
                </div>

                <div class="auth-card">

                    <?php if ($flash): ?>
                        <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
                            <?= e($flash['msg']) ?>
                            <a href="login.php" class="alert-link">Masuk</a>
                        </div>
                    <?php endif; ?>

                    <?php if ($errors): ?>
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= e($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form action="register.php" method="POST" novalidate>
                        <?= csrf_field() ?>

                        <fieldset class="role-choice">
                            <legend>Daftar sebagai</legend>
                            <div class="role-options">
                                <label class="role-option">
                                    <input type="radio" name="role" value="pembeli" <?= $old['role'] === 'pembeli' ? 'checked' : '' ?>>
                                    <strong>Pembeli</strong>
                                    <span>Pesan dan ambil makanan</span>
                                </label>
                                <label class="role-option">
                                    <input type="radio" name="role" value="donatur" <?= $old['role'] === 'donatur' ? 'checked' : '' ?>>
                                    <strong>Donatur</strong>
                                    <span>Bagikan makanan surplus</span>
                                </label>
                            </div>
                            <p class="form-hint">Akun donatur aktif setelah diverifikasi admin.</p>
                        </fieldset>

                        <div class="field">
                            <label for="nama" class="form-label">Nama lengkap / nama toko</label>
                            <input type="text" class="form-control" id="nama" name="nama"
                                   value="<?= e($old['nama']) ?>" autocomplete="name"
                                   placeholder="Contoh: Dewi Lestari" required>
                        </div>

                        <div class="field">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" name="username"
                                   value="<?= e($old['username']) ?>" autocomplete="username"
                                   placeholder="Huruf, angka, atau _" required>
                        </div>

                        <div class="field">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?= e($old['email']) ?>" autocomplete="email"
                                   placeholder="nama@email.com" required>
                        </div>

                        <div class="field">
                            <label for="password" class="form-label">Password</label>
                            <div class="password-box">
                                <input type="password" class="form-control" id="password" name="password"
                                       autocomplete="new-password" placeholder="Minimal 8 karakter" required>
                                <button type="button" class="password-toggle" id="togglePassword"
                                        aria-label="Tampilkan password" aria-pressed="false">Tampilkan</button>
                            </div>
                        </div>

                        <div class="field">
                            <label for="password2" class="form-label">Ulangi password</label>
                            <input type="password" class="form-control" id="password2" name="password2"
                                   autocomplete="new-password" placeholder="Ketik ulang password" required>
                        </div>

                        <button type="submit" class="btn btn-orange w-100">Daftar</button>

                        <div class="auth-links">
                            <p>Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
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
            var inputs = [document.getElementById('password'), document.getElementById('password2')];
            var btn = document.getElementById('togglePassword');
            btn.addEventListener('click', function () {
                var show = inputs[0].type === 'password';
                inputs.forEach(function (el) { el.type = show ? 'text' : 'password'; });
                btn.textContent = show ? 'Sembunyikan' : 'Tampilkan';
                btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
                btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            });
        })();
    </script>
</body>
</html>
