<?php
/* Langkah 5: fungsi bantu tampilan pesanan untuk halaman pembeli dan riwayat donatur.
 * Simpan di lib/pesanan.php. Tidak dipakai level/donatur/orders.php (langkah 4), jadi tidak bentrok. */
require_once __DIR__ . '/menu.php';

/** [label tampil, kelas CSS panel] untuk tiap status pesanan. */
function status_pesanan(string $s): array
{
    return [
        'menunggu' => ['Menunggu konfirmasi', 'warn'],
        'diproses' => ['Diproses', 'info'],
        'siap'     => ['Siap diambil', 'info'],
        'selesai'  => ['Selesai', 'ok'],
        'batal'    => ['Dibatalkan', 'bad'],
    ][$s] ?? [$s, 'mute'];
}

function kode_pesanan(int $id): string
{
    return '#SB-' . $id;
}

/** Tanggal ala Indonesia singkat: "04 Des 2026". */
function tanggal_id(string $datetime): string
{
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($datetime);
    return date('d', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
}

/** Inisial untuk avatar/sapaan: "Dewi Lestari" => "Dewi". */
function nama_depan(string $nama): string
{
    $p = preg_split('/\s+/', trim($nama));
    return $p[0] !== '' ? $p[0] : $nama;
}

/** Untuk kartu ringkasan uang: nol ditulis "Rp 0" (bukan "Gratis" seperti harga menu). */
function rupiah_total(int $n): string
{
    return 'Rp ' . number_format($n, 0, ',', '.');
}