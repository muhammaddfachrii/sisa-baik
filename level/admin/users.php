<?php
/* level/admin/users.php - daftar pengguna, blokir dan aktifkan akun (menggantikan users.html) */
require_once __DIR__ . '/../../lib/pesanan.php';   // ikut memuat config/db.php dan tanggal_id()

$user = require_role('admin');
$pdo  = db();

/* ---------- Proses tombol Blokir / Aktifkan ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $id   = (int) ($_POST['id'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';

    /* Hanya akun pembeli/donatur, bukan diri sendiri dan bukan admin lain */
    $st = $pdo->prepare("SELECT id, nama, role, status FROM users WHERE id = ? AND role <> 'admin'");
    $st->execute([$id]);
    $target = $st->fetch();

    if (!$target || $id === (int) $user['id']) {
        flash('danger', 'Pengguna tidak ditemukan atau tidak boleh diubah.');
    } elseif ($aksi === 'blokir' && $target['status'] === 'aktif') {
        $pdo->prepare("UPDATE users SET status = 'blokir' WHERE id = ?")->execute([$id]);
        flash('success', 'Akun ' . $target['nama'] . ' diblokir.');
    } elseif ($aksi === 'aktifkan' && $target['status'] === 'blokir') {
        $pdo->prepare("UPDATE users SET status = 'aktif' WHERE id = ?")->execute([$id]);
        flash('success', 'Akun ' . $target['nama'] . ' diaktifkan kembali.');
    } else {
        flash('danger', 'Aksi tidak valid untuk status akun ini.');
    }

    header('Location: users.php');   // muat ulang supaya form tidak terkirim dua kali
    exit;
}

/* ---------- Ambil semua pengguna ---------- */
$users = $pdo->query('SELECT id, nama, email, role, status, created_at FROM users ORDER BY created_at DESC, id DESC')
             ->fetchAll();

$LABEL_ROLE = [
    'admin'   => ['Admin', 'info'],
    'donatur' => ['Donatur', 'ok'],
    'pembeli' => ['Pembeli', 'mute'],
];
$LABEL_STATUS = [
    'aktif'    => ['Aktif', 'ok'],
    'blokir'   => ['Diblokir', 'bad'],
    'menunggu' => ['Menunggu', 'warn'],
    'ditolak'  => ['Ditolak', 'mute'],
];

function inisial(string $nama): string
{
    $kata = preg_split('/\s+/', trim($nama));
    $hasil = '';
    foreach (array_slice($kata, 0, 2) as $k) {
        $hasil .= mb_substr($k, 0, 1);
    }
    return mb_strtoupper($hasil);
}

$flash = flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Pengguna | Sisa Baik</title>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">

    <link rel="stylesheet" href="../../bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="../../dashboard/dashboard.css">
    <link rel="stylesheet" href="../dashboard/panel.css">
</head>

<body data-title="Pengguna">

    <div class="panel" data-role="admin" data-page="users"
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
                        <p>Kelola akun pembeli, donatur, dan admin. Total <?= count($users) ?> akun.</p>
                    </div>
                    <div class="page-actions"><button type="button" class="btn btn-ghost btn-sm" data-export="tUsers" data-file="pengguna-sisa-baik.csv">Ekspor CSV</button></div>
                </div>
                <section class="panel-card flush ">
                    <div class="panel-card-head"><h2>Semua pengguna</h2></div>
                <div class="toolbar">
                    <label class="search-box"><span class="visually-hidden">Cari</span><span data-icon="search" data-size="16"></span><input type="search" class="form-control" placeholder="Cari nama atau email…" data-search="tUsers"></label>
                    <select class="form-select" data-filter-table="tUsers" data-col="1" aria-label="Semua peran"><option value="">Semua peran</option><option>Admin</option><option>Donatur</option><option>Pembeli</option></select>
                </div>
                <div class="toolbar"><div class="chips" role="group" aria-label="Filter status">
                    <button type="button" class="chip active" data-chip-table="tUsers" data-col="3" data-value="">Semua</button>
                    <button type="button" class="chip" data-chip-table="tUsers" data-col="3" data-value="Aktif">Aktif</button>
                    <button type="button" class="chip" data-chip-table="tUsers" data-col="3" data-value="Menunggu">Menunggu</button>
                    <button type="button" class="chip" data-chip-table="tUsers" data-col="3" data-value="Diblokir">Diblokir</button>
                </div></div>
                <div class="table-wrap">
                <table class="table table-hover align-middle panel-table" id="tUsers">
                <thead><tr><th scope="col">Pengguna</th><th scope="col">Peran</th><th scope="col">Bergabung</th><th scope="col">Status</th><th scope="col" class="no-export text-end">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($users as $u):
                    $r = $LABEL_ROLE[$u['role']] ?? [$u['role'], 'mute'];
                    $s = $LABEL_STATUS[$u['status']] ?? [$u['status'], 'mute'];
                    $bisaDiubah = $u['role'] !== 'admin' && (int) $u['id'] !== (int) $user['id'];
                ?>
                <tr>
                    <td><div class="cell-flex"><span class="avatar"><?= e(inisial($u['nama'])) ?></span><div><div class="cell-main"><?= e($u['nama']) ?></div><div class="cell-sub"><?= e($u['email']) ?></div></div></div></td>
                    <td><span class="status <?= $r[1] ?>"><?= e($r[0]) ?></span></td>
                    <td><?= e(tanggal_id($u['created_at'])) ?></td>
                    <td><span class="status <?= $s[1] ?>"><?= e($s[0]) ?></span></td>
                    <td><div class="actions">
                    <?php if ($bisaDiubah && $u['status'] === 'aktif'): ?>
                        <form method="post" class="d-inline"
                              onsubmit="return confirm(<?= e(json_encode('Blokir akun ' . $u['nama'] . '? Pengguna tidak dapat masuk lagi.')) ?>)">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                            <button type="submit" name="aksi" value="blokir" class="btn btn-sm btn-danger-soft">Blokir</button>
                        </form>
                    <?php elseif ($bisaDiubah && $u['status'] === 'blokir'): ?>
                        <form method="post" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                            <button type="submit" name="aksi" value="aktifkan" class="btn btn-sm btn-soft">Aktifkan</button>
                        </form>
                    <?php elseif ($bisaDiubah && $u['status'] === 'menunggu'): ?>
                        <a class="btn btn-sm btn-soft" href="donatur.html">Tinjau</a>
                    <?php else: ?>
                        <span class="cell-sub">—</span>
                    <?php endif; ?>
                    </div></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
                </table>
                </div>
                <p class="empty-state" id="tUsers-empty" hidden>Tidak ada data yang cocok.</p>

                </section>
            </main>
        </div>
    </div>

    <script src="../../bootstrap/js/bootstrap.bundle.js"></script>
    <script src="../dashboard/panel.js"></script>
</body>
</html>
