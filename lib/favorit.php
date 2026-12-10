<?php
/* Fungsi bantu favorit pembeli (Langkah 6, branch be-menu). */
require_once __DIR__ . '/../config/db.php';

/** Ambil daftar ID menu favorit milik user tertentu. */
function favorite_menu_ids(int $userId): array
{
    $st = db()->prepare('SELECT menu_id FROM favorites WHERE user_id = ?');
    $st->execute([$userId]);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

/** Cek apakah menu tertentu sudah difavoritkan user. */
function is_favorite_menu(int $userId, int $menuId): bool
{
    $st = db()->prepare('SELECT 1 FROM favorites WHERE user_id = ? AND menu_id = ? LIMIT 1');
    $st->execute([$userId, $menuId]);
    return (bool) $st->fetchColumn();
}

/** Tambah favorit secara aman (tidak dobel karena PRIMARY KEY (user_id, menu_id) + INSERT IGNORE). */
function add_favorite_menu(int $userId, int $menuId): void
{
    $st = db()->prepare('SELECT id FROM menus WHERE id = ? LIMIT 1');
    $st->execute([$menuId]);
    if (!$st->fetchColumn()) {
        throw new RuntimeException('Menu tidak ditemukan.');
    }

    $ins = db()->prepare('INSERT IGNORE INTO favorites (user_id, menu_id) VALUES (?, ?)');
    $ins->execute([$userId, $menuId]);
}

/** Hapus favorit milik user ini saja. */
function remove_favorite_menu(int $userId, int $menuId): void
{
    $del = db()->prepare('DELETE FROM favorites WHERE user_id = ? AND menu_id = ?');
    $del->execute([$userId, $menuId]);
}

/** Ambil seluruh menu favorit milik pembeli beserta info menu. */
function get_favorite_menus_for_buyer(int $userId): array
{
    $st = db()->prepare(
        'SELECT m.*
         FROM favorites f
         INNER JOIN menus m ON m.id = f.menu_id
         WHERE f.user_id = ?
         ORDER BY m.id DESC'
    );
    $st->execute([$userId]);
    return $st->fetchAll();
}
