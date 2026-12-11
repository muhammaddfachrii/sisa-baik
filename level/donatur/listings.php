<?php
/* Langkah 1: daftar menu milik donatur (menggantikan listings.html). Simpan di level/donatur/listings.php */
require_once __DIR__ . '/../../lib/menu.php';

$user = require_role('donatur');
$pdo  = db();

/* ---------- POST: hapus / aktifkan-nonaktifkan ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $menu   = find_owned_menu((int) ($_POST['id'] ?? 0), (int) $user['id']);

    if (!$menu) {
        flash('danger', 'Menu tidak ditemukan atau bukan milikmu.');
    } elseif ($action === 'delete') {
        $st = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE menu_id = ?');
        $st->execute([$menu['id']]);
        if ((int) $st->fetchColumn() > 0) {
            // Sudah pernah dipesan: jangan dihapus (riwayat pesanan harus utuh), cukup dinonaktifkan.
            $pdo->prepare("UPDATE menus SET status = 'nonaktif' WHERE id = ? AND donatur_id = ?")
                ->execute([$menu['id'], $user['id']]);
            flash('success', 'Menu sudah pernah dipesan, jadi dinonaktifkan (tidak dihapus).');
        } else {
            $pdo->prepare('DELETE FROM menus WHERE id = ? AND donatur_id = ?')->execute([$menu['id'], $user['id']]);
            remove_old_upload($menu['gambar']);
            flash('success', 'Menu dihapus.');
        }
    } elseif ($action === 'toggle') {
        $new = $menu['status'] === 'aktif' ? 'nonaktif' : 'aktif';
        $pdo->prepare('UPDATE menus SET status = ? WHERE id = ? AND donatur_id = ?')
            ->execute([$new, $menu['id'], $user['id']]);
        flash('success', $new === 'aktif' ? 'Menu diaktifkan.' : 'Menu dinonaktifkan.');
    }
    header('Location: listings.php');
    exit;
}

$st = $pdo->prepare('SELECT * FROM menus WHERE donatur_id = ? ORDER BY id DESC');
$st->execute([$user['id']]);
$menus = $st->fetchAll();
$flash = flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Menu Saya | Sisa Baik</title>

    <link rel="stylesheet" href="../../bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="../../dashboard/dashboard.css">
    <link rel="stylesheet" href="../dashboard/panel.css">
</head>

<body data-title="Menu Saya">

    <!-- Sidebar & topbar dibuat oleh ../dashboard/panel.js (menu tiap peran ada di sana) -->
    <div class="panel" data-role="donatur" data-page="listings" data-user-name="<?= e($user['nama']) ?>" data-user-sub="<?= e(ucfirst($user['role'])) ?>">
        <aside class="sidebar offcanvas-lg offcanvas-start" id="sidebar" tabindex="-1" aria-label="Menu samping"></aside>

        <div class="panel-main">
            <header class="topbar" id="topbar"></header>

            <main class="panel-content" id="konten">
                <?php if ($flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['msg']) ?></div>
                <?php endif; ?>

                <div class="page-head">
                    <div>
                        <p>Kelola menu yang Anda bagikan.</p>
                    </div>
                    <div class="page-actions"><a class="btn btn-orange btn-sm" href="listing-form.php">Tambah menu</a></div>
                </div>
                <section class="panel-card flush ">
                    <div class="panel-card-head"><h2>Menu saya</h2></div>
                <div class="toolbar">
                    <label class="search-box"><span class="visually-hidden">Cari</span><span data-icon="search" data-size="16"></span><input type="search" class="form-control" placeholder="Cari menu…" data-search="tMy"></label>
                </div>
                <div class="toolbar"><div class="chips" role="group" aria-label="Filter status"><button type="button" class="chip active" data-chip-table="tMy" data-col="4" data-value="">Semua</button><button type="button" class="chip" data-chip-table="tMy" data-col="4" data-value="Aktif">Aktif</button><button type="button" class="chip" data-chip-table="tMy" data-col="4" data-value="Habis">Habis</button><button type="button" class="chip" data-chip-table="tMy" data-col="4" data-value="Nonaktif">Nonaktif</button></div></div>
                <div class="table-wrap">
                <table class="table table-hover align-middle panel-table" id="tMy">
                <thead><tr><th scope="col">Menu</th><th scope="col">Kategori</th><th scope="col">Harga</th><th scope="col">Stok</th><th scope="col">Status</th><th scope="col" class="no-export text-end">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($menus as $m): [$label, $cls] = menu_status_label($m); ?>
                <tr>
                    <td><div class="cell-flex"><img class="thumb" src="<?= e(img_url($m['gambar'])) ?>" alt="" loading="lazy"><div><div class="cell-main"><?= e($m['nama']) ?></div><div class="cell-sub">Ambil sampai <?= e(date('d/m H:i', strtotime($m['expires_at']))) ?></div></div></div></td>
                    <td><?= e(ucfirst($m['kategori'])) ?></td>
                    <td><?= e(rupiah((int) $m['harga'])) ?></td>
                    <td><?= (int) $m['stok'] ?></td>
                    <td><span class="status <?= e($cls) ?>"><?= e($label) ?></span></td>
                    <td><div class="actions">
                        <a class="btn btn-ghost btn-sm" href="listing-form.php?id=<?= (int) $m['id'] ?>">Ubah</a>
                        <form method="POST" action="listings.php" class="d-inline">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="action" value="toggle">
                            <button type="submit" class="btn btn-sm btn-soft"><?= $m['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                        </form>
                        <form method="POST" action="listings.php" class="d-inline" onsubmit="return confirm('Hapus menu <?= e(addslashes($m['nama'])) ?>? Kalau sudah pernah dipesan, menu hanya dinonaktifkan.')">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="action" value="delete">
                            <button type="submit" class="btn btn-sm btn-danger-soft">Hapus</button>
                        </form>
                    </div></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
                </table>
                </div>
                <p class="empty-state" id="tMy-empty" <?= $menus ? 'hidden' : '' ?>><?= $menus ? 'Tidak ada data yang cocok.' : 'Belum ada menu. Klik “Tambah menu” untuk mulai berbagi.' ?></p>

                </section>
            </main>
        </div>
    </div>

    <script src="../../bootstrap/js/bootstrap.bundle.js"></script>
    <script src="../dashboard/panel.js"></script>
</body>
</html>
