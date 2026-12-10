<?php
/* Fungsi bantu menu (Langkah 1, branch be-menu). Dipakai listings.php dan listing-form.php.
 * Logikanya diambil dari kelola/kelola.php. File ini tidak mengubah file milik Fachri. */
require_once __DIR__ . '/../config/db.php';

/** Ambil menu milik donatur ini saja. Menu donatur lain => null. */
function find_owned_menu(int $id, int $donaturId): ?array
{
    $st = db()->prepare('SELECT * FROM menus WHERE id = ? AND donatur_id = ?');
    $st->execute([$id, $donaturId]);
    return $st->fetch() ?: null;
}

/** Simpan gambar upload, kembalikan path relatif (img/uploads/xxx.jpg) atau null bila tidak ada file. */
function save_upload(array $f): ?string
{
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload gambar gagal. Coba lagi.');
    }
    if ($f['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Ukuran gambar maksimal 2 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if ($ext === null || @getimagesize($f['tmp_name']) === false) {
        throw new RuntimeException('Gambar harus JPG, PNG, atau WEBP.');
    }
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) {
        throw new RuntimeException('Folder upload tidak bisa dibuat.');
    }
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $name)) {
        throw new RuntimeException('Gambar tidak bisa disimpan di server.');
    }
    return UPLOAD_REL . $name;
}

/** Hapus file gambar lama hanya kalau itu hasil upload (gambar bawaan di img/ jangan disentuh). */
function remove_old_upload(?string $path): void
{
    if ($path && strpos($path, UPLOAD_REL) === 0) {
        $file = UPLOAD_DIR . basename($path);
        if (is_file($file)) {
            @unlink($file);
        }
    }
}

/**
 * Validasi isi form menu. Mengembalikan array siap simpan, atau melempar RuntimeException.
 * $isNew = true => batas waktu harus di masa depan.
 */
function validate_menu_input(array $in, bool $isNew): array
{
    $d = [
        'nama'       => trim((string) ($in['nama'] ?? '')),
        'kategori'   => (string) ($in['kategori'] ?? ''),
        'harga'      => isset($in['free']) ? '0' : trim((string) ($in['harga'] ?? '')),
        'toko'       => trim((string) ($in['toko'] ?? '')),
        'jarak_km'   => trim((string) ($in['jarak_km'] ?? '')),
        'deskripsi'  => trim((string) ($in['deskripsi'] ?? '')),
        'keterangan' => trim((string) ($in['keterangan'] ?? '')),
        'stok'       => trim((string) ($in['stok'] ?? '')),
        'status'     => (string) ($in['status'] ?? 'aktif'),
        'expires_at' => trim((string) ($in['expires_at'] ?? '')),
    ];

    if ($d['nama'] === '' || mb_strlen($d['nama']) > 120) {
        throw new RuntimeException('Nama menu wajib diisi (maksimal 120 karakter).');
    }
    if (!in_array($d['kategori'], KATEGORI, true)) {
        throw new RuntimeException('Pilih kategori yang valid.');
    }
    if (!ctype_digit($d['harga']) || (int) $d['harga'] > 10000000) {
        throw new RuntimeException('Harga harus angka bulat (isi 0 atau centang Gratis untuk donasi).');
    }
    if ($d['toko'] === '' || mb_strlen($d['toko']) > 120) {
        throw new RuntimeException('Nama toko wajib diisi (maksimal 120 karakter).');
    }
    if (!is_numeric($d['jarak_km']) || (float) $d['jarak_km'] < 0 || (float) $d['jarak_km'] > 99.9) {
        throw new RuntimeException('Jarak harus antara 0 dan 99,9 km.');
    }
    if ($d['deskripsi'] === '' || mb_strlen($d['deskripsi']) > 255) {
        throw new RuntimeException('Deskripsi singkat wajib diisi (maksimal 255 karakter).');
    }
    if ($d['keterangan'] === '') {
        throw new RuntimeException('Keterangan wajib diisi.');
    }
    if (!ctype_digit($d['stok']) || (int) $d['stok'] > 9999) {
        throw new RuntimeException('Stok harus angka bulat 0 sampai 9999.');
    }
    if (!in_array($d['status'], ['aktif', 'nonaktif'], true)) {
        throw new RuntimeException('Status tidak valid.');
    }
    $ts = strtotime($d['expires_at']);
    if ($ts === false) {
        throw new RuntimeException('Batas waktu ambil tidak valid.');
    }
    if ($isNew && $ts <= time()) {
        throw new RuntimeException('Batas waktu ambil harus di masa depan.');
    }

    $d['harga']      = (int) $d['harga'];
    $d['stok']       = (int) $d['stok'];
    $d['jarak_km']   = round((float) $d['jarak_km'], 1);
    $d['expires_at'] = date('Y-m-d H:i:s', $ts);
    return $d;
}

/** Label status untuk tampilan: [teks, kelas CSS panel]. */
function menu_status_label(array $m): array
{
    if ($m['status'] === 'nonaktif') {
        return ['Nonaktif', 'mute'];
    }
    if (strtotime($m['expires_at']) <= time()) {
        return ['Kedaluwarsa', 'mute'];
    }
    if ((int) $m['stok'] <= 0) {
        return ['Habis', 'mute'];
    }
    return ['Aktif', 'ok'];
}

/** Menu bisa dipesan bila aktif, stok masih ada, dan belum lewat batas waktu ambil. */
function menu_orderable(array $m): bool
{
    return $m['status'] === 'aktif'
        && (int) $m['stok'] > 0
        && strtotime($m['expires_at']) > time();
}

/** Sisa waktu singkat, mis. "45 menit", "2 jam", "3 hari". */
function sisa_waktu(string $expiresAt): string
{
    $s = strtotime($expiresAt) - time();
    if ($s <= 0) {
        return 'Berakhir';
    }
    if ($s < 3600) {
        return max(1, (int) ceil($s / 60)) . ' menit';
    }
    if ($s < 86400) {
        return (int) floor($s / 3600) . ' jam';
    }
    return (int) floor($s / 86400) . ' hari';
}

/** Ikon emoji kecil per kategori untuk panel "Segera berakhir". */
function ikon_kategori(string $k): string
{
    return ['makanan' => '🍗', 'minuman' => '🧋', 'camilan' => '🍞', 'paketan' => '🍱'][$k] ?? '🍽️';
}

/** Teks jarak ala Indonesia: 0.8 => "0,8 km". */
function jarak_text($km): string
{
    return number_format((float) $km, 1, ',', '.') . ' km';
}
