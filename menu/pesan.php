<?php
/* Langkah 3: pembeli memesan. Menerima POST dari menu/menu.php. Simpan di menu/pesan.php
 * - Hanya pembeli yang login, wajib CSRF.
 * - Harga/total dihitung di server dari tabel menus (angka dari browser diabaikan).
 * - Stok dikunci (FOR UPDATE) lalu dikurangi dalam satu transaksi.
 * - kode_ambil acak 8 karakter, unik (kolomnya UNIQUE; kalau bentrok, dicoba lagi). */
require_once __DIR__ . '/../lib/menu.php';

class PesananDitolak extends RuntimeException
{
}

function balik_dengan_pesan(string $tipe, string $pesan, string $ke): void
{
    flash($tipe, $pesan);
    header('Location: ' . $ke);
    exit;
}

function buat_kode_ambil(): string
{
    $abjad = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // tanpa 0/O/1/I agar tidak salah baca
    $kode  = '';
    for ($i = 0; $i < 8; $i++) {
        $kode .= $abjad[random_int(0, strlen($abjad) - 1)];
    }
    return $kode;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

$user = require_role('pembeli');
csrf_check();

$menuId = filter_var($_POST['menu_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$qty    = filter_var($_POST['qty'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 20]]);
$kembali = $menuId ? 'menu.php?id=' . $menuId : '../index.php';

if (!$menuId) {
    balik_dengan_pesan('danger', 'Menu tidak valid.', '../index.php');
}
if (!$qty) {
    balik_dengan_pesan('danger', 'Jumlah harus angka bulat antara 1 dan 20.', $kembali);
}

$pdo = db();
try {
    $pdo->beginTransaction();

    // Kunci baris menu: pembeli lain yang memesan menu yang sama menunggu sampai transaksi ini selesai.
    $st = $pdo->prepare('SELECT *, (expires_at > NOW()) AS belum_lewat FROM menus WHERE id = ? FOR UPDATE');
    $st->execute([$menuId]);
    $m = $st->fetch();

    if (!$m) {
        throw new PesananDitolak('Menu tidak ditemukan.');
    }
    if ($m['status'] !== 'aktif' || !(int) $m['belum_lewat']) {
        throw new PesananDitolak('Menu ini sudah tidak tersedia.');
    }
    if ((int) $m['stok'] <= 0) {
        throw new PesananDitolak('Stok menu ini sudah habis.');
    }
    if ((int) $m['stok'] < $qty) {
        throw new PesananDitolak('Stok tidak cukup. Sisa ' . (int) $m['stok'] . ' porsi.');
    }
    if ((int) $m['donatur_id'] === (int) $user['id']) {
        throw new PesananDitolak('Kamu tidak bisa memesan menu milikmu sendiri.');
    }

    $total = (int) $m['harga'] * $qty; // dari database, bukan dari browser

    $up = $pdo->prepare('UPDATE menus SET stok = stok - ? WHERE id = ? AND stok >= ?');
    $up->execute([$qty, $menuId, $qty]);
    if ($up->rowCount() !== 1) {
        throw new PesananDitolak('Stok tidak cukup. Coba lagi.');
    }

    $ins   = $pdo->prepare("INSERT INTO orders (menu_id, buyer_id, qty, total, status, kode_ambil) VALUES (?, ?, ?, ?, 'menunggu', ?)");
    $kode  = null;
    for ($i = 0; $i < 10 && $kode === null; $i++) {
        $coba = buat_kode_ambil();
        try {
            $ins->execute([$menuId, $user['id'], $qty, $total, $coba]);
            $kode = $coba;
        } catch (PDOException $ex) {
            if (($ex->errorInfo[1] ?? 0) !== 1062) { // 1062 = kode bentrok, coba kode lain
                throw $ex;
            }
        }
    }
    if ($kode === null) {
        throw new RuntimeException('Gagal membuat kode ambil.');
    }

    $pdo->commit();
} catch (PesananDitolak $ex) {
    $pdo->rollBack();
    balik_dengan_pesan('danger', $ex->getMessage(), $kembali);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('pesan.php: ' . $ex->getMessage());
    balik_dengan_pesan('danger', 'Terjadi kesalahan saat memproses pesanan. Coba lagi.', $kembali);
}

balik_dengan_pesan(
    'success',
    'Pesanan berhasil! Kode ambil kamu: ' . $kode . '. Total ' . rupiah($total) . ', bayar di tempat saat mengambil.',
    $kembali
);
