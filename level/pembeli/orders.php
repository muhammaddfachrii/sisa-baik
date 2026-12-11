<?php
/* Langkah 5: "Pesanan saya" untuk pembeli (menggantikan orders.html). Simpan di level/pembeli/orders.php
 * - Hanya pesanan milik pembeli yang login (buyer_id = id login). */
require_once __DIR__ . '/../../lib/pesanan.php';

$user = require_role('pembeli');

$st = db()->prepare('SELECT o.id, o.qty, o.total, o.status, o.kode_ambil, o.created_at,
                            m.id AS menu_id, m.nama AS menu, m.toko
                     FROM orders o
                     JOIN menus m ON m.id = o.menu_id
                     WHERE o.buyer_id = ?
                     ORDER BY o.created_at DESC, o.id DESC');
$st->execute([$user['id']]);
$pesanan = $st->fetchAll();
$flash   = flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Pesanan Saya | Sisa Baik</title>

    <link rel="stylesheet" href="../../bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="../../dashboard/dashboard.css">
    <link rel="stylesheet" href="../dashboard/panel.css">
</head>

<body data-title="Pesanan Saya">
    <a class="skip-link" href="#konten">Lewati ke konten</a>

    <!-- Sidebar & topbar dibuat oleh ../dashboard/panel.js (menu tiap peran ada di sana) -->
    <div class="panel" data-role="pembeli" data-page="orders" data-user-name="<?= e($user['nama']) ?>" data-user-sub="<?= e(ucfirst($user['role'])) ?>">
        <aside class="sidebar offcanvas-lg offcanvas-start" id="sidebar" tabindex="-1" aria-label="Menu samping"></aside>

        <div class="panel-main">
            <header class="topbar" id="topbar"></header>

            <main class="panel-content" id="konten">
                <?php if ($flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['msg']) ?></div>
                <?php endif; ?>

                <div class="page-head">
                    <div>
                        <p>Riwayat dan status semua pesananmu. Bayar di tempat saat mengambil.</p>
                    </div>
                    <div class="page-actions"></div>
                </div>
                <section class="panel-card flush ">
                    <div class="panel-card-head"><h2>Pesanan saya</h2></div>
                <div class="toolbar">
                    <label class="search-box"><span class="visually-hidden">Cari</span><span data-icon="search" data-size="16"></span><input type="search" class="form-control" placeholder="Cari pesanan…" data-search="tBuy"></label>
                </div>
                <div class="toolbar"><div class="chips" role="group" aria-label="Filter status"><button type="button" class="chip active" data-chip-table="tBuy" data-col="4" data-value="">Semua</button><button type="button" class="chip" data-chip-table="tBuy" data-col="4" data-value="Menunggu konfirmasi">Menunggu konfirmasi</button><button type="button" class="chip" data-chip-table="tBuy" data-col="4" data-value="Diproses">Diproses</button><button type="button" class="chip" data-chip-table="tBuy" data-col="4" data-value="Siap diambil">Siap diambil</button><button type="button" class="chip" data-chip-table="tBuy" data-col="4" data-value="Selesai">Selesai</button><button type="button" class="chip" data-chip-table="tBuy" data-col="4" data-value="Dibatalkan">Dibatalkan</button></div></div>
                <div class="table-wrap">
                <table class="table table-hover align-middle panel-table" id="tBuy">
                <thead><tr><th scope="col">ID</th><th scope="col">Menu</th><th scope="col">Total</th><th scope="col">Kode ambil</th><th scope="col">Status</th><th scope="col" class="no-export text-end">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($pesanan as $p): [$label, $cls] = status_pesanan($p['status']); $aktif = in_array($p['status'], ['menunggu', 'diproses', 'siap'], true); ?>
                <tr>
                    <td><span class="cell-main"><?= e(kode_pesanan((int) $p['id'])) ?></span><div class="cell-sub"><?= e(tanggal_id($p['created_at'])) ?></div></td>
                    <td><?= e($p['menu']) ?> × <?= (int) $p['qty'] ?><div class="cell-sub"><?= e($p['toko']) ?></div></td>
                    <td><?= e(rupiah((int) $p['total'])) ?></td>
                    <td><?php if ($aktif): ?><span class="pickup-code"><?= e($p['kode_ambil']) ?></span><?php else: ?><span class="cell-sub"><?= e($p['kode_ambil']) ?></span><?php endif; ?></td>
                    <td><span class="status <?= e($cls) ?>"><?= e($label) ?></span></td>
                    <td><div class="actions"><a class="btn btn-soft btn-sm" href="../../menu/menu.php?id=<?= (int) $p['menu_id'] ?>">Pesan lagi</a></div></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
                </table>
                </div>
                <p class="empty-state" id="tBuy-empty" <?= $pesanan ? 'hidden' : '' ?>><?= $pesanan ? 'Tidak ada data yang cocok.' : 'Kamu belum punya pesanan. Cari makanan surplus di beranda dulu.' ?></p>

                </section>
            </main>
        </div>
    </div>

    <script src="../../bootstrap/js/bootstrap.bundle.js"></script>
    <script src="../dashboard/panel.js"></script>
</body>
</html>