<?php
/* level/donatur/donatur.php - dashboard donatur (menggantikan donatur.html) */
require_once __DIR__ . '/../../lib/pesanan.php';
require_once __DIR__ . '/../../lib/panel.php';

$user = require_role('donatur');
$pdo  = db();
$id   = (int) $user['id'];   // semua data dibatasi ke donatur yang login

/* Ambil satu angka dari database */
function angka(PDO $pdo, string $sql, int $id): int
{
    $st = $pdo->prepare($sql);
    $st->execute([$id]);
    return (int) $st->fetchColumn();
}

$gabung = 'FROM orders o JOIN menus m ON m.id = o.menu_id WHERE m.donatur_id = ?';

/* 5 pesanan terbaru untuk menu milik donatur ini */
$st = $pdo->prepare("SELECT o.id, o.total, o.status, m.nama AS menu, u.nama AS pembeli
    FROM orders o JOIN menus m ON m.id = o.menu_id JOIN users u ON u.id = o.buyer_id
    WHERE m.donatur_id = ? ORDER BY o.id DESC LIMIT 5");
$st->execute([$id]);
$rows = [];
foreach ($st as $o) {
    $rows[] = [kode_pesanan((int) $o['id']), $o['pembeli'], $o['menu'], rupiah((int) $o['total']), status_pesanan($o['status'])[0]];
}

panel_atas($user, 'index', 'Dashboard');
panel_angka([
    'Menu tampil'         => angka($pdo, "SELECT COUNT(*) FROM menus WHERE donatur_id = ? AND status = 'aktif' AND stok > 0 AND expires_at > NOW()", $id),
    'Menunggu konfirmasi' => angka($pdo, "SELECT COUNT(*) $gabung AND o.status = 'menunggu'", $id),
    'Porsi tersalurkan'   => angka($pdo, "SELECT COALESCE(SUM(o.qty),0) $gabung AND o.status = 'selesai'", $id),
    'Pendapatan'          => rupiah_total(angka($pdo, "SELECT COALESCE(SUM(o.total),0) $gabung AND o.status = 'selesai'", $id)),
]);
panel_tabel('Pesanan terbaru', ['ID', 'Pembeli', 'Menu', 'Total', 'Status'], $rows);
panel_bawah();
