<?php
/* level/admin/donatur.php - verifikasi pendaftaran donatur (menggantikan donatur.html) */
require_once __DIR__ . '/../../lib/pesanan.php';   // ikut memuat config/db.php dan tanggal_id()

$user = require_role('admin');
$pdo  = db();

/* ---------- Proses tombol Setujui / Tolak / Cabut ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $id   = (int) ($_POST['id'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';

    $st = $pdo->prepare("SELECT id, nama, status FROM users WHERE id = ? AND role = 'donatur'");
    $st->execute([$id]);
    $don = $st->fetch();

    if (!$don) {
        flash('danger', 'Donatur tidak ditemukan.');
    } elseif ($aksi === 'setujui' && in_array($don['status'], ['menunggu', 'ditolak'], true)) {
        $pdo->prepare("UPDATE users SET status = 'aktif' WHERE id = ?")->execute([$id]);
        flash('success', $don['nama'] . ' disetujui. Sekarang sudah bisa masuk dan membagikan menu.');
    } elseif ($aksi === 'tolak' && $don['status'] === 'menunggu') {
        $pdo->prepare("UPDATE users SET status = 'ditolak' WHERE id = ?")->execute([$id]);
        flash('success', 'Pendaftaran ' . $don['nama'] . ' ditolak.');
    } elseif ($aksi === 'cabut' && $don['status'] === 'aktif') {
        /* Cabut verifikasi: akun ditolak dan semua menunya disembunyikan, dalam satu transaksi */
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE users SET status = 'ditolak' WHERE id = ?")->execute([$id]);
        $pdo->prepare("UPDATE menus SET status = 'nonaktif' WHERE donatur_id = ?")->execute([$id]);
        $pdo->commit();
        flash('success', 'Verifikasi ' . $don['nama'] . ' dicabut dan menunya disembunyikan.');
    } else {
        flash('danger', 'Aksi tidak valid untuk status donatur ini.');
    }

    header('Location: donatur.php');
    exit;
}

/* ---------- Data ---------- */
$donatur = $pdo->query(
    "SELECT id, username, nama, email, status, created_at FROM users
     WHERE role = 'donatur'
     ORDER BY FIELD(status, 'menunggu', 'aktif', 'ditolak', 'blokir'), created_at DESC"
)->fetchAll();

$jumlah = ['menunggu' => 0, 'aktif' => 0, 'ditolak' => 0, 'blokir' => 0];
foreach ($donatur as $d) {
    $jumlah[$d['status']] = ($jumlah[$d['status']] ?? 0) + 1;
}

$LABEL = [
    'menunggu' => ['Menunggu', 'warn'],
    'aktif'    => ['Terverifikasi', 'ok'],
    'ditolak'  => ['Ditolak', 'bad'],
    'blokir'   => ['Diblokir', 'bad'],
];

$flash = flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Verifikasi Donatur | Sisa Baik</title>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">

    <link rel="stylesheet" href="../../bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="../../dashboard/dashboard.css">
    <link rel="stylesheet" href="../dashboard/panel.css">
</head>

<body data-title="Verifikasi Donatur">

    <div class="panel" data-role="admin" data-page="donatur" data-pending="<?= (int) $jumlah['menunggu'] ?>"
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
                        <p>Tinjau pendaftaran donatur sebelum mereka boleh membagikan makanan.</p>
                    </div>
                    <div class="page-actions"></div>
                </div>
                <div class="stat-grid">
                <div class="stat-card">
                    <div class="stat-top"><span class="stat-label">Menunggu</span><span class="stat-icon" data-icon="clock" data-size="18"></span></div>
                    <div class="stat-value"><?= $jumlah['menunggu'] ?></div>
                    <div class="stat-note"><?= $jumlah['menunggu'] ? 'Perlu ditinjau' : 'Semua sudah ditinjau' ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-top"><span class="stat-label">Terverifikasi</span><span class="stat-icon" data-icon="shield" data-size="18"></span></div>
                    <div class="stat-value"><?= $jumlah['aktif'] ?></div>
                    <div class="stat-note">Donatur aktif</div>
                </div>
                <div class="stat-card">
                    <div class="stat-top"><span class="stat-label">Ditolak</span><span class="stat-icon" data-icon="x" data-size="18"></span></div>
                    <div class="stat-value"><?= $jumlah['ditolak'] ?></div>
                    <div class="stat-note">Termasuk yang dicabut</div>
                </div>
                </div>
                <section class="panel-card flush ">
                    <div class="panel-card-head"><h2>Pendaftaran donatur</h2></div>
                <div class="toolbar">
                    <label class="search-box"><span class="visually-hidden">Cari</span><span data-icon="search" data-size="16"></span><input type="search" class="form-control" placeholder="Cari nama, username, atau email…" data-search="tDon"></label>
                </div>
                <div class="toolbar"><div class="chips" role="group" aria-label="Filter status">
                    <button type="button" class="chip active" data-chip-table="tDon" data-col="3" data-value="">Semua</button>
                    <button type="button" class="chip" data-chip-table="tDon" data-col="3" data-value="Menunggu">Menunggu</button>
                    <button type="button" class="chip" data-chip-table="tDon" data-col="3" data-value="Terverifikasi">Terverifikasi</button>
                    <button type="button" class="chip" data-chip-table="tDon" data-col="3" data-value="Ditolak">Ditolak</button>
                </div></div>
                <div class="table-wrap">
                <table class="table table-hover align-middle panel-table" id="tDon">
                <thead><tr><th scope="col">Donatur</th><th scope="col">Username</th><th scope="col">Mendaftar</th><th scope="col">Status</th><th scope="col" class="no-export text-end">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($donatur as $d):
                    $s = $LABEL[$d['status']] ?? [$d['status'], 'mute'];
                ?>
                <tr>
                    <td><div class="cell-main"><?= e($d['nama']) ?></div><div class="cell-sub"><?= e($d['email']) ?></div></td>
                    <td>@<?= e($d['username']) ?></td>
                    <td><?= e(tanggal_id($d['created_at'])) ?></td>
                    <td><span class="status <?= $s[1] ?>"><?= e($s[0]) ?></span></td>
                    <td><div class="actions">
                    <?php if ($d['status'] === 'menunggu'): ?>
                        <form method="post" class="d-inline"
                              onsubmit="return confirm(<?= e(json_encode('Setujui ' . $d['nama'] . ' sebagai donatur?')) ?>)">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                            <button type="submit" name="aksi" value="setujui" class="btn btn-sm btn-orange">Setujui</button>
                        </form>
                        <form method="post" class="d-inline"
                              onsubmit="return confirm(<?= e(json_encode('Tolak pendaftaran ' . $d['nama'] . '?')) ?>)">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                            <button type="submit" name="aksi" value="tolak" class="btn btn-sm btn-danger-soft">Tolak</button>
                        </form>
                    <?php elseif ($d['status'] === 'aktif'): ?>
                        <form method="post" class="d-inline"
                              onsubmit="return confirm(<?= e(json_encode('Cabut verifikasi ' . $d['nama'] . '? Menu mereka akan disembunyikan.')) ?>)">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                            <button type="submit" name="aksi" value="cabut" class="btn btn-sm btn-danger-soft">Cabut</button>
                        </form>
                    <?php elseif ($d['status'] === 'ditolak'): ?>
                        <form method="post" class="d-inline"
                              onsubmit="return confirm(<?= e(json_encode('Setujui ulang ' . $d['nama'] . '?')) ?>)">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                            <button type="submit" name="aksi" value="setujui" class="btn btn-sm btn-soft">Setujui ulang</button>
                        </form>
                    <?php else: ?>
                        <span class="cell-sub">—</span>
                    <?php endif; ?>
                    </div></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
                </table>
                </div>
                <p class="empty-state" id="tDon-empty" <?= $donatur ? 'hidden' : '' ?>>Belum ada donatur yang mendaftar.</p>

                </section>
            </main>
        </div>
    </div>

    <script src="../../bootstrap/js/bootstrap.bundle.js"></script>
    <script src="../dashboard/panel.js"></script>
</body>
</html>
