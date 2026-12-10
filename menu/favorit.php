<?php
/* Endpoint POST tambah/hapus favorit untuk pembeli (Langkah 6, branch be-menu). */
require_once __DIR__ . '/../lib/favorit.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

$user = require_role('pembeli');
csrf_check();

$menuId = filter_input(INPUT_POST, 'menu_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$action = (string) ($_POST['action'] ?? 'toggle');
$redirect = (string) ($_POST['redirect'] ?? '');

// Cegah open redirect: izinkan hanya path relatif lokal yang aman
$safeRedirect = BASE_URL . '/level/pembeli/favorites.php';
if ($redirect !== '' && strpos($redirect, '/') === 0 && strpos($redirect, '//') !== 0) {
    $safeRedirect = $redirect;
}

if (!$menuId) {
    flash('error', 'Menu tidak valid.');
    header('Location: ' . $safeRedirect);
    exit;
}

try {
    if ($action === 'remove') {
        remove_favorite_menu((int) $user['id'], $menuId);
        flash('success', 'Menu dihapus dari favorit.');
    } elseif ($action === 'add') {
        add_favorite_menu((int) $user['id'], $menuId);
        flash('success', 'Menu ditambahkan ke favorit.');
    } else {
        if (is_favorite_menu((int) $user['id'], $menuId)) {
            remove_favorite_menu((int) $user['id'], $menuId);
            flash('success', 'Menu dihapus dari favorit.');
        } else {
            add_favorite_menu((int) $user['id'], $menuId);
            flash('success', 'Menu ditambahkan ke favorit.');
        }
    }
} catch (RuntimeException $ex) {
    flash('error', $ex->getMessage());
}

header('Location: ' . $safeRedirect);
exit;
