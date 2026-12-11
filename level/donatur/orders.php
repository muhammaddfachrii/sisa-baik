<?php
/* Langkah 4: donatur mengelola pesanan masuk (menggantikan orders.html). Simpan di level/donatur/orders.php
 * - Hanya pesanan untuk menu milik donatur yang login.
 * - Alur status: menunggu -> diproses -> siap -> selesai. Batal boleh dari menunggu/diproses/siap.
 * - Pembatalan mengembalikan stok SATU kali: status diubah dalam transaksi dan baris pesanan dikunci,
 *   jadi pembatalan kedua (refresh/kirim ulang/klik dobel) tidak menambah stok lagi. */
require_once __DIR__ . '/../../lib/menu.php';

class AksiDitolak extends RuntimeException
{
}

const ALUR = [
    'terima'  => ['dari' => ['menunggu'],                         'ke' => 'diproses', 'pesan' => 'Pesanan diterima dan sedang diproses.'],
    'siap'    => ['dari' => ['diproses'],                         'ke' => 'siap',     'pesan' => 'Pesanan ditandai siap diambil.'],
    'selesai' => ['dari' => ['siap'],                             'ke' => 'selesai',  'pesan' => 'Pesanan selesai. Riwayatnya ada di halaman Riwayat.'],
    'batal'   => ['dari' => ['menunggu', 'diproses', 'siap'],     'ke' => 'batal',    'pesan' => 'Pesanan dibatalkan dan stok dikembalikan.'],
];

/** [label tampil, kelas CSS panel] untuk tiap status pesanan. */
function status_pesanan(string $s): array
{
    return [
        'menunggu' => ['Menunggu konfirmasi', 'warn'],
        'diproses' => ['Diproses', 'info'],
        'siap'     => ['Siap diambil', 'info'],
        'selesai'  => ['Selesai', 'ok'],
        'batal'    => ['Dibatalkan', 'bad'],
    ][$s] ?? [$s, 'mute'];
}

function kode_pesanan(int $id): string
{
    return '#SB-' . $id;
}

function form_aksi(int $id, string $aksi, string $label, string $kelas, string $konfirmasi = ''): string
{
    $onsubmit = $konfirmasi !== '' ? ' onsubmit="return confirm(\'' . e(addslashes($konfirmasi)) . '\')"' : '';
    return '<form method="POST" action="orders.php" class="d-inline"' . $onsubmit . '>'
        . csrf_field()
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<input type="hidden" name="aksi" value="' . e($aksi) . '">'
        . '<button type="submit" class="btn btn-sm ' . e($kelas) . '">' . e($label) . '</button></form>';
}

$user = require_role('donatur');
$pdo  = db();

/* ---------- POST ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = (string) ($_POST['aksi'] ?? '');

    if ($aksi === 'cek') {
        // Cek kode ambil yang disebutkan pembeli (hanya pesanan di tokomu).
        $kode = strtoupper(trim((string) ($_POST['kode'] ?? '')));
        if (!preg_match('/^[A-Z0-9]{4,8}$/', $kode)) {
            flash('danger', 'Format kode tidak valid. Kode terdiri dari 4 sampai 8 huruf/angka.');
        } else {
            $st = $pdo->prepare('SELECT o.id, o.qty, o.total, o.status, m.nama AS menu, u.nama AS pembeli
                                 FROM orders o JOIN menus m ON m.id = o.menu_id JOIN users u ON u.id = o.buyer_id
                                 WHERE o.kode_ambil = ? AND m.donatur_id = ?');
            $st->execute([$kode, $user['id']]);
            $o = $st->fetch();
            if (!$o) {
                flash('danger', 'Kode tidak cocok dengan pesanan mana pun di tokomu.');
            } else {
                [$label] = status_pesanan($o['status']);
                $info = 'Kode cocok: ' . kode_pesanan((int) $o['id']) . ', ' . $o['pembeli'] . ', ' . $o['menu']
                      . ' × ' . (int) $o['qty'] . ', ' . rupiah((int) $o['total']) . '. Status: ' . $label . '.';
                if ($o['status'] === 'siap') {
                    flash('success', $info . ' Silakan serahkan pesanan, lalu klik "Selesaikan pesanan".');
                } elseif (in_array($o['status'], ['selesai', 'batal'], true)) {
                    flash('danger', $info . ' Pesanan ini sudah tidak aktif.');
                } else {
                    flash('warning', $info . ' Pesanan belum siap diambil.');
                }
            }
        }
    } elseif (isset(ALUR[$aksi])) {
        $oid = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $a   = ALUR[$aksi];
        try {
            if (!$oid) {
                throw new AksiDitolak('Pesanan tidak valid.');
            }
            $pdo->beginTransaction();
            // Kunci baris pesanan (dan menunya) + pastikan menu itu milik donatur ini.
            $st = $pdo->prepare('SELECT o.id, o.menu_id, o.qty, o.status FROM orders o
                                 JOIN menus m ON m.id = o.menu_id
                                 WHERE o.id = ? AND m.donatur_id = ? FOR UPDATE');
            $st->execute([$oid, $user['id']]);
            $o = $st->fetch();
            if (!$o) {
                throw new AksiDitolak('Pesanan tidak ditemukan atau bukan untuk menumu.');
            }
            if (!in_array($o['status'], $a['dari'], true)) {
                [$label] = status_pesanan($o['status']);
                throw new AksiDitolak('Pesanan ' . kode_pesanan((int) $o['id']) . ' berstatus "' . $label . '", jadi aksi ini tidak bisa dilakukan. Stok tidak diubah.');
            }
            $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$a['ke'], $o['id']]);
            if ($aksi === 'batal') {
                $pdo->prepare('UPDATE menus SET stok = stok + ? WHERE id = ?')->execute([$o['qty'], $o['menu_id']]);
            }
            $pdo->commit();
            flash('success', kode_pesanan((int) $o['id']) . ': ' . $a['pesan']);
        } catch (AksiDitolak $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash('danger', $ex->getMessage());
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('orders.php: ' . $ex->getMessage());
            flash('danger', 'Terjadi kesalahan. Coba lagi.');
        }
    }
    header('Location: orders.php');
    exit;
}

/* ---------- Daftar pesanan masuk (yang masih aktif) ---------- */
$st = $pdo->prepare("SELECT o.id, o.qty, o.total, o.status, o.created_at, m.nama AS menu, u.nama AS pembeli
                     FROM orders o
                     JOIN menus m ON m.id = o.menu_id
                     JOIN users u ON u.id = o.buyer_id
                     WHERE m.donatur_id = ? AND o.status IN ('menunggu', 'diproses', 'siap')
                     ORDER BY FIELD(o.status, 'menunggu', 'diproses', 'siap'), o.created_at ASC, o.id ASC");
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
    <title>Pesanan Masuk | Sisa Baik</title>

    <link rel="stylesheet" href="../../bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="../../dashboard/dashboard.css">
    <link rel="stylesheet" href="../dashboard/panel.css">
</head>

<body data-title="Pesanan Masuk">

    <!-- Sidebar & topbar dibuat oleh ../dashboard/panel.js (menu tiap peran ada di sana) -->
    <div class="panel" data-role="donatur" data-page="orders" data-user-name="<?= e($user['nama']) ?>" data-user-sub="<?= e(ucfirst($user['role'])) ?>">
        <aside class="sidebar offcanvas-lg offcanvas-start" id="sidebar" tabindex="-1" aria-label="Menu samping"></aside>

        <div class="panel-main">
            <header class="topbar" id="topbar"></header>

            <main class="panel-content" id="konten">
                <?php if ($flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['msg']) ?></div>
                <?php endif; ?>

                <div class="page-head">
                    <div>
                        <p>Terima, siapkan, lalu serahkan pesanan kepada pembeli.</p>
                    </div>
                    <div class="page-actions"></div>
                </div>
                <section class="panel-card ">
                    <div class="panel-card-head"><h2>Cek kode pembeli</h2></div>
                <form method="POST" action="orders.php" class="d-flex flex-wrap gap-2 align-items-center">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="cek">
                    <label class="form-label mb-0" for="code">Kode pengambilan</label>
                    <input class="form-control" style="max-width:180px;text-transform:uppercase" id="code" name="kode" placeholder="mis. AB7K2XQ9" maxlength="8" required autocomplete="off">
                    <button type="submit" class="btn btn-soft">Cek kode</button>
                </form>
                </section>
                <div class="mb-4"></div><section class="panel-card flush ">
                    <div class="panel-card-head"><h2>Pesanan masuk</h2></div>
                <div class="toolbar">
                    <label class="search-box"><span class="visually-hidden">Cari</span><span data-icon="search" data-size="16"></span><input type="search" class="form-control" placeholder="Cari ID atau pembeli…" data-search="tInc"></label>
                </div>
                <div class="toolbar"><div class="chips" role="group" aria-label="Filter status"><button type="button" class="chip active" data-chip-table="tInc" data-col="4" data-value="">Semua</button><button type="button" class="chip" data-chip-table="tInc" data-col="4" data-value="Menunggu konfirmasi">Menunggu konfirmasi</button><button type="button" class="chip" data-chip-table="tInc" data-col="4" data-value="Diproses">Diproses</button><button type="button" class="chip" data-chip-table="tInc" data-col="4" data-value="Siap diambil">Siap diambil</button></div></div>
                <div class="table-wrap">
                <table class="table table-hover align-middle panel-table" id="tInc">
                <thead><tr><th scope="col">ID</th><th scope="col">Pembeli</th><th scope="col">Menu</th><th scope="col">Total</th><th scope="col">Status</th><th scope="col" class="no-export text-end">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($pesanan as $p): [$label, $cls] = status_pesanan($p['status']); $pid = (int) $p['id']; ?>
                <tr>
                    <td><span class="cell-main"><?= e(kode_pesanan($pid)) ?></span><div class="cell-sub"><?= e(date('d/m H:i', strtotime($p['created_at']))) ?></div></td>
                    <td><?= e($p['pembeli']) ?></td>
                    <td><?= e($p['menu']) ?> × <?= (int) $p['qty'] ?></td>
                    <td><?= e(rupiah((int) $p['total'])) ?></td>
                    <td><span class="status <?= e($cls) ?>"><?= e($label) ?></span></td>
                    <td><div class="actions">
                        <?php if ($p['status'] === 'menunggu'): ?>
                            <?= form_aksi($pid, 'terima', 'Terima pesanan', 'btn-orange') ?>
                            <?= form_aksi($pid, 'batal', 'Tolak', 'btn-danger-soft', 'Tolak pesanan ' . kode_pesanan($pid) . '? Stok akan dikembalikan.') ?>
                        <?php elseif ($p['status'] === 'diproses'): ?>
                            <?= form_aksi($pid, 'siap', 'Tandai siap diambil', 'btn-orange') ?>
                            <?= form_aksi($pid, 'batal', 'Batalkan', 'btn-danger-soft', 'Batalkan pesanan ' . kode_pesanan($pid) . '? Stok akan dikembalikan.') ?>
                        <?php elseif ($p['status'] === 'siap'): ?>
                            <?= form_aksi($pid, 'selesai', 'Selesaikan pesanan', 'btn-orange') ?>
                            <?= form_aksi($pid, 'batal', 'Batalkan', 'btn-danger-soft', 'Batalkan pesanan ' . kode_pesanan($pid) . '? Stok akan dikembalikan.') ?>
                        <?php endif; ?>
                    </div></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
                </table>
                </div>
                <p class="empty-state" id="tInc-empty" <?= $pesanan ? 'hidden' : '' ?>><?= $pesanan ? 'Tidak ada data yang cocok.' : 'Belum ada pesanan masuk.' ?></p>

                </section>
            </main>
        </div>
    </div>

    <script src="../../bootstrap/js/bootstrap.bundle.js"></script>
    <script src="../dashboard/panel.js"></script>
</body>
</html>
