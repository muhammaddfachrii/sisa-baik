<?php
/* Koneksi database + fungsi bantu (simpan sebagai config/db.php) */

const DB_HOST = 'localhost';
const DB_NAME = 'sisabaik';
const DB_USER = 'root';
const DB_PASS = '';            // XAMPP: kosong
const BASE_URL = '/web';       // di hosting (folder utama) ganti jadi ''

const KATEGORI   = ['makanan', 'minuman', 'camilan', 'paketan'];
const UPLOAD_REL = 'img/uploads/';
define('UPLOAD_DIR', dirname(__DIR__) . '/' . UPLOAD_REL);

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
        $pdo->exec("SET time_zone = '+07:00'");
    }
    return $pdo;
}

/** User yang sedang login (status harus aktif), atau null. */
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $st = db()->prepare("SELECT id, username, nama, email, role FROM users WHERE id = ? AND status = 'aktif'");
    $st->execute([$_SESSION['user_id']]);
    return $st->fetch() ?: null;
}

/** Contoh: $user = require_role('admin', 'donatur'); */
function require_role(string ...$roles): array
{
    $user = current_user();
    if ($user === null) {
        header('Location: ' . BASE_URL . '/login/login.php');
        exit;
    }
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('Kamu tidak punya akses ke halaman ini.');
    }
    return $user;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Sesi form tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

/** flash('success', 'Pesan') untuk menyimpan, flash() untuk mengambil. */
function flash(?string $type = null, ?string $msg = null): ?array
{
    if ($type !== null) {
        $_SESSION['flash'] = ['type' => $type, 'msg' => (string) $msg];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiah(int $n): string
{
    return $n === 0 ? 'Gratis' : 'Rp ' . number_format($n, 0, ',', '.');
}

function img_url(?string $path): string
{
    return BASE_URL . '/' . ($path ?: 'img/nasikandar.jpg');
}
