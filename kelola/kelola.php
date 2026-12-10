<?php
require_once __DIR__ . '/../config/db.php';

$user    = require_role('admin', 'donatur');
$isAdmin = $user['role'] === 'admin';
$pdo     = db();

function find_menu(int $id, array $user): ?array
{
    $sql = 'SELECT * FROM menus WHERE id = ?';
    $p   = [$id];
    if ($user['role'] !== 'admin') { $sql .= ' AND donatur_id = ?'; $p[] = $user['id']; }
    $st = db()->prepare($sql);
    $st->execute($p);
    return $st->fetch() ?: null;
}

function save_upload(array $f): ?string
{
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Upload gagal. Maksimal 2 MB.');
    }
    $info = @getimagesize($f['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime'] ?? ''] ?? null;
    if (!$ext) throw new RuntimeException('Gambar harus JPG, PNG, atau WEBP.');
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $name)) {
        throw new RuntimeException('Gambar tidak bisa disimpan.');
    }
    return UPLOAD_REL . $name;
}

$fields = ['nama', 'kategori', 'harga', 'toko', 'jarak_km', 'deskripsi', 'keterangan', 'stok', 'status', 'expires_at'];
$error  = null;
$form   = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id   = (int) ($_POST['id'] ?? 0);
    $menu = $id ? find_menu($id, $user) : null;
    if ($id && !$menu) { http_response_code(404); exit('Menu tidak ditemukan.'); }

    if (($_POST['action'] ?? '') === 'delete' && $menu) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE menu_id = ?');
        $st->execute([$id]);
        if ($st->fetchColumn() > 0) {
            $pdo->prepare("UPDATE menus SET status = 'nonaktif' WHERE id = ?")->execute([$id]);
            flash('success', 'Menu sudah pernah dipesan, jadi dinonaktifkan.');
        } else {
            $pdo->prepare('DELETE FROM menus WHERE id = ?')->execute([$id]);
            flash('success', 'Menu dihapus.');
        }
        header('Location: kelola.php');
        exit;
    }

    $form = ['id' => $id];
    foreach ($fields as $k) $form[$k] = trim((string) ($_POST[$k] ?? ''));

    try {
        foreach ($fields as $k) {
            if ($form[$k] === '') throw new RuntimeException('Semua kolom wajib diisi.');
        }
        if (!in_array($form['kategori'], KATEGORI, true) || !in_array($form['status'], ['aktif', 'nonaktif'], true)) {
            throw new RuntimeException('Kategori atau status tidak valid.');
        }
        if (!ctype_digit($form['harga']) || !ctype_digit($form['stok']) || $form['harga'] > 10000000 || $form['stok'] > 9999) {
            throw new RuntimeException('Harga dan stok harus angka bulat yang wajar.');
        }
        if (!is_numeric($form['jarak_km']) || $form['jarak_km'] < 0 || $form['jarak_km'] > 99) {
            throw new RuntimeException('Jarak harus 0 sampai 99 km.');
        }
        $ts = strtotime($form['expires_at']);
        if ($ts === false) throw new RuntimeException('Batas waktu tidak valid.');

        $data = [];
        foreach ($fields as $k) $data[] = $k === 'expires_at' ? date('Y-m-d H:i:s', $ts) : $form[$k];
        $data[] = save_upload($_FILES['gambar'] ?? []) ?? ($menu['gambar'] ?? null);

        if ($id) {
            $sql    = 'UPDATE menus SET ' . implode('=?, ', $fields) . '=?, gambar=? WHERE id=?';
            $data[] = $id;
        } else {
            $sql    = 'INSERT INTO menus (' . implode(', ', $fields) . ', gambar, donatur_id) VALUES (' . str_repeat('?,', 11) . '?)';
            $data[] = $user['id'];
        }
        $pdo->prepare($sql)->execute($data);
        flash('success', 'Menu disimpan.');
        header('Location: kelola.php');
        exit;
    } catch (RuntimeException $ex) {
        $error = $ex->getMessage();
    }
}

if ($form === null && isset($_GET['edit'])) $form = find_menu((int) $_GET['edit'], $user);
$form ??= ['id' => 0, 'kategori' => 'makanan', 'harga' => 0, 'stok' => 1, 'jarak_km' => 0.5,
           'status' => 'aktif', 'expires_at' => date('Y-m-d H:i', strtotime('+3 hours'))];
$form['expires_at'] = date('Y-m-d\TH:i', strtotime($form['expires_at']) ?: time());

$st = $pdo->prepare('SELECT * FROM menus WHERE ? = 1 OR donatur_id = ? ORDER BY id DESC');
$st->execute([(int) $isAdmin, $user['id']]);
$menus = $st->fetchAll();
$flash = flash();

$inputs = ['nama' => 'text', 'toko' => 'text', 'harga' => 'number', 'stok' => 'number',
           'jarak_km' => 'number', 'deskripsi' => 'text', 'expires_at' => 'datetime-local'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Menu | Sisa Baik</title>
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="../dashboard/dashboard.css">
</head>
<body class="container py-4">
    <h1 class="h3">Kelola menu</h1>
    <p><?= e($user['nama']) ?> · <a href="../index.php">Beranda</a></p>
    <form action="../login/logout.php" method="POST"><?= csrf_field() ?><button class="btn btn-ghost btn-sm">Keluar</button></form>
    <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

    <form method="POST" action="kelola.php" enctype="multipart/form-data" class="my-3">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
        <?php foreach ($inputs as $name => $type): ?>
            <label class="form-label d-block"><?= e($name) ?>
                <input class="form-control" type="<?= $type ?>" name="<?= $name ?>" step="<?= $name === 'jarak_km' ? '0.1' : ($type === 'number' ? '1' : '') ?>" value="<?= e($form[$name] ?? '') ?>" required>
            </label>
        <?php endforeach; ?>
        <?php foreach (['kategori' => KATEGORI, 'status' => ['aktif', 'nonaktif']] as $name => $opts): ?>
            <label class="form-label d-block"><?= $name ?>
                <select class="form-select" name="<?= $name ?>">
                    <?php foreach ($opts as $o): ?><option <?= $form[$name] === $o ? 'selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?>
                </select>
            </label>
        <?php endforeach; ?>
        <label class="form-label d-block">keterangan<textarea class="form-control" name="keterangan" required><?= e($form['keterangan'] ?? '') ?></textarea></label>
        <label class="form-label d-block">gambar<input class="form-control" type="file" name="gambar" accept="image/*"></label>
        <button class="btn btn-orange">Simpan</button>
    </form>

    <table class="table">
        <tr><th>Menu</th><th>Harga</th><th>Stok</th><th>Status</th><th>Aksi</th></tr>
        <?php foreach ($menus as $m): ?>
        <tr>
            <td><?= e($m['nama']) ?></td><td><?= rupiah((int) $m['harga']) ?></td><td><?= (int) $m['stok'] ?></td><td><?= e($m['status']) ?></td>
            <td>
                <a href="kelola.php?edit=<?= (int) $m['id'] ?>">Ubah</a>
                <form method="POST" action="kelola.php" class="d-inline" onsubmit="return confirm('Hapus menu ini?')">
                    <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>
