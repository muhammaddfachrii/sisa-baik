<?php
/* Langkah 5: riwayat pesanan donatur (menggantikan history.html). Simpan di level/donatur/history.php
 * - Hanya pesanan selesai atau batal untuk menu milik donatur yang login.
 * - Angka "Bulan ini" dihitung dari tanggal pesanan dibuat (tabel orders belum punya kolom tanggal selesai). */
require_once __DIR__ . '/../../lib/pesanan.php';

$user = require_role('donatur');
$pdo  = db();

$awalBulan = date('Y-m-01 00:00:00');

/* Statistik bulan ini */
$st = $pdo->prepare("SELECT
        COALESCE(SUM(o.status = 'selesai'), 0)                                   AS selesai,
        COALESCE(SUM(o.status = 'batal'), 0)                                     AS batal,
        COALESCE(SUM(CASE WHEN o.status = 'selesai' THEN o.total ELSE 0 END), 0) AS pendapatan
    FROM orders o JOIN menus m ON m.id = o.menu_id
    WHERE m.donatur_id = ? AND o.created_at >= ?");
$st->execute([$user['id'], $awalBulan]);
$stat = $st->fetch();

/* Daftar riwayat */
$st = $pdo->prepare("SELECT o.id, o.qty, o.total, o.status, o.created_at, m.nama AS menu, u.nama AS pembeli
                     FROM orders o
                     JOIN menus m ON m.id = o.menu_id
                     JOIN users u ON u.id = o.buyer_id
                     WHERE m.donatur_id = ? AND o.status IN ('selesai', 'batal')
                     ORDER BY o.created_at DESC, o.id DESC");
$st->execute([$user['id']]);
$riwayat = $st->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Riwayat | Sisa Baik</title>

    <link rel="stylesheet" href="../../bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="../../dashboard/dashboard.css">
    <link rel="stylesheet" href="../dashboard/panel.css">
</head>

<body data-title="Riwayat">

    <!-- Sidebar & topbar dibuat oleh ../dashboard/panel.js (menu tiap peran ada di sana) -->
    <div class="panel" data-role="donatur" data-page="history" data-user-name="<?= e($user['nama']) ?>" data-user-sub="<?= e(ucfirst($user['role'])) ?>">
        <aside class="sidebar offcanvas-lg offcanvas-start" id="sidebar" tabindex="-1" aria-label="Menu samping"></aside>

        <div class="panel-main">
            <header class="topbar" id="topbar"></header>

            <main class="panel-content" id="konten">
                <div class="page-head">
                    <div>
                        <p>Catatan semua pesanan yang sudah selesai atau dibatalkan.</p>
                    </div>
                    <div class="page-actions"><button type="button" class="btn btn-ghost btn-sm" data-export="tHis" data-file="riwayat-pesanan.csv">Ekspor CSV</button></div>
                </div>
                <div class="stat-grid">
                <div class="stat-card">
                    <div class="stat-top"><span class="stat-label">Selesai</span><span class="stat-icon" data-icon="check" data-size="18"></span></div>
                    <div class="stat-value"><?= (int) $stat['selesai'] ?></div>
                    <div class="stat-note">Bulan ini</div>
                </div>
                <div class="stat-card">
                    <div class="stat-top"><span class="stat-label">Dibatalkan</span><span class="stat-icon" data-icon="x" data-size="18"></span></div>
                    <div class="stat-value"><?= (int) $stat['batal'] ?></div>
                    <div class="stat-note">Bulan ini</div>
                </div>
                <div class="stat-card">
                    <div class="stat-top"><span class="stat-label">Pendapatan</span><span class="stat-icon" data-icon="coin" data-size="18"></span></div>
                    <div class="stat-value"><?= e(rupiah_total((int) $stat['pendapatan'])) ?></div>
                    <div class="stat-note">Bulan ini</div>
                </div>
                </div>
                <section class="panel-card flush ">
                    <div class="panel-card-head"><h2>Riwayat pesanan</h2></div>
                <div class="toolbar">
                    <label class="search-box"><span class="visually-hidden">Cari</span><span data-icon="search" data-size="16"></span><input type="search" class="form-control" placeholder="Cari riwayat…" data-search="tHis"></label>
                </div>
                <div class="toolbar"><div class="chips" role="group" aria-label="Filter status"><button type="button" class="chip active" data-chip-table="tHis" data-col="5" data-value="">Semua</button><button type="button" class="chip" data-chip-table="tHis" data-col="5" data-value="Selesai">Selesai</button><button type="button" class="chip" data-chip-table="tHis" data-col="5" data-value="Dibatalkan">Dibatalkan</button></div></div>
                <div class="table-wrap">
                <table class="table table-hover align-middle panel-table" id="tHis">
                <thead><tr><th scope="col">ID</th><th scope="col">Tanggal</th><th scope="col">Pembeli</th><th scope="col">Menu</th><th scope="col">Total</th><th scope="col">Status</th></tr></thead>
                <tbody>
                <?php foreach ($riwayat as $r): [$label, $cls] = status_pesanan($r['status']); ?>
                <tr><td><span class="cell-main"><?= e(kode_pesanan((int) $r['id'])) ?></span></td><td><?= e(tanggal_id($r['created_at'])) ?></td><td><?= e($r['pembeli']) ?></td><td><?= e($r['menu']) ?> × <?= (int) $r['qty'] ?></td><td><?= e(rupiah((int) $r['total'])) ?></td><td><span class="status <?= e($cls) ?>"><?= e($label) ?></span></td></tr>
                <?php endforeach; ?>
                </tbody>
                </table>
                </div>
                <p class="empty-state" id="tHis-empty" <?= $riwayat ? 'hidden' : '' ?>><?= $riwayat ? 'Tidak ada data yang cocok.' : 'Belum ada pesanan yang selesai atau dibatalkan.' ?></p>

                </section>
            </main>
        </div>
    </div>

    <script src="../../bootstrap/js/bootstrap.bundle.js"></script>
    <script src="../dashboard/panel.js"></script>
</body>
</html>