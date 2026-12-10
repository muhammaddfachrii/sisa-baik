<?php
/* ===== BACKEND: kelola menu (simpan sebagai kelola/kelola.php) =====
 * Donatur : tambah / ubah / hapus menu miliknya sendiri
 * Admin   : kelola semua menu + lihat akun dan pesanan
 */
require_once __DIR__ . '/../config/db.php';

$user    = require_role('admin', 'donatur');
$isAdmin = $user['role'] === 'admin';
$pdo     = db();

/** Simpan gambar upload, kembalikan path relatif (img/uploads/xxx.jpg) atau null bila tidak ada file. */
function save_upload(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload gambar gagal. Coba lagi.');
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Ukuran gambar maksimal 2 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if ($ext === null || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Format gambar harus JPG, PNG, atau WEBP.');
    }
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) {
        throw new RuntimeException('Folder upload tidak bisa dibuat.');
    }
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        throw new RuntimeException('Gambar tidak bisa disimpan di server.');
    }
    return UPLOAD_REL . $name;
}

/** Hapus file gambar lama bila itu hasil upload (jangan hapus gambar bawaan). */
function remove_old_upload(?string $path): void
{
    if ($path && strpos($path, UPLOAD_REL) === 0) {
        $file = UPLOAD_DIR . basename($path);
        if (is_file($file)) {
            @unlink($file);
        }
    }
}

/** Ambil menu bila user berhak mengubahnya. */
function find_owned_menu(PDO $pdo, int $id, array $user): ?array
{
    $sql = 'SELECT * FROM menus WHERE id = ?';
    $params = [$id];
    if ($user['role'] !== 'admin') {
        $sql .= ' AND donatur_id = ?';
        $params[] = $user['id'];
    }
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetch() ?: null;
}

$formError = null;
$old = null; // isi form kembali bila validasi gagal

/* ---------- POST: simpan / hapus ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $menu = find_owned_menu($pdo, (int) ($_POST['id'] ?? 0), $user);
        if ($menu) {
            $pdo->prepare('DELETE FROM menus WHERE id = ?')->execute([$menu['id']]);
            remove_old_upload($menu['gambar']);
            flash('success', 'Menu "' . $menu['nama'] . '" dihapus.');
        } else {
            flash('danger', 'Menu tidak ditemukan.');
        }
        header('Location: kelola.php');
        exit;
    }

    if ($action === 'save') {
        $id   = (int) ($_POST['id'] ?? 0);
        $old  = [
            'id'         => $id,
            'nama'       => trim((string) ($_POST['nama'] ?? '')),
            'kategori'   => (string) ($_POST['kategori'] ?? ''),
            'harga'      => (string) ($_POST['harga'] ?? '0'),
            'toko'       => trim((string) ($_POST['toko'] ?? '')),
            'jarak_km'   => (string) ($_POST['jarak_km'] ?? '0'),
            'deskripsi'  => trim((string) ($_POST['deskripsi'] ?? '')),
            'keterangan' => trim((string) ($_POST['keterangan'] ?? '')),
            'stok'       => (string) ($_POST['stok'] ?? '1'),
            'status'     => (string) ($_POST['status'] ?? 'aktif'),
            'expires_at' => (string) ($_POST['expires_at'] ?? ''),
            'gambar'     => null,
        ];

        $newImage = null;
        try {
            $existing = $id > 0 ? find_owned_menu($pdo, $id, $user) : null;
            if ($id > 0 && !$existing) {
                throw new RuntimeException('Menu tidak ditemukan atau bukan milikmu.');
            }
            $old['gambar'] = $existing['gambar'] ?? null;

            if ($old['nama'] === '' || mb_strlen($old['nama']) > 120) {
                throw new RuntimeException('Nama menu wajib diisi (maksimal 120 karakter).');
            }
            if (!in_array($old['kategori'], KATEGORI, true)) {
                throw new RuntimeException('Pilih kategori yang valid.');
            }
            if (!ctype_digit($old['harga']) || (int) $old['harga'] > 10000000) {
                throw new RuntimeException('Harga harus berupa angka bulat (isi 0 untuk gratis).');
            }
            if ($old['toko'] === '' || mb_strlen($old['toko']) > 120) {
                throw new RuntimeException('Nama toko wajib diisi (maksimal 120 karakter).');
            }
            if (!is_numeric($old['jarak_km']) || (float) $old['jarak_km'] < 0 || (float) $old['jarak_km'] > 99.9) {
                throw new RuntimeException('Jarak harus antara 0 sampai 99,9 km.');
            }
            if ($old['deskripsi'] === '' || mb_strlen($old['deskripsi']) > 255) {
                throw new RuntimeException('Deskripsi singkat wajib diisi (maksimal 255 karakter).');
            }
            if ($old['keterangan'] === '') {
                throw new RuntimeException('Keterangan lengkap wajib diisi.');
            }
            if (!ctype_digit($old['stok']) || (int) $old['stok'] > 9999) {
                throw new RuntimeException('Stok harus berupa angka bulat.');
            }
            if (!in_array($old['status'], ['aktif', 'nonaktif'], true)) {
                throw new RuntimeException('Status tidak valid.');
            }
            $ts = strtotime($old['expires_at']);
            if ($ts === false) {
                throw new RuntimeException('Batas waktu pengambilan tidak valid.');
            }
            if ($id === 0 && $ts <= time()) {
                throw new RuntimeException('Batas waktu pengambilan harus di masa depan.');
            }
            $expires = date('Y-m-d H:i:s', $ts);

            $newImage = save_upload($_FILES['gambar'] ?? []);
            $data = [
                $old['nama'], $old['kategori'], (int) $old['harga'], $old['toko'],
                round((float) $old['jarak_km'], 1), $old['deskripsi'], $old['keterangan'],
                (int) $old['stok'], $old['status'], $expires,
            ];

            if ($id > 0) {
                $gambar = $newImage ?? $existing['gambar'];
                $pdo->prepare(
                    'UPDATE menus SET nama=?, kategori=?, harga=?, toko=?, jarak_km=?, deskripsi=?,
                            keterangan=?, stok=?, status=?, expires_at=?, gambar=? WHERE id=?'
                )->execute(array_merge($data, [$gambar, $id]));
                if ($newImage !== null) {
                    remove_old_upload($existing['gambar']);
                }
                flash('success', 'Menu "' . $old['nama'] . '" diperbarui.');
            } else {
                $pdo->prepare(
                    'INSERT INTO menus (nama, kategori, harga, toko, jarak_km, deskripsi, keterangan,
                            stok, status, expires_at, gambar, donatur_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
                )->execute(array_merge($data, [$newImage, $user['id']]));
                flash('success', 'Menu "' . $old['nama'] . '" ditambahkan.');
            }
            header('Location: kelola.php');
            exit;
        } catch (RuntimeException $ex) {
            // Bila gambar baru sudah terlanjur tersimpan tapi DB gagal, bersihkan
            if ($newImage !== null) {
                remove_old_upload($newImage);
            }
            $formError = $ex->getMessage();
        }
    }
}

/* ---------- Data untuk tampilan ---------- */
$flash = flash();

// Form: dari input yang gagal divalidasi, dari ?edit=ID, atau form kosong
$form = $old;
if ($form === null && isset($_GET['edit'])) {
    $form = find_owned_menu($pdo, (int) $_GET['edit'], $user);
    if ($form) {
        $form['expires_at'] = date('Y-m-d\TH:i', strtotime($form['expires_at']));
    }
}
if ($form === null) {
    $form = [
        'id' => 0, 'nama' => '', 'kategori' => 'makanan', 'harga' => '0', 'toko' => '',
        'jarak_km' => '0.5', 'deskripsi' => '', 'keterangan' => '', 'stok' => '1',
        'status' => 'aktif', 'expires_at' => date('Y-m-d\TH:i', strtotime('+3 hours')), 'gambar' => null,
    ];
}
$editing = (int) $form['id'] > 0;

// Daftar menu
if ($isAdmin) {
    $menus = $pdo->query(
        'SELECT m.*, u.nama AS pemilik FROM menus m JOIN users u ON u.id = m.donatur_id ORDER BY m.created_at DESC'
    )->fetchAll();
} else {
    $st = $pdo->prepare("SELECT m.*, '' AS pemilik FROM menus m WHERE m.donatur_id = ? ORDER BY m.created_at DESC");
    $st->execute([$user['id']]);
    $menus = $st->fetchAll();
}

// Pesanan terbaru
$ordersSql = 'SELECT o.id, o.qty, o.total, o.created_at, m.nama AS menu, b.nama AS pembeli
                FROM orders o
                JOIN menus m ON m.id = o.menu_id
                JOIN users b ON b.id = o.buyer_id';
if ($isAdmin) {
    $orders = $pdo->query($ordersSql . ' ORDER BY o.created_at DESC LIMIT 20')->fetchAll();
} else {
    $st = $pdo->prepare($ordersSql . ' WHERE m.donatur_id = ? ORDER BY o.created_at DESC LIMIT 20');
    $st->execute([$user['id']]);
    $orders = $st->fetchAll();
}

$users = $isAdmin
    ? $pdo->query('SELECT username, nama, email, role, created_at FROM users ORDER BY id')->fetchAll()
    : [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Kelola Menu | Sisa Baik</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="../dashboard/dashboard.css">
</head>

<body>

    <a class="skip-link" href="#konten">Lewati ke konten</a>

    <nav class="navbar site-nav sticky-top">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                        <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                    </svg>
                </span>
                <span class="brand-text">Sisa Baik</span>
            </a>
            <div class="d-flex align-items-center gap-3">
                <span class="small text-muted d-none d-sm-inline"><?= e($user['nama']) ?> · <?= e(ucfirst($user['role'])) ?></span>
                <a class="nav-back" href="../index.php">&larr; Beranda</a>
                <form action="../login/logout.php" method="POST" class="m-0">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm">Keluar</button>
                </form>
            </div>
        </div>
    </nav>

    <main id="konten" class="py-4 py-lg-5">
        <div class="container">

            <h1 class="h3 mb-1">Kelola menu</h1>
            <p class="text-muted mb-4">
                <?= $isAdmin ? 'Sebagai admin kamu bisa mengubah semua menu.' : 'Tambah dan ubah menu surplus dari tokomu.' ?>
            </p>

            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['msg']) ?></div>
            <?php endif; ?>

            <div class="row g-4">

                <!-- ===== FORM ===== -->
                <div class="col-lg-5">
                    <div class="card">
                        <div class="card-body">
                            <h2 class="h5 mb-3"><?= $editing ? 'Ubah menu' : 'Tambah menu baru' ?></h2>

                            <?php if ($formError): ?>
                                <div class="alert alert-danger py-2" role="alert"><?= e($formError) ?></div>
                            <?php endif; ?>

                            <form action="kelola.php" method="POST" enctype="multipart/form-data" novalidate>
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="save">
                                <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">

                                <div class="mb-3">
                                    <label class="form-label" for="nama">Nama menu</label>
                                    <input class="form-control" type="text" id="nama" name="nama" maxlength="120" value="<?= e($form['nama']) ?>" required>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-sm-6">
                                        <label class="form-label" for="kategori">Kategori</label>
                                        <select class="form-select" id="kategori" name="kategori">
                                            <?php foreach (KATEGORI as $k): ?>
                                                <option value="<?= e($k) ?>" <?= $form['kategori'] === $k ? 'selected' : '' ?>><?= e(ucfirst($k)) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label" for="harga">Harga (Rp)</label>
                                        <input class="form-control" type="number" id="harga" name="harga" min="0" step="500" value="<?= e($form['harga']) ?>" required>
                                        <div class="form-text">Isi 0 untuk gratis.</div>
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-sm-8">
                                        <label class="form-label" for="toko">Nama toko</label>
                                        <input class="form-control" type="text" id="toko" name="toko" maxlength="120" value="<?= e($form['toko']) ?>" required>
                                    </div>
                                    <div class="col-sm-4">
                                        <label class="form-label" for="jarak_km">Jarak (km)</label>
                                        <input class="form-control" type="number" id="jarak_km" name="jarak_km" min="0" max="99.9" step="0.1" value="<?= e($form['jarak_km']) ?>" required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" for="deskripsi">Deskripsi singkat (tampil di kartu)</label>
                                    <input class="form-control" type="text" id="deskripsi" name="deskripsi" maxlength="255" value="<?= e($form['deskripsi']) ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" for="keterangan">Keterangan lengkap (tampil di halaman detail)</label>
                                    <textarea class="form-control" id="keterangan" name="keterangan" rows="4" required><?= e($form['keterangan']) ?></textarea>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-sm-4">
                                        <label class="form-label" for="stok">Stok</label>
                                        <input class="form-control" type="number" id="stok" name="stok" min="0" max="9999" value="<?= e($form['stok']) ?>" required>
                                    </div>
                                    <div class="col-sm-8">
                                        <label class="form-label" for="expires_at">Batas pengambilan</label>
                                        <input class="form-control" type="datetime-local" id="expires_at" name="expires_at" value="<?= e($form['expires_at']) ?>" required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" for="status">Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="aktif" <?= $form['status'] === 'aktif' ? 'selected' : '' ?>>Aktif (tampil di beranda)</option>
                                        <option value="nonaktif" <?= $form['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif (disembunyikan)</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" for="gambar">Gambar menu</label>
                                    <?php if ($editing): ?>
                                        <div class="mb-2">
                                            <img src="<?= e(img_url($form['gambar'])) ?>" alt="Gambar saat ini" class="rounded" style="width:120px;height:90px;object-fit:cover;">
                                        </div>
                                    <?php endif; ?>
                                    <input class="form-control" type="file" id="gambar" name="gambar" accept="image/jpeg,image/png,image/webp">
                                    <div class="form-text">JPG, PNG, atau WEBP, maksimal 2 MB.<?= $editing ? ' Kosongkan untuk mempertahankan gambar saat ini.' : '' ?></div>
                                </div>

                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-orange"><?= $editing ? 'Simpan perubahan' : 'Tambah menu' ?></button>
                                    <?php if ($editing): ?>
                                        <a href="kelola.php" class="btn btn-ghost">Batal</a>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- ===== DAFTAR MENU ===== -->
                <div class="col-lg-7">
                    <div class="card mb-4">
                        <div class="card-body">
                            <h2 class="h5 mb-3">Daftar menu (<?= count($menus) ?>)</h2>

                            <?php if (!$menus): ?>
                                <p class="text-muted mb-0">Belum ada menu. Tambahkan lewat formulir di samping.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table align-middle">
                                        <thead>
                                            <tr>
                                                <th scope="col">Menu</th>
                                                <th scope="col">Harga</th>
                                                <th scope="col">Stok</th>
                                                <th scope="col">Status</th>
                                                <th scope="col" class="text-end">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($menus as $m):
                                            $habis = strtotime($m['expires_at']) <= time(); ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <img src="<?= e(img_url($m['gambar'])) ?>" alt="" class="rounded" style="width:48px;height:48px;object-fit:cover;">
                                                        <div>
                                                            <div class="fw-semibold"><?= e($m['nama']) ?></div>
                                                            <div class="small text-muted">
                                                                <?= e($m['toko']) ?><?= $isAdmin ? ' · oleh ' . e($m['pemilik']) : '' ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?= e(rupiah((int) $m['harga'])) ?></td>
                                                <td><?= (int) $m['stok'] ?></td>
                                                <td>
                                                    <?php if ($m['status'] === 'nonaktif'): ?>
                                                        <span class="badge text-bg-secondary">Nonaktif</span>
                                                    <?php elseif ($habis): ?>
                                                        <span class="badge text-bg-warning">Kedaluwarsa</span>
                                                    <?php else: ?>
                                                        <span class="badge text-bg-success">Aktif</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-end text-nowrap">
                                                    <a class="btn btn-sm btn-ghost" href="kelola.php?edit=<?= (int) $m['id'] ?>">Ubah</a>
                                                    <form action="kelola.php" method="POST" class="d-inline"
                                                          onsubmit="return confirm('Hapus menu ini? Pesanan terkait juga ikut terhapus.');">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- ===== PESANAN ===== -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <h2 class="h5 mb-3">Pesanan terbaru</h2>
                            <?php if (!$orders): ?>
                                <p class="text-muted mb-0">Belum ada pesanan.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table align-middle mb-0">
                                        <thead>
                                            <tr><th>Waktu</th><th>Menu</th><th>Pembeli</th><th>Jumlah</th><th>Total</th></tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($orders as $o): ?>
                                            <tr>
                                                <td class="text-nowrap"><?= e(date('d M Y H:i', strtotime($o['created_at']))) ?></td>
                                                <td><?= e($o['menu']) ?></td>
                                                <td><?= e($o['pembeli']) ?></td>
                                                <td><?= (int) $o['qty'] ?></td>
                                                <td><?= e(rupiah((int) $o['total'])) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($isAdmin): ?>
                    <!-- ===== AKUN (khusus admin) ===== -->
                    <div class="card">
                        <div class="card-body">
                            <h2 class="h5 mb-3">Akun terdaftar</h2>
                            <div class="table-responsive">
                                <table class="table align-middle mb-0">
                                    <thead>
                                        <tr><th>Username</th><th>Nama</th><th>Email</th><th>Level</th></tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($users as $u): ?>
                                        <tr>
                                            <td><?= e($u['username']) ?></td>
                                            <td><?= e($u['nama']) ?></td>
                                            <td><?= e($u['email']) ?></td>
                                            <td><span class="badge text-bg-light border"><?= e(ucfirst($u['role'])) ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            <span>© 2026 Sisa Baik</span>
            <span>Masih layak, jangan dibuang.</span>
        </div>
    </footer>

    <script src="../bootstrap/js/bootstrap.bundle.js"></script>
</body>
</html>
