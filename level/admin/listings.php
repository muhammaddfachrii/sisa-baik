<?php
/* level/admin/listings.php - moderasi menu (menggantikan listings.html) */
require_once __DIR__ . '/../../config/db.php';

$user = require_role('admin');   // hanya admin yang boleh masuk
$pdo  = db();

/* ---------- 1. Proses tombol ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();                // pastikan form benar-benar dari web kita

    $id   = (int) ($_POST['id'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';

    // Ambil menu beserta status donaturnya
    $st = $pdo->prepare(
        "SELECT m.id, m.nama, u.status AS status_donatur
         FROM menus m JOIN users u ON u.id = m.donatur_id
         WHERE m.id = ?"
    );
    $st->execute([$id]);
    $menu = $st->fetch();

    if (!$menu) {
        flash('danger', 'Menu tidak ditemukan.');
    } elseif ($aksi === 'sembunyikan') {
        $pdo->prepare("UPDATE menus SET status = 'nonaktif' WHERE id = ?")->execute([$id]);
        flash('success', $menu['nama'] . ' disembunyikan.');
    } elseif ($aksi === 'tampilkan' && $menu['status_donatur'] === 'aktif') {
        $pdo->prepare("UPDATE menus SET status = 'aktif' WHERE id = ?")->execute([$id]);
        flash('success', $menu['nama'] . ' ditampilkan kembali.');
    } elseif ($aksi === 'hapus') {
        // Menu yang pernah dipesan tidak dihapus, supaya riwayat pesanan tetap utuh
        $cek = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE menu_id = ?");
        $cek->execute([$id]);

        if ($cek->fetchColumn() > 0) {
            $pdo->prepare("UPDATE menus SET status = 'nonaktif' WHERE id = ?")->execute([$id]);
            flash('success', $menu['nama'] . ' sudah pernah dipesan, jadi hanya disembunyikan.');
        } else {
            $pdo->prepare("DELETE FROM favorites WHERE menu_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM menus WHERE id = ?")->execute([$id]);
            flash('success', $menu['nama'] . ' dihapus.');
        }
    } else {
        flash('danger', 'Aksi tidak bisa dilakukan. Cek status donaturnya.');
    }

    header('Location: listings.php');   // supaya form tidak terkirim dua kali
    exit;
}

/* ---------- 2. Ambil data ---------- */
$menus = $pdo->query(
    "SELECT m.id, m.nama, m.kategori, m.harga, m.status, u.nama AS donatur
     FROM menus m JOIN users u ON u.id = m.donatur_id
     ORDER BY m.created_at DESC, m.id DESC"
)->fetchAll();

$flash = flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Moderasi Menu | Sisa Baik</title>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">

    <link rel="stylesheet" href="../../bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="../../dashboard/dashboard.css">
    <link rel="stylesheet" href="../dashboard/panel.css">
</head>

<body data-title="Moderasi Menu">

    <div class="panel" data-role="admin" data-page="listings"
         data-user-name="<?= e($user['nama']) ?>" data-user-sub="<?= e(ucfirst($user['role'])) ?>">
        <aside class="sidebar offcanvas-lg offcanvas-start" id="sidebar" tabindex="-1" aria-label="Menu samping"></aside>

        <div class="panel-main">
            <header class="topbar" id="topbar"></header>

            <main class="panel-content" id="konten">

                <?php if ($flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['msg']) ?></div>
                <?php endif; ?>

                <div class="page-head">
                    <div><p>Pantau menu yang dibagikan donatur.</p></div>
                </div>

                <section class="panel-card flush">
                    <div class="panel-card-head"><h2>Semua menu</h2></div>
                    <div class="toolbar">
                        <label class="search-box"><span class="visually-hidden">Cari</span><span data-icon="search" data-size="16"></span><input type="search" class="form-control" placeholder="Cari menu atau donatur…" data-search="tList"></label>
                        <select class="form-select" data-filter-table="tList" data-col="2" aria-label="Semua kategori"><option value="">Semua kategori</option><option>Makanan</option><option>Minuman</option><option>Camilan</option><option>Paketan</option></select>
                    </div>
                    <div class="toolbar"><div class="chips" role="group" aria-label="Filter status">
                        <button type="button" class="chip active" data-chip-table="tList" data-col="4" data-value="">Semua</button>
                        <button type="button" class="chip" data-chip-table="tList" data-col="4" data-value="Tampil">Tampil</button>
                        <button type="button" class="chip" data-chip-table="tList" data-col="4" data-value="Disembunyikan">Disembunyikan</button>
                    </div></div>

                    <div class="table-wrap">
                    <table class="table table-hover align-middle panel-table" id="tList">
                    <thead><tr><th scope="col">Menu</th><th scope="col">Donatur</th><th scope="col">Kategori</th><th scope="col">Harga</th><th scope="col">Status</th><th scope="col" class="no-export text-end">Aksi</th></tr></thead>
                    <tbody>
                    <?php foreach ($menus as $m):
                        $tampil = $m['status'] === 'aktif';
                    ?>
                    <tr>
                        <td><div class="cell-main"><?= e($m['nama']) ?></div></td>
                        <td><?= e($m['donatur']) ?></td>
                        <td><?= e($m['kategori']) ?></td>
                        <td><?= (int) $m['harga'] === 0 ? 'Gratis' : e(rupiah((int) $m['harga'])) ?></td>
                        <td><span class="status <?= $tampil ? 'ok' : 'mute' ?>"><?= $tampil ? 'Tampil' : 'Disembunyikan' ?></span></td>
                        <td><div class="actions">
                            <form method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                <button type="submit" name="aksi" value="<?= $tampil ? 'sembunyikan' : 'tampilkan' ?>" class="btn btn-sm btn-soft"><?= $tampil ? 'Sembunyikan' : 'Tampilkan' ?></button>
                            </form>
                            <form method="post" class="d-inline"
                                  onsubmit="return confirm(<?= e(json_encode('Hapus menu ' . $m['nama'] . '?')) ?>)">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                <button type="submit" name="aksi" value="hapus" class="btn btn-sm btn-danger-soft">Hapus</button>
                            </form>
                        </div></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                    </table>
                    </div>
                    <p class="empty-state" id="tList-empty" <?= $menus ? 'hidden' : '' ?>>Belum ada menu.</p>
                </section>
            </main>
        </div>
    </div>

    <script src="../../bootstrap/js/bootstrap.bundle.js"></script>
    <script src="../dashboard/panel.js"></script>
</body>
</html>
