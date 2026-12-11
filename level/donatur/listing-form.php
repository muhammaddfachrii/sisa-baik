<?php
/* Langkah 1: tambah / ubah menu donatur (menggantikan listing-form.html). Simpan di level/donatur/listing-form.php */
require_once __DIR__ . '/../../lib/menu.php';

$user = require_role('donatur');
$pdo  = db();
$id   = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

// Kalau ada id, menu itu HARUS milik donatur yang login. Kalau bukan, tolak.
$existing = null;
if ($id > 0) {
    $existing = find_owned_menu($id, (int) $user['id']);
    if (!$existing) {
        http_response_code(404);
        exit('Menu tidak ditemukan atau bukan milikmu.');
    }
}

$error = null;
$form  = $existing ?? [
    'id' => 0, 'nama' => '', 'kategori' => 'makanan', 'harga' => 8000, 'toko' => $user['nama'],
    'jarak_km' => 0.5, 'deskripsi' => '', 'keterangan' => '', 'stok' => 5, 'status' => 'aktif',
    'expires_at' => date('Y-m-d H:i:s', strtotime('+3 hours')), 'gambar' => null,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $newImage = null;
    try {
        $d        = validate_menu_input($_POST, $existing === null);
        $newImage = save_upload($_FILES['gambar'] ?? []);
        $gambar   = $newImage ?? ($existing['gambar'] ?? null);

        if ($existing) {
            $st = $pdo->prepare('UPDATE menus SET nama=?, kategori=?, harga=?, toko=?, jarak_km=?, deskripsi=?, keterangan=?, stok=?, status=?, expires_at=?, gambar=? WHERE id=? AND donatur_id=?');
            $st->execute([$d['nama'], $d['kategori'], $d['harga'], $d['toko'], $d['jarak_km'], $d['deskripsi'], $d['keterangan'], $d['stok'], $d['status'], $d['expires_at'], $gambar, $existing['id'], $user['id']]);
            if ($newImage) {
                remove_old_upload($existing['gambar']);
            }
        } else {
            $st = $pdo->prepare('INSERT INTO menus (donatur_id, nama, kategori, harga, toko, jarak_km, deskripsi, keterangan, stok, status, expires_at, gambar) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
            $st->execute([$user['id'], $d['nama'], $d['kategori'], $d['harga'], $d['toko'], $d['jarak_km'], $d['deskripsi'], $d['keterangan'], $d['stok'], $d['status'], $d['expires_at'], $gambar]);
        }
        flash('success', 'Menu disimpan.');
        header('Location: listings.php');
        exit;
    } catch (RuntimeException $ex) {
        $error = $ex->getMessage();
        $form  = array_merge($form, $d ?? [], array_intersect_key($_POST, $form));
        if ($newImage) {
            remove_old_upload($newImage); // validasi lolos tapi gagal simpan: jangan tinggalkan file yatim
        }
    }
}

$isEdit  = $existing !== null;
$expires = date('Y-m-d\TH:i', strtotime((string) $form['expires_at']) ?: time());
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title><?= $isEdit ? 'Ubah' : 'Tambah' ?> Menu | Sisa Baik</title>

    <link rel="stylesheet" href="../../bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="../../dashboard/dashboard.css">
    <link rel="stylesheet" href="../dashboard/panel.css">
</head>

<body data-title="<?= $isEdit ? 'Ubah' : 'Tambah' ?> Menu">

    <!-- Sidebar & topbar dibuat oleh ../dashboard/panel.js (menu tiap peran ada di sana) -->
    <div class="panel" data-role="donatur" data-page="listing-form" data-user-name="<?= e($user['nama']) ?>" data-user-sub="<?= e(ucfirst($user['role'])) ?>">
        <aside class="sidebar offcanvas-lg offcanvas-start" id="sidebar" tabindex="-1" aria-label="Menu samping"></aside>

        <div class="panel-main">
            <header class="topbar" id="topbar"></header>

            <main class="panel-content" id="konten">
                <?php if ($error): ?>
                    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
                <?php endif; ?>

                <div class="page-head">
                    <div>
                        <p>Isi detail menu surplus yang ingin dibagikan.</p>
                    </div>
                    <div class="page-actions"></div>
                </div>
                <section class="panel-card ">
                    <div class="panel-card-head"><h2>Detail menu</h2></div>
                <form method="POST" action="listing-form.php<?= $isEdit ? '?id=' . (int) $existing['id'] : '' ?>" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <div class="field"><label class="form-label" for="nama">Nama menu</label><input type="text" class="form-control" id="nama" name="nama" value="<?= e($form['nama']) ?>" placeholder="mis. Nasi Kandar" required maxlength="120"></div>
                            <div class="field"><label class="form-label" for="kategori">Kategori</label><select class="form-select" id="kategori" name="kategori"><?php foreach (KATEGORI as $k): ?><option value="<?= e($k) ?>" <?= $form['kategori'] === $k ? 'selected' : '' ?>><?= e(ucfirst($k)) ?></option><?php endforeach; ?></select></div>
                            <div class="field"><label class="form-label" for="toko">Nama toko</label><input type="text" class="form-control" id="toko" name="toko" value="<?= e($form['toko']) ?>" required maxlength="120"></div>
                            <div class="field"><label class="form-label" for="deskripsi">Deskripsi singkat</label><input type="text" class="form-control" id="deskripsi" name="deskripsi" value="<?= e($form['deskripsi']) ?>" placeholder="Satu kalimat untuk kartu di beranda" required maxlength="255"></div>
                            <div class="field"><label class="form-label" for="keterangan">Keterangan</label>
                            <textarea class="form-control" id="keterangan" name="keterangan" rows="4" required placeholder="Isi menu, kondisi, dan alasan surplus"><?= e($form['keterangan']) ?></textarea>
                            <div class="form-text">Jelaskan dengan jujur agar pembeli tahu kondisi makanan.</div></div>
                        </div>
                        <div class="col-md-5">
                            <div class="field"><label class="form-label" for="price">Harga (Rp)</label><input type="number" class="form-control" id="price" name="harga" value="<?= (int) $form['harga'] ?>" required min="0" step="500"></div>
                            <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" role="switch" id="free" name="free" value="1" data-toggle-disable="#price" <?= (int) $form['harga'] === 0 ? 'checked' : '' ?>><label class="form-check-label" for="free">Gratis (donasi penuh)</label></div>
                            <div class="field"><label class="form-label" for="qty">Jumlah porsi (stok)</label><input type="number" class="form-control" id="qty" name="stok" value="<?= (int) $form['stok'] ?>" required min="0" max="9999"></div>
                            <div class="field"><label class="form-label" for="jarak">Jarak (km)</label><input type="number" class="form-control" id="jarak" name="jarak_km" value="<?= e($form['jarak_km']) ?>" required min="0" max="99.9" step="0.1"></div>
                            <div class="field"><label class="form-label" for="expires">Batas waktu ambil</label><input type="datetime-local" class="form-control" id="expires" name="expires_at" value="<?= e($expires) ?>" required><div class="form-text">Setelah waktu ini menu tidak bisa dipesan lagi.</div></div>
                            <div class="field"><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><option value="aktif" <?= $form['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option><option value="nonaktif" <?= $form['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option></select></div>
                        </div>
                    </div>
                    <div class="field"><span class="form-label d-block">Foto menu</span>
                        <div class="upload"><img id="pv" src="<?= e(img_url($form['gambar'] ?? null)) ?>" alt="Pratinjau foto">
                        <div><input class="form-control" type="file" name="gambar" accept="image/jpeg,image/png,image/webp" data-preview="#pv" aria-label="Unggah foto"><div class="form-text">JPG, PNG, atau WEBP, maksimal 2 MB.<?= $isEdit ? ' Kosongkan kalau tidak ingin mengganti foto.' : '' ?></div></div></div>
                    </div>
                    <div class="form-actions"><button type="submit" class="btn btn-orange">Simpan menu</button><a class="btn btn-ghost" href="listings.php">Batal</a></div>
                </form>
                </section>
            </main>
        </div>
    </div>

    <script src="../../bootstrap/js/bootstrap.bundle.js"></script>
    <script src="../dashboard/panel.js"></script>
</body>
</html>
