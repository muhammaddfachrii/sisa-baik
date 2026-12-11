<?php
/* level/admin/admin.php */
require_once __DIR__ . '/../../lib/pesanan.php';
require_once __DIR__ . '/../../lib/panel.php';

$user = require_role('admin');   // hanya admin
$pdo  = db();

function hitung(PDO $pdo, string $sql): int { return (int) $pdo->query($sql)->fetchColumn(); }

$rows = [];
foreach ($pdo->query("SELECT o.id, o.qty, o.total, o.status, o.created_at, m.nama AS menu, u.nama AS pembeli
     FROM orders o JOIN menus m ON m.id = o.menu_id JOIN users u ON u.id = o.buyer_id
     ORDER BY o.id DESC LIMIT 5") as $o) {
    $rows[] = [kode_pesanan((int) $o['id']), $o['pembeli'], $o['menu'], rupiah((int) $o['total']), status_pesanan($o['status'])[0]];
}

panel_atas($user, 'index', 'Dashboard Admin');
panel_angka([
    'Total pengguna'      => hitung($pdo, "SELECT COUNT(*) FROM users"),
    'Donatur aktif'       => hitung($pdo, "SELECT COUNT(*) FROM users WHERE role='donatur' AND status='aktif'"),
    'Menunggu verifikasi' => hitung($pdo, "SELECT COUNT(*) FROM users WHERE role='donatur' AND status='menunggu'"),
    'Menu tersedia'       => hitung($pdo, "SELECT COUNT(*) FROM menus WHERE status='aktif' AND stok > 0 AND expires_at > NOW()"),
]);
echo '<p><a class="btn btn-soft btn-sm" href="donatur.php">Tinjau donatur</a></p>';
panel_tabel('Pesanan terbaru', ['ID', 'Pembeli', 'Menu', 'Total', 'Status'], $rows);
panel_bawah();
