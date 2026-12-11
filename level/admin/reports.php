<?php
/* level/admin/reports.php */
require_once __DIR__ . '/../../lib/pesanan.php';
require_once __DIR__ . '/../../lib/panel.php';

$user = require_role('admin');   // hanya admin
$pdo  = db();

$a = $pdo->query("SELECT COUNT(*) AS pesanan, COALESCE(SUM(qty),0) AS porsi, COALESCE(SUM(total),0) AS nilai
    FROM orders WHERE status = 'selesai'")->fetch();

$rows = [];
$sql = "SELECT u.nama, COUNT(o.id) AS pesanan, SUM(o.qty) AS porsi, SUM(o.total) AS nilai
    FROM orders o JOIN menus m ON m.id = o.menu_id JOIN users u ON u.id = m.donatur_id
    WHERE o.status = 'selesai' GROUP BY u.id, u.nama ORDER BY porsi DESC";
foreach ($pdo->query($sql) as $r) {
    $rows[] = [$r['nama'], $r['pesanan'], $r['porsi'], rupiah_total((int) $r['nilai'])];
}

panel_atas($user, 'reports', 'Laporan');
panel_angka(['Pesanan selesai' => $a['pesanan'], 'Porsi diselamatkan' => $a['porsi'], 'Nilai transaksi' => rupiah_total((int) $a['nilai'])]);
panel_tabel('Per donatur', ['Donatur', 'Pesanan', 'Porsi', 'Nilai'], $rows);
panel_bawah();
