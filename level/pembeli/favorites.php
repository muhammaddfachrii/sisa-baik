<?php
/* Halaman daftar favorit pembeli (Langkah 6, branch be-menu). */
require_once __DIR__ . '/../../lib/favorit.php';
require_once __DIR__ . '/../../lib/menu.php';

$user  = require_role('pembeli');
$flash = flash();
$items = get_favorite_menus_for_buyer((int) $user['id']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Favorit | Sisa Baik</title>

    <link rel="stylesheet" href="../../bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="../../dashboard/dashboard.css">
    <link rel="stylesheet" href="../dashboard/panel.css">
</head>

<body data-title="Favorit">
    <a class="skip-link" href="#konten">Lewati ke konten</a>

    <div class="panel" data-role="pembeli" data-page="favorites" data-user-name="<?= e($user['nama']) ?>" data-user-sub="<?= e(ucfirst($user['role'])) ?>">
        <aside class="sidebar offcanvas-lg offcanvas-start" id="sidebar" tabindex="-1" aria-label="Menu samping"></aside>

        <div class="panel-main">
            <header class="topbar" id="topbar"></header>

            <main class="panel-content" id="konten">
                <div class="page-head">
                    <div>
                        <p>Menu yang kamu simpan untuk nanti.</p>
                    </div>
                    <div class="page-actions">
                        <a href="../../index.php#menus" class="btn btn-sm btn-outline-secondary">Jelajahi menu</a>
                    </div>
                </div>

                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?>" role="alert"><?= e($flash['msg']) ?></div>
                <?php endif; ?>

                <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4">
                    <?php foreach ($items as $m): ?>
                    <?php $harga = (int) $m['harga']; ?>
                    <div class="col">
                        <article class="card food-card h-100 position-relative">
                            <form method="POST" action="../../menu/favorit.php" class="position-relative" style="z-index: 2;" onsubmit="return confirm('Hapus dari favorit?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="menu_id" value="<?= (int) $m['id'] ?>">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="redirect" value="<?= e($_SERVER['REQUEST_URI'] ?? BASE_URL . '/level/pembeli/favorites.php') ?>">
                                <button type="submit" class="fav-remove" aria-label="Hapus <?= e($m['nama']) ?> dari favorit" title="Hapus dari favorit">
                                    <span data-icon="heart" data-size="18"></span>
                                </button>
                            </form>

                            <div class="card-img-wrap">
                                <img src="<?= e('../../' . ltrim((string) ($m['gambar'] ?: 'img/nasikandar.jpg'), '/')) ?>" class="card-img-top" alt="<?= e($m['nama']) ?>" loading="lazy">
                                <span class="price-tag <?= $harga === 0 ? 'free' : '' ?>"><?= e(rupiah($harga)) ?></span>
                            </div>
                            <div class="card-body">
                                <h3 class="card-title"><?= e($m['nama']) ?></h3>
                                <div class="card-meta">
                                    <span><?= e($m['toko']) ?></span>
                                    <span class="dot">·</span>
                                    <span><?= e(jarak_text($m['jarak_km'])) ?></span>
                                </div>
                            </div>
                            <a class="stretched-link" href="../../menu/menu.php?id=<?= (int) $m['id'] ?>" aria-label="Lihat detail <?= e($m['nama']) ?>"></a>
                        </article>
                    </div>
                    <?php endforeach; ?>
                </div>

                <?php if (!$items): ?>
                <p class="empty-state" id="emptyFav">Belum ada favorit. Jelajahi menu di <a href="../../index.php#menus">halaman utama</a>.</p>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="../../bootstrap/js/bootstrap.bundle.js"></script>
    <script src="../dashboard/panel.js"></script>
</body>
</html>
