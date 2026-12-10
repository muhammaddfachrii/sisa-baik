<?php
/* Langkah 2 + 3 + 6: detail menu dari database, tombol Beli Sekarang & Favorit.
 * Alamat: menu/menu.php?id=... */
require_once __DIR__ . '/../lib/menu.php';
require_once __DIR__ . '/../lib/favorit.php';

$user      = current_user();
$flash     = flash();
$isPembeli = $user && $user['role'] === 'pembeli';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$m  = null;
if ($id) {
    $st = db()->prepare('SELECT * FROM menus WHERE id = ?');
    $st->execute([$id]);
    $m = $st->fetch() ?: null;
}
if (!$m) {
    http_response_code(404);
}
$bisa = $m && menu_orderable($m);
$alasan = '';
if ($m && !$bisa) {
    if ($m['status'] !== 'aktif')                          $alasan = 'Menu ini sedang tidak tersedia.';
    elseif (strtotime($m['expires_at']) <= time())         $alasan = 'Batas waktu ambil menu ini sudah lewat.';
    else                                                   $alasan = 'Stok menu ini sudah habis.';
}
$isFav = ($isPembeli && $m) ? is_favorite_menu((int) $user['id'], (int) $m['id']) : false;
$judul = $m ? $m['nama'] : 'Menu tidak ditemukan';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($m ? $m['nama'] . ' dari ' . $m['toko'] . ' di Sisa Baik.' : 'Menu tidak ditemukan di Sisa Baik.') ?>">
    <title><?= e($judul) ?> | Sisa Baik</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="../dashboard/dashboard.css">
</head>

<body>

    <a class="skip-link" href="#konten">Lewati ke konten</a>

    <!-- ===== NAVBAR ===== -->
    <nav class="navbar navbar-expand-lg site-nav sticky-top">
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

            <div class="d-flex align-items-center gap-2 order-lg-3">
                <a class="profile-btn" href="../login/login.php" title="Masuk ke akun" aria-label="Masuk ke akun">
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
                <ul class="navbar-nav me-lg-auto mb-3 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" aria-current="page" href="../index.php#menus">Rekomendasi</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Kategori
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="../index.php#menus">Makanan</a></li>
                            <li><a class="dropdown-item" href="../index.php#menus">Minuman</a></li>
                            <li><a class="dropdown-item" href="../index.php#menus">Camilan</a></li>
                            <li><a class="dropdown-item" href="../index.php#menus">Paketan</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main id="konten" class="product-page">
        <div class="container">

            <!-- Breadcrumb -->
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="../index.php">Home</a></li>
                    <li class="breadcrumb-item"><a href="../index.php#menus">Rekomendasi</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= e($judul) ?></li>
                </ol>
            </nav>

            <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?>" role="alert"><?= e($flash['msg']) ?></div>
            <?php endif; ?>

            <?php if (!$m): ?>
            <section class="product">
                <div class="product-card text-center">
                    <h1 class="product-title">Menu tidak ditemukan</h1>
                    <p>Menu yang kamu cari tidak ada atau sudah dihapus.</p>
                    <a href="../index.php#menus" class="btn btn-orange">Kembali ke daftar</a>
                </div>
            </section>
            <?php else: ?>
            <!-- ===== PRODUCT ===== -->
            <section class="product">
                <div class="row g-4 g-lg-5 align-items-start">

                    <!-- Foto -->
                    <div class="col-lg-6">
                        <div class="product-photo">
                            <img src="<?= e(img_url($m['gambar'])) ?>" alt="<?= e($m['nama']) ?>">
                        </div>
                    </div>

                    <!-- Info & pembelian -->
                    <div class="col-lg-6">
                        <div class="product-card">
                            <span class="eyebrow"><?= e(ucfirst($m['kategori'])) ?></span>
                            <h1 class="product-title"><?= e($m['nama']) ?></h1>
                            <p class="product-store">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 9l1-5h16l1 5"/><path d="M4 9v11h16V9"/><path d="M9 20v-6h6v6"/>
                                </svg>
                                <?= e($m['toko']) ?> · <?= e(jarak_text($m['jarak_km'])) ?>
                            </p>

                            <p class="product-price" id="unitPrice" data-price="<?= (int) $m['harga'] ?>"><?= e(rupiah((int) $m['harga'])) ?></p>
                            <p class="text-muted small">Sisa stok: <?= (int) $m['stok'] ?> · Ambil sebelum <?= e(date('d/m/Y H:i', strtotime($m['expires_at']))) ?></p>

                            <?php if ($bisa): ?>
                            <div class="buy-row">
                                <div class="qty" role="group" aria-label="Jumlah porsi">
                                    <button type="button" class="qty-btn" id="qtyMinus" aria-label="Kurangi jumlah">&minus;</button>
                                    <output class="qty-value" id="qtyValue" aria-live="polite">1</output>
                                    <button type="button" class="qty-btn" id="qtyPlus" aria-label="Tambah jumlah">+</button>
                                </div>
                                <p class="total">
                                    <span>Total</span>
                                    <strong id="totalPrice"><?= e(rupiah((int) $m['harga'])) ?></strong>
                                </p>
                            </div>

                            <div class="d-grid gap-2">
                                <?php if ($isPembeli): ?>
                                <form method="POST" action="pesan.php" class="d-grid gap-2" onsubmit="document.getElementById('btnBeli').disabled = true;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="menu_id" value="<?= (int) $m['id'] ?>">
                                    <input type="hidden" name="qty" id="qtyInput" value="1">
                                    <button type="submit" class="btn btn-orange btn-lg" id="btnBeli">Beli Sekarang</button>
                                    <p class="small text-muted mb-0">Bayar di tempat saat mengambil. Total dihitung ulang oleh server.</p>
                                </form>
                                <?php elseif (!$user): ?>
                                <a class="btn btn-orange btn-lg" href="../login/login.php">Masuk untuk memesan</a>
                                <?php else: ?>
                                <button type="button" class="btn btn-orange btn-lg" disabled>Hanya akun pembeli yang bisa memesan</button>
                                <?php endif; ?>

                                <?php if ($isPembeli): ?>
                                <form method="POST" action="favorit.php" class="d-grid">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="menu_id" value="<?= (int) $m['id'] ?>">
                                    <input type="hidden" name="action" value="<?= $isFav ? 'remove' : 'add' ?>">
                                    <input type="hidden" name="redirect" value="<?= e($_SERVER['REQUEST_URI'] ?? BASE_URL . '/menu/menu.php?id=' . (int) $m['id']) ?>">
                                    <button type="submit" class="btn <?= $isFav ? 'btn-dark' : 'btn-outline-secondary' ?>">
                                        <?= $isFav ? 'Hapus dari Favorit' : 'Simpan ke Favorit' ?>
                                    </button>
                                </form>
                                <?php endif; ?>

                                <a href="../index.php#menus" class="btn btn-ghost">Kembali ke daftar</a>
                            </div>
                            <?php else: ?>
                            <div class="alert alert-warning" role="alert"><?= e($alasan) ?></div>
                            <div class="d-grid gap-2">
                                <button type="button" class="btn btn-orange btn-lg" disabled>Tidak bisa dipesan</button>

                                <?php if ($isPembeli): ?>
                                <form method="POST" action="favorit.php" class="d-grid">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="menu_id" value="<?= (int) $m['id'] ?>">
                                    <input type="hidden" name="action" value="<?= $isFav ? 'remove' : 'add' ?>">
                                    <input type="hidden" name="redirect" value="<?= e($_SERVER['REQUEST_URI'] ?? BASE_URL . '/menu/menu.php?id=' . (int) $m['id']) ?>">
                                    <button type="submit" class="btn <?= $isFav ? 'btn-dark' : 'btn-outline-secondary' ?>">
                                        <?= $isFav ? 'Hapus dari Favorit' : 'Simpan ke Favorit' ?>
                                    </button>
                                </form>
                                <?php endif; ?>

                                <a href="../index.php#menus" class="btn btn-ghost">Kembali ke daftar</a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>
            </section>

            <!-- ===== KETERANGAN ===== -->
            <section class="detail-section">
                <h2>Keterangan</h2>
                <p><?= e($m['deskripsi']) ?></p>
                <p><?= nl2br(e($m['keterangan'])) ?></p>
            </section>
            <?php endif; ?>

        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            <span>© 2026 Sisa Baik</span>
            <span>Masih layak, jangan dibuang.</span>
        </div>
    </footer>

    <script src="../bootstrap/js/bootstrap.bundle.js"></script>
<?php if ($bisa): ?>
    <script>
        (function () {
            var price = Number(document.getElementById('unitPrice').dataset.price);
            var maxQty = Math.min(20, <?= (int) $m['stok'] ?>);
            var qty = 1;
            var valueEl = document.getElementById('qtyValue');
            var totalEl = document.getElementById('totalPrice');
            var minus = document.getElementById('qtyMinus');
            var plus = document.getElementById('qtyPlus');

            function rupiah(n) {
                return n === 0 ? 'Gratis' : 'Rp ' + n.toLocaleString('id-ID');
            }

            function render() {
                valueEl.textContent = qty;
                var qi = document.getElementById('qtyInput');
                if (qi) { qi.value = qty; }
                totalEl.textContent = rupiah(price * qty);
                minus.disabled = qty <= 1;
                plus.disabled = qty >= maxQty;
            }

            minus.addEventListener('click', function () {
                if (qty > 1) { qty--; render(); }
            });
            plus.addEventListener('click', function () {
                if (qty < maxQty) { qty++; render(); }
            });

            render();
        })();
    </script>
    <?php endif; ?>
</body>
</html>
