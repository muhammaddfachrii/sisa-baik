<?php
/* level/admin/categories.php */
require_once __DIR__ . '/../../lib/pesanan.php';
require_once __DIR__ . '/../../lib/panel.php';

$user = require_role('admin');   // hanya admin
$pdo  = db();

/* Proses form tambah / hapus */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['aksi'] ?? '') === 'tambah') {
        $nama = mb_strtolower(trim($_POST['nama'] ?? ''));
        $desk = trim($_POST['deskripsi'] ?? '');
        $cek  = $pdo->prepare('SELECT id FROM categories WHERE nama = ?');
        $cek->execute([$nama]);
        if ($nama === '' || mb_strlen($nama) > 50 || mb_strlen($desk) > 255) {
            flash('danger', 'Nama wajib diisi (maks 50), deskripsi maks 255 karakter.');
        } elseif ($cek->fetch()) {
            flash('danger', 'Kategori sudah ada.');
        } else {
            $pdo->prepare('INSERT INTO categories (nama, deskripsi) VALUES (?, ?)')->execute([$nama, $desk]);
            flash('success', 'Kategori ditambahkan.');
        }
    } else {
        // hanya terhapus kalau tidak dipakai menu mana pun
        $st = $pdo->prepare('DELETE FROM categories WHERE id = ? AND nama NOT IN (SELECT kategori FROM menus)');
        $st->execute([(int) ($_POST['id'] ?? 0)]);
        $st->rowCount() ? flash('success', 'Kategori dihapus.') : flash('danger', 'Kategori masih dipakai menu.');
    }
    header('Location: categories.php');
    exit;
}

$data = $pdo->query('SELECT c.id, c.nama, c.deskripsi,
    (SELECT COUNT(*) FROM menus m WHERE m.kategori = c.nama) AS jumlah
    FROM categories c ORDER BY c.nama')->fetchAll();

panel_atas($user, 'categories', 'Kategori');
?>
<section class="panel-card">
    <div class="panel-card-head"><h2>Tambah kategori</h2></div>
    <form method="post">
        <?= csrf_field() ?>
        <div class="field"><label class="form-label" for="nama">Nama</label><input class="form-control" id="nama" name="nama" maxlength="50" required></div>
        <div class="field"><label class="form-label" for="deskripsi">Deskripsi</label><input class="form-control" id="deskripsi" name="deskripsi" maxlength="255"></div>
        <div class="form-actions"><button class="btn btn-orange" name="aksi" value="tambah">Tambah</button></div>
    </form>
</section>
<section class="panel-card flush">
    <div class="panel-card-head"><h2>Daftar kategori</h2></div>
    <div class="table-wrap"><table class="table align-middle panel-table">
    <thead><tr><th>Kategori</th><th>Deskripsi</th><th>Menu</th><th class="text-end">Aksi</th></tr></thead><tbody>
    <?php foreach ($data as $c): ?>
    <tr>
        <td><?= e(ucfirst($c['nama'])) ?></td><td><?= e($c['deskripsi']) ?></td><td><?= (int) $c['jumlah'] ?></td>
        <td><div class="actions"><form method="post" onsubmit="return confirm('Hapus kategori ini?')">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
            <button class="btn btn-sm btn-danger-soft" name="aksi" value="hapus">Hapus</button>
        </form></div></td>
    </tr>
    <?php endforeach; ?>
    </tbody></table></div>
</section>
<?php panel_bawah();
