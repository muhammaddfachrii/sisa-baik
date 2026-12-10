<?php
/* Langkah 2 + 6: beranda mengambil menu dari database & tombol favorit untuk pembeli. */
require_once __DIR__ . '/lib/menu.php';
require_once __DIR__ . '/lib/favorit.php';

$user   = current_user();
$flash  = flash();
$favIds = ($user && $user['role'] === 'pembeli') ? favorite_menu_ids((int) $user['id']) : [];

// Hanya menu yang bisa dipesan: aktif, stok > 0, belum kedaluwarsa.
$ok = "status = 'aktif' AND stok > 0 AND expires_at > NOW()";
$menus   = db()->query("SELECT * FROM menus WHERE $ok ORDER BY id DESC")->fetchAll();
$segera  = db()->query("SELECT * FROM menus WHERE $ok ORDER BY expires_at ASC LIMIT 3")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sisa Baik: temukan makanan dan minuman surplus dari warung dan kafe terdekat dengan harga lebih murah atau gratis.">
    <title>Sisa Baik</title>

    <link rel="stylesheet" href="bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="dashboard/dashboard.css">
</head>

<body>

    <!-- ===== NAVBAR ===== -->
    <nav class="navbar navbar-expand-lg site-nav sticky-top">
        <div class="container">

            <a class="navbar-brand" href="index.php">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                        <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                    </svg>
                </span>
                <span class="brand-text">Sisa Baik</span>
            </a>

            <!-- Profil / Login + tombol menu (tetap terlihat di mobile) -->
            <div class="d-flex align-items-center gap-2 order-lg-3">
                <a class="profile-btn" href="login/login.php" title="Masuk ke akun" aria-label="Masuk ke akun">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="8" r="4"/>
                        <path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>
                    </svg>
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Buka menu navigasi">
                    <span class="navbar-toggler-icon"></span>
                </button>
            </div>

            <div class="collapse navbar-collapse order-lg-2" id="navbarSupportedContent">
                <ul class="navbar-nav mx-lg-auto mb-3 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link active" aria-current="page" href="index.php">Home</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link" href="#rekomendasi">Rekomendasi</a>
                    </li>
                </ul>

                <!-- Search Bar -->
                <form class="search-form" role="search" id="searchForm">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                    <input class="form-control" type="search" id="searchInput" placeholder="Cari makanan atau toko" aria-label="Cari makanan atau toko">
                </form>
            </div>
        </div>
    </nav>

    <main id="konten">

        <?php if ($flash): ?>
        <div class="container mt-3">
            <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> mb-0" role="alert"><?= e($flash['msg']) ?></div>
        </div>
        <?php endif; ?>

        <!-- ===== HERO ===== -->
        <section class="hero-wrap">
            <div class="container">
                <div class="hero">
                    <div class="row align-items-center g-4 g-lg-5">

                        <!-- Kolom kiri: teks -->
                        <div class="col-lg-6">
                            <span class="eyebrow">Kurangi sisa makanan</span>
                            <h1 class="mb-3">Masih layak,<br>jangan dibuang</h1>
                            <p class="lead-text mb-4">
                                Temukan makanan dan minuman surplus dari warung dan kafe
                                terdekat dengan harga lebih murah atau gratis.
                            </p>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="#tersedia" class="btn btn-orange">Lihat yang tersedia</a>
                                <a href="login/login.php" class="btn btn-ghost">Masuk</a>
                            </div>
                        </div>

                        <!-- Kolom kanan: panel -->
                        <div class="col-lg-6">
                            <div class="deadline-panel">
                                <h2>Segera berakhir</h2>

                                <?php foreach ($segera as $m): ?>
                                <div class="deadline-item">
                                    <div class="deadline-icon" aria-hidden="true"><?= ikon_kategori($m['kategori']) ?></div>
                                    <div class="flex-grow-1">
                                        <p class="title"><a class="text-decoration-none text-reset" href="menu/menu.php?id=<?= (int) $m['id'] ?>"><?= e($m['nama']) ?></a></p>
                                        <p class="meta"><?= e($m['toko']) ?> · <?= e(jarak_text($m['jarak_km'])) ?></p>
                                    </div>
                                    <span class="badge-time"><?= e(sisa_waktu($m['expires_at'])) ?></span>
                                </div>
                                <?php endforeach; ?>
                                <?php if (!$segera): ?>
                                <p class="meta mb-0">Belum ada menu yang segera berakhir.</p>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </section>

        <!-- ===== MENU ===== -->
        <section class="menus-section" id="menus">
            <span id="tersedia" class="anchor-offset"></span>
            <div class="container">

                <div class="section-head" id="rekomendasi">
                    <div>
                        <h2>Rekomendasi untukmu</h2>
                        <p>Pilihan surplus yang masih segar di sekitarmu.</p>
                    </div>

                    <div class="chips" role="group" aria-label="Filter kategori">
                        <button type="button" class="chip active" data-filter="semua">Semua</button>
                        <button type="button" class="chip" data-filter="makanan">Makanan</button>
                        <button type="button" class="chip" data-filter="minuman">Minuman</button>
                        <button type="button" class="chip" data-filter="camilan">Camilan</button>
                        <button type="button" class="chip" data-filter="paketan">Paketan</button>
                    </div>
                </div>

                <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4" id="menuGrid">
<?php foreach ($menus as $m): ?>
                    <?php $sudahFav = in_array((int) $m['id'], $favIds, true); ?>
                    <div class="col" data-category="<?= e($m['kategori']) ?>">
                        <article class="card food-card h-100 position-relative">
                            <?php if ($user && $user['role'] === 'pembeli'): ?>
                            <form method="POST" action="menu/favorit.php" class="position-absolute top-0 end-0 m-2" style="z-index: 3;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="menu_id" value="<?= (int) $m['id'] ?>">
                                <input type="hidden" name="action" value="<?= $sudahFav ? 'remove' : 'add' ?>">
                                <input type="hidden" name="redirect" value="<?= e($_SERVER['REQUEST_URI'] ?? BASE_URL . '/index.php') ?>">
                                <button type="submit" class="btn btn-sm <?= $sudahFav ? 'btn-danger' : 'btn-light' ?>" aria-label="<?= $sudahFav ? 'Hapus favorit' : 'Tambah favorit' ?>" title="<?= $sudahFav ? 'Hapus dari favorit' : 'Simpan ke favorit' ?>">
                                    <?= $sudahFav ? '♥' : '♡' ?>
                                </button>
                            </form>
                            <?php endif; ?>

                            <div class="card-img-wrap">
                                <img src="<?= e(img_url($m['gambar'])) ?>" class="card-img-top" alt="<?= e($m['nama']) ?>" loading="lazy">
                                <span class="price-tag"><?= e(rupiah((int) $m['harga'])) ?></span>
                            </div>
                            <div class="card-body">
                                <h3 class="card-title"><?= e($m['nama']) ?></h3>
                                <p class="card-text"><?= e($m['deskripsi']) ?></p>
                                <div class="card-meta">
                                    <span><?= e($m['toko']) ?></span>
                                    <span class="dot">·</span>
                                    <span><?= e(jarak_text($m['jarak_km'])) ?></span>
                                </div>
                            </div>
                            <a class="stretched-link" href="menu/menu.php?id=<?= (int) $m['id'] ?>" aria-label="Lihat detail <?= e($m['nama']) ?>"></a>
                        </article>
                    </div>
                    <?php endforeach; ?>

                </div>

                <p class="empty-state" id="emptyState" <?= $menus ? 'hidden' : '' ?>><?= $menus ? 'Belum ada hasil yang cocok. Coba kata kunci atau kategori lain.' : 'Belum ada menu tersedia saat ini. Coba lagi nanti.' ?></p>
            </div>
        </section>

    </main>

    <footer class="site-footer">
        <div class="container">
            <span>© 2026 Sisa Baik</span>
            <span>Masih layak, jangan dibuang.</span>
        </div>
    </footer>

    <script src="bootstrap/js/bootstrap.bundle.js"></script>
    <script>
        (function () {
            var chips = document.querySelectorAll('.chip');
            var items = document.querySelectorAll('#menuGrid > .col');
            var input = document.getElementById('searchInput');
            var empty = document.getElementById('emptyState');
            var current = 'semua';

            function apply() {
                var q = (input.value || '').trim().toLowerCase();
                var shown = 0;
                items.forEach(function (el) {
                    var okCat = current === 'semua' || el.dataset.category === current;
                    var okText = !q || el.textContent.toLowerCase().indexOf(q) !== -1;
                    var show = okCat && okText;
                    el.hidden = !show;
                    if (show) shown++;
                });
                empty.hidden = shown !== 0;
            }

            function setFilter(value) {
                current = value;
                chips.forEach(function (c) {
                    c.classList.toggle('active', c.dataset.filter === value);
                });
                apply();
            }

            document.querySelectorAll('[data-filter]').forEach(function (el) {
                el.addEventListener('click', function () { setFilter(el.dataset.filter); });
            });
            input.addEventListener('input', apply);
            document.getElementById('searchForm').addEventListener('submit', function (e) {
                e.preventDefault();
                apply();
                document.getElementById('menus').scrollIntoView({ behavior: 'smooth' });
            });
        })();
    </script>
</body>
</html>
