<?php
/* lib/panel.php - kerangka halaman panel, supaya tidak ditulis berulang */
function panel_atas(array $user, string $page, string $judul): void
{
    $flash = flash();   // pesan sukses/gagal dari aksi sebelumnya
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title><?= e($judul) ?> | Sisa Baik</title>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <link rel="stylesheet" href="../../bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="../../dashboard/dashboard.css">
    <link rel="stylesheet" href="../dashboard/panel.css">
</head>
<body data-title="<?= e($judul) ?>">
<div class="panel" data-role="<?= e($user['role']) ?>" data-page="<?= e($page) ?>"
     data-user-name="<?= e($user['nama']) ?>" data-user-sub="<?= e(ucfirst($user['role'])) ?>">
    <aside class="sidebar offcanvas-lg offcanvas-start" id="sidebar" tabindex="-1" aria-label="Menu samping"></aside>
    <div class="panel-main">
        <header class="topbar" id="topbar"></header>
        <main class="panel-content" id="konten">
        <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif;
}

function panel_bawah(): void
{
    ?>
        </main>
    </div>
</div>
<script src="../../bootstrap/js/bootstrap.bundle.js"></script>
<script src="../dashboard/panel.js"></script>
</body>
</html>
<?php
}

/** Tabel sederhana. $rows berisi teks biasa; semuanya di-escape di sini. */
function panel_tabel(string $judul, array $kolom, array $rows): void
{
    echo '<section class="panel-card flush"><div class="panel-card-head"><h2>' . e($judul) . '</h2></div>';
    echo '<div class="table-wrap"><table class="table table-hover align-middle panel-table"><thead><tr>';
    foreach ($kolom as $k) echo '<th scope="col">' . e($k) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr>';
        foreach ($r as $sel) echo '<td>' . e($sel) . '</td>';
        echo '</tr>';
    }
    echo '</tbody></table></div>' . ($rows ? '' : '<p class="empty-state">Belum ada data.</p>') . '</section>';
}

/** Deretan kartu angka: ['Label' => nilai]. */
function panel_angka(array $angka): void
{
    echo '<div class="stat-grid">';
    foreach ($angka as $label => $nilai) {
        echo '<div class="stat-card"><div class="stat-top"><span class="stat-label">' . e($label)
            . '</span></div><div class="stat-value">' . e($nilai) . '</div></div>';
    }
    echo '</div>';
}
