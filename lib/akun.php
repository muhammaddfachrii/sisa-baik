<?php
/* lib/akun.php - simpan profil dan ganti password, dipakai halaman profil semua role.
 * Cara pakai di halaman profil:
 *     $user  = require_role('pembeli');
 *     $akun  = proses_akun($user);      // panggil SEBELUM ada HTML
 */
require_once __DIR__ . '/../config/db.php';

function proses_akun(array $user): array
{
    $hasil = [
        'profil'   => [],                                         // pesan error form profil
        'password' => [],                                         // pesan error form password
        'old'      => ['nama' => $user['nama'], 'email' => $user['email']],
    ];

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return $hasil;
    }
    csrf_check();

    $form = $_POST['form'] ?? '';
    $pdo  = db();
    $id   = (int) $user['id'];

    /* ---------- Form 1: data diri ---------- */
    if ($form === 'profil') {
        $nama  = is_string($_POST['nama'] ?? null) ? trim($_POST['nama']) : '';
        $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        $hasil['old'] = ['nama' => $nama, 'email' => $email];

        if (mb_strlen($nama) < 3 || mb_strlen($nama) > 120) {
            $hasil['profil'][] = 'Nama harus 3 sampai 120 karakter.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
            $hasil['profil'][] = 'Format email tidak valid.';
        }
        if (!$hasil['profil']) {
            $st = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
            $st->execute([$email, $id]);
            if ($st->fetch()) {
                $hasil['profil'][] = 'Email sudah dipakai akun lain.';
            }
        }
        if (!$hasil['profil']) {
            $pdo->prepare('UPDATE users SET nama = ?, email = ? WHERE id = ?')->execute([$nama, $email, $id]);
            flash('success', 'Data diri berhasil disimpan.');
            kembali_ke_halaman_ini();
        }
    }

    /* ---------- Form 2: ganti password ---------- */
    if ($form === 'password') {
        $lama  = is_string($_POST['password_old'] ?? null) ? $_POST['password_old'] : '';
        $baru  = is_string($_POST['password_new'] ?? null) ? $_POST['password_new'] : '';
        $ulang = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';

        $st = $pdo->prepare('SELECT password FROM users WHERE id = ?');
        $st->execute([$id]);
        $hash = (string) $st->fetchColumn();

        if (!password_verify($lama, $hash)) {
            $hasil['password'][] = 'Password saat ini salah.';
        }
        if (strlen($baru) < 8 || strlen($baru) > 72) {
            $hasil['password'][] = 'Password baru minimal 8 karakter (maksimal 72).';
        }
        if ($baru !== $ulang) {
            $hasil['password'][] = 'Ulangi password baru tidak sama.';
        }
        if (!$hasil['password'] && $baru === $lama) {
            $hasil['password'][] = 'Password baru harus berbeda dari yang lama.';
        }
        if (!$hasil['password']) {
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
                ->execute([password_hash($baru, PASSWORD_DEFAULT), $id]);
            session_regenerate_id(true);   // ID sesi baru setelah password berubah
            flash('success', 'Password berhasil diganti.');
            kembali_ke_halaman_ini();
        }
    }

    return $hasil;
}

/** Muat ulang halaman yang sama (tanpa query string) supaya form tidak terkirim dua kali. */
function kembali_ke_halaman_ini(): void
{
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

/** Tampilkan daftar error sebagai kotak merah (kosong kalau tidak ada error). */
function kotak_error(array $errors): string
{
    if (!$errors) {
        return '';
    }
    $li = '';
    foreach ($errors as $err) {
        $li .= '<li>' . e($err) . '</li>';
    }
    return '<div class="alert alert-danger" role="alert"><ul class="mb-0 ps-3">' . $li . '</ul></div>';
}
