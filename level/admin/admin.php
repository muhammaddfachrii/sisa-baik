<?php
require __DIR__ . '/../../config/db.php';
$user = require_role('admin');   // belum login → ke halaman login; bukan admin → ditolak
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Dashboard Admin | Sisa Baik</title>
        <meta name="csrf-token" content="<?= e(csrf_token()) ?>">

    <link rel="stylesheet" href="../../bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="../../dashboard/dashboard.css">
    <link rel="stylesheet" href="../dashboard/panel.css">
</head>

<body data-title="Dashboard Admin">

    <!-- Sidebar & topbar dibuat oleh ../dashboard/panel.js (menu tiap peran ada di sana) -->
        <div class="panel" data-role="admin" data-page="index"
         data-user-name="<?= e($user['nama']) ?>" data-user-sub="<?= e(ucfirst($user['role'])) ?>">
        <aside class="sidebar offcanvas-lg offcanvas-start" id="sidebar" tabindex="-1" aria-label="Menu samping"></aside>

        <div class="panel-main">
            <header class="topbar" id="topbar"></header>

            <main class="panel-content" id="konten">
                <div class="page-head">
                    <div>
                        <p>Ringkasan aktivitas Sisa Baik hari ini.</p>
                    </div>
                    <div class="page-actions"></div>
                </div>
                <div class="stat-grid">
                <div class="stat-card">
                    <div class="stat-top"><span class="stat-label">Total pengguna</span><span class="stat-icon" data-icon="users" data-size="18"></span></div>
                    <div class="stat-value">1.284</div>
                    <div class="stat-note">+36 minggu ini</div>
                </div>
                <div class="stat-card">
                    <div class="stat-top"><span class="stat-label">Donatur aktif</span><span class="stat-icon" data-icon="store" data-size="18"></span></div>
                    <div class="stat-value">86</div>
                    <div class="stat-note">3 menunggu verifikasi</div>
                </div>
                <div class="stat-card">
                    <div class="stat-top"><span class="stat-label">Menu tersedia</span><span class="stat-icon" data-icon="box" data-size="18"></span></div>
                    <div class="stat-value">112</div>
                    <div class="stat-note">4 dilaporkan</div>
                </div>
                <div class="stat-card">
                    <div class="stat-top"><span class="stat-label">Pesanan hari ini</span><span class="stat-icon" data-icon="bag" data-size="18"></span></div>
                    <div class="stat-value">58</div>
                    <div class="stat-note">Porsi diselamatkan: 71</div>
                </div>
                </div>
                <div class="grid-2">
                <section class="panel-card ">
                    <div class="panel-card-head"><h2>Pesanan 7 hari terakhir</h2></div>
                <div class="bars" role="img" aria-label="Grafik batang"><div class="bar-col"><span class="bar-val">34</span><div class="bar-track"><div class="bar" style="--h:46%"></div></div><span>Sen</span></div><div class="bar-col"><span class="bar-val">41</span><div class="bar-track"><div class="bar" style="--h:55%"></div></div><span>Sel</span></div><div class="bar-col"><span class="bar-val">38</span><div class="bar-track"><div class="bar" style="--h:51%"></div></div><span>Rab</span></div><div class="bar-col"><span class="bar-val">52</span><div class="bar-track"><div class="bar" style="--h:70%"></div></div><span>Kam</span></div><div class="bar-col"><span class="bar-val">61</span><div class="bar-track"><div class="bar" style="--h:82%"></div></div><span>Jum</span></div><div class="bar-col"><span class="bar-val">74</span><div class="bar-track"><div class="bar" style="--h:100%"></div></div><span>Sab</span></div><div class="bar-col"><span class="bar-val">58</span><div class="bar-track"><div class="bar" style="--h:78%"></div></div><span>Min</span></div></div>
                </section>
                <section class="panel-card ">
                    <div class="panel-card-head"><h2>Donatur menunggu verifikasi</h2><a href="donatur.html">Lihat semua</a></div>
                <ul class="list-rows"><li><span class="avatar">KT</span><div class="grow"><div class="cell-main">Kedai Teduh</div><div class="cell-sub">Kafe · daftar 07 Des 2026</div></div><a class="btn btn-soft btn-sm" href="donatur.html">Tinjau</a></li><li><span class="avatar">PN</span><div class="grow"><div class="cell-main">Pizza Nusantara</div><div class="cell-sub">Restoran · daftar 06 Des 2026</div></div><a class="btn btn-soft btn-sm" href="donatur.html">Tinjau</a></li><li><span class="avatar">BP</span><div class="grow"><div class="cell-main">Bakery Pagi</div><div class="cell-sub">Toko roti · daftar 05 Des 2026</div></div><a class="btn btn-soft btn-sm" href="donatur.html">Tinjau</a></li></ul>
                </section>
                </div>
                <section class="panel-card flush ">
                    <div class="panel-card-head"><h2>Pesanan terbaru</h2><a href="orders.html">Semua pesanan</a></div>
                <div class="table-wrap">
                <table class="table table-hover align-middle panel-table" id="tOrders">
                <thead><tr><th scope="col">ID</th><th scope="col">Pembeli</th><th scope="col">Menu</th><th scope="col">Total</th><th scope="col">Status</th></tr></thead>
                <tbody>
                <tr><td><span class="cell-main">#SB-1042</span></td><td>Dewi Lestari</td><td>Nasi Kandar</td><td>Rp 16.000</td><td><span class="status warn">Menunggu konfirmasi</span></td></tr>
                <tr><td><span class="cell-main">#SB-1041</span></td><td>Rizky Hamdani</td><td>Ayam Goreng</td><td>Gratis</td><td><span class="status info">Diproses</span></td></tr>
                <tr><td><span class="cell-main">#SB-1040</span></td><td>Budi Santoso</td><td>Roti Manis Campur</td><td>Rp 10.000</td><td><span class="status info">Siap diambil</span></td></tr>
                <tr><td><span class="cell-main">#SB-1039</span></td><td>Dewi Lestari</td><td>Spageti</td><td>Rp 12.000</td><td><span class="status ok">Selesai</span></td></tr>
                <tr><td><span class="cell-main">#SB-1038</span></td><td>Putri Ananda</td><td>Pizza Slice</td><td>Rp 20.000</td><td><span class="status bad">Dibatalkan</span></td></tr>
                </tbody>
                </table>
                </div>
                <p class="empty-state" id="tOrders-empty" hidden>Tidak ada data yang cocok.</p>

                </section>
            </main>
        </div>
    </div>

    <script src="../../bootstrap/js/bootstrap.bundle.js"></script>
    <script src="../dashboard/panel.js"></script>
</body>
</html>
