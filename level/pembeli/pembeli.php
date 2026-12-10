<?php
/* Langkah 5: dashboard pembeli dengan angka asli (menggantikan pembeli.html). Simpan di level/pembeli/pembeli.php
 * - Semua angka dihitung dari tabel orders milik pembeli yang login.
 * - Pesanan batal tidak dihitung sebagai porsi diselamatkan atau belanja. */
require_once __DIR__ . '/../../lib/pesanan.php';

$user = require_role('pembeli');
$pdo  = db();

/* Statistik */
$st = $pdo->prepare("SELECT
        COUNT(*)                                                                AS total_pesanan,
        COALESCE(SUM(status IN ('menunggu','diproses','siap')), 0)              AS aktif,
        COALESCE(SUM(CASE WHEN status = 'selesai' THEN qty   ELSE 0 END), 0)    AS porsi,
        COALESCE(SUM(CASE WHEN status = 'selesai' THEN total ELSE 0 END), 0)    AS belanja
    FROM orders WHERE buyer_id = ?");
$st->execute([$user['id']]);
$stat = $st->fetch();

/* Pesanan aktif (lengkap dengan kode ambil) */
$st = $pdo->prepare("SELECT o.id, o.qty, o.status, o.kode_ambil, m.id AS menu_id, m.nama AS menu, m.toko, m.expires_at
                     FROM orders o JOIN menus m ON m.id = o.menu_id
                     WHERE o.buyer_id = ? AND o.status IN ('menunggu', 'diproses', 'siap')
                     ORDER BY FIELD(o.status, 'siap', 'diproses', 'menunggu'), o.created_at DESC, o.id DESC");
$st->execute([$user['id']]);
$aktif = $st->fetchAll();

/* Rekomendasi: menu yang masih bisa dipesan, yang paling cepat berakhir */
$rek = $pdo->query("SELECT id, nama, toko, harga, jarak_km, gambar FROM menus
                    WHERE status = 'aktif' AND stok > 0 AND expires_at > NOW()
                    ORDER BY expires_at ASC LIMIT 2")->fetchAll();

/* Tahap tampilan: urutan langkah => nomor langkah yang sedang berjalan */
$tahap     = ['Dipesan', 'Dikonfirmasi', 'Siap diambil', 'Selesai'];
$posisi    = ['menunggu' => 0, 'diproses' => 1, 'siap' => 2, 'selesai' => 3];
$catatAktif = $aktif ? status_pesanan($aktif[0]['status'])[0] : 'Tidak ada yang aktif';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Ringkasan | Sisa Baik</title>

        <meta name="csrf-token" content="<?= e(csrf_token()) ?>">

    <link rel="stylesheet" href="../../bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="../../dashboard/dashboard.css">
    <link rel="stylesheet" href="../dashboard/panel.css">
</head>

<body data-title="Ringkasan">

    <!-- Sidebar & topbar dibuat oleh ../dashboard/panel.js (menu tiap peran ada di sana) -->
        <div class="panel" data-role="pembeli" data-page="index"
         data-user-name="<?= e($user['nama']) ?>" data-user-sub="<?= e(ucfirst($user['role'])) ?>">
        <aside class="sidebar offcanvas-lg offcanvas-start" id="sidebar" tabindex="-1" aria-label="Menu samping"></aside>

        <div class="panel-main">
            <header class="topbar" id="topbar"></header>

            <main class="panel-content" id="konten">
                <div class="page-head">
                    <div>
                        <p>Halo, <?= e(nama_depan($user['nama'])) ?>. Pantau pesanan dan temukan makanan surplus berikutnya.</p>
                    </div>
                    <div class="page-actions"><a class="btn btn-orange btn-sm" href="../../index.php#menus">Cari makanan</a></div>
                </div>
                <div class="stat-grid">
                <div class="stat-card">
                    <div class="stat-top"><span class="stat-label">Pesanan aktif</span><span class="stat-icon" data-icon="bag" data-size="18"></span></div>
                    <div class="stat-value"><?= (int) $stat['aktif'] ?></div>
                    <div class="stat-note"><?= e($catatAktif) ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-top"><span class="stat-label">Total pesanan</span><span class="stat-icon" data-icon="clipboard" data-size="18"></span></div>
                    <div class="stat-value"><?= (int) $stat['total_pesanan'] ?></div>
                    <div class="stat-note">Sejak bergabung</div>
                </div>
                <div class="stat-card">
                    <div class="stat-top"><span class="stat-label">Porsi diselamatkan</span><span class="stat-icon" data-icon="leaf" data-size="18"></span></div>
                    <div class="stat-value"><?= (int) $stat['porsi'] ?></div>
                    <div class="stat-note">Terima kasih!</div>
                </div>
                <div class="stat-card">
                    <div class="stat-top"><span class="stat-label">Total belanja</span><span class="stat-icon" data-icon="coin" data-size="18"></span></div>
                    <div class="stat-value"><?= e(rupiah_total((int) $stat['belanja'])) ?></div>
                    <div class="stat-note">Dari pesanan selesai</div>
                </div>
                </div>

                <section class="panel-card ">
                    <div class="panel-card-head"><h2>Pesanan aktif</h2><a href="orders.php">Lihat semua</a></div>
                <?php if (!$aktif): ?>
                    <p class="empty-state mb-0">Belum ada pesanan aktif. Cari makanan surplus di beranda.</p>
                <?php endif; ?>
                <?php foreach ($aktif as $i => $a): $pos = $posisi[$a['status']]; ?>
                <?= $i > 0 ? '<hr class="my-4">' : '' ?>
                <div class="d-flex flex-wrap justify-content-between gap-3 mb-4">
                    <div><div class="cell-main"><?= e($a['menu']) ?> × <?= (int) $a['qty'] ?></div><div class="cell-sub"><?= e($a['toko']) ?> · <?= e(kode_pesanan((int) $a['id'])) ?></div><div class="cell-sub">Ambil sebelum <?= e(date('H.i, d/m/Y', strtotime($a['expires_at']))) ?></div></div>
                    <div class="text-md-end"><div class="cell-sub mb-1">Tunjukkan kode ini ke donatur</div><span class="pickup-code"><?= e($a['kode_ambil']) ?></span></div>
                </div>
                <ol class="steps" aria-label="Tahap pesanan"><?php foreach ($tahap as $n => $nama): ?><li<?= $n < $pos ? ' class="done"' : ($n === $pos ? ' class="current"' : '') ?>><?= e($nama) ?></li><?php endforeach; ?></ol>
                <?php endforeach; ?>
                </section>

                <div class="mb-4"></div><section class="panel-card ">
                    <div class="panel-card-head"><h2>Rekomendasi untukmu</h2><a href="../../index.php#menus">Lihat semua</a></div>
                <?php if (!$rek): ?>
                    <p class="empty-state mb-0">Belum ada menu tersedia saat ini.</p>
                <?php else: ?>
                <div class="row row-cols-1 row-cols-sm-2 g-4">
                <?php foreach ($rek as $m): ?>
                <div class="col">
                    <article class="card food-card h-100 position-relative">

                        <div class="card-img-wrap">
                            <img src="<?= e(img_url($m['gambar'])) ?>" class="card-img-top" alt="<?= e($m['nama']) ?>" loading="lazy">
                            <span class="price-tag<?= (int) $m['harga'] === 0 ? ' free' : '' ?>"><?= e(rupiah((int) $m['harga'])) ?></span>
                        </div>
                        <div class="card-body">
                            <h3 class="card-title"><?= e($m['nama']) ?></h3>
                            <div class="card-meta"><span><?= e($m['toko']) ?></span><span class="dot">·</span><span><?= e(jarak_text($m['jarak_km'])) ?></span></div>
                        </div>
                        <a class="stretched-link" href="../../menu/menu.php?id=<?= (int) $m['id'] ?>" aria-label="Lihat detail <?= e($m['nama']) ?>"></a>
                    </article>
                </div>
                <?php endforeach; ?>
                </div>
                <?php endif; ?>
                </section>
            </main>
        </div>
    </div>

    <script src="../../bootstrap/js/bootstrap.bundle.js"></script>
    <script src="../dashboard/panel.js"></script>
</body>
</html>