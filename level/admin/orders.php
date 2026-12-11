<?php
/* level/admin/orders.php */
require_once __DIR__ . '/../../lib/pesanan.php';
require_once __DIR__ . '/../../lib/panel.php';

$user = require_role('admin');   // hanya admin
$pdo  = db();

$rows = [];
foreach ($pdo->query("SELECT o.id, o.qty, o.total, o.status, o.created_at, m.nama AS menu, u.nama AS pembeli
     FROM orders o JOIN menus m ON m.id = o.menu_id JOIN users u ON u.id = o.buyer_id
     ORDER BY o.id DESC") as $o) {
    $rows[] = [kode_pesanan((int) $o['id']), tanggal_id($o['created_at']), $o['pembeli'],
               $o['menu'] . ' x' . $o['qty'], rupiah((int) $o['total']), status_pesanan($o['status'])[0]];
}

panel_atas($user, 'orders', 'Semua Pesanan');
panel_tabel('Semua pesanan', ['ID', 'Tanggal', 'Pembeli', 'Menu', 'Total', 'Status'], $rows);
panel_bawah();
