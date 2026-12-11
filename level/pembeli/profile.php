<?php
/* level/pembeli/profile.php - profil dan ganti password pembeli (menggantikan profile.html) */
require_once __DIR__ . '/../../lib/akun.php';

$user  = require_role('pembeli');
$akun  = proses_akun($user);   // memproses form kalau tombol Simpan / Ganti password ditekan
$flash = flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Profil | Sisa Baik</title>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">

    <link rel="stylesheet" href="../../bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="../../dashboard/dashboard.css">
    <link rel="stylesheet" href="../dashboard/panel.css">
</head>

<body data-title="Profil">
    <a class="skip-link" href="#konten">Lewati ke konten</a>

    <div class="panel" data-role="pembeli" data-page="profile"
         data-user-name="<?= e($user['nama']) ?>" data-user-sub="<?= e(ucfirst($user['role'])) ?>">
        <aside class="sidebar offcanvas-lg offcanvas-start" id="sidebar" tabindex="-1" aria-label="Menu samping"></aside>

        <div class="panel-main">
            <header class="topbar" id="topbar"></header>

            <main class="panel-content" id="konten">

                <?php if ($flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['msg']) ?></div>
                <?php endif; ?>

                <div class="page-head">
                    <div>
                        <p>Kelola data akun dan keamanan. Username: <strong>@<?= e($user['username']) ?></strong></p>
                    </div>
                    <div class="page-actions"></div>
                </div>
                <div class="grid-2 equal">
                <section class="panel-card ">
                    <div class="panel-card-head"><h2>Data diri</h2></div>
                <?= kotak_error($akun['profil']) ?>
                <form method="post" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="form" value="profil">
                    <div class="field"><label class="form-label" for="nama">Nama lengkap</label><input type="text" class="form-control" id="nama" name="nama" value="<?= e($akun['old']['nama']) ?>" required></div>
                    <div class="field"><label class="form-label" for="email">Email</label><input type="email" class="form-control" id="email" name="email" value="<?= e($akun['old']['email']) ?>" required></div>
                    <div class="form-actions"><button type="submit" class="btn btn-orange">Simpan</button></div>
                </form>
                </section>
                <section class="panel-card ">
                    <div class="panel-card-head"><h2>Ganti password</h2></div>
                <?= kotak_error($akun['password']) ?>
                <form method="post" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="form" value="password">
                    <div class="field"><label class="form-label" for="password_old">Password saat ini</label><input type="password" class="form-control" id="password_old" name="password_old" autocomplete="current-password" required></div>
                    <div class="field"><label class="form-label" for="password_new">Password baru</label><input type="password" class="form-control" id="password_new" name="password_new" autocomplete="new-password" required minlength="8"><div class="form-text">Minimal 8 karakter.</div></div>
                    <div class="field"><label class="form-label" for="password_confirm">Ulangi password baru</label><input type="password" class="form-control" id="password_confirm" name="password_confirm" autocomplete="new-password" required></div>
                    <div class="form-actions"><button type="submit" class="btn btn-orange">Ganti password</button></div>
                </form>
                </section>
                </div>
            </main>
        </div>
    </div>

    <script src="../../bootstrap/js/bootstrap.bundle.js"></script>
    <script src="../dashboard/panel.js"></script>
</body>
</html>
