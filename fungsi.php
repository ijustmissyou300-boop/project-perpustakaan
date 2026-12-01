<?php
// Fungsi bantu untuk halaman petugas/super admin.
const DENDA_PER_HARI = 1000;
const LAMA_PINJAM    = 7;
const MAKS_PINJAM    = 3;
const PER_HALAMAN    = 10;

if (!function_exists('e')) {
    function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
}
function rupiah($n) { return 'Rp ' . number_format((int) $n, 0, ',', '.'); }

function set_flash($tipe, $pesan) { $_SESSION['flash'] = [$tipe, $pesan]; }
function tampil_flash() {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    if ($f) {
        echo '<div class="alert alert-' . ($f[0] === 'ok' ? 'ok' : 'error') . '">' . e($f[1]) . '</div>';
    }
}

// Prepared statement: mengembalikan statement yang sudah dieksekusi, atau false jika gagal.
function jalankan_stmt($k, $sql, $tipe = '', ...$params) {
    $st = mysqli_prepare($k, $sql);
    if (!$st) return false;
    if ($tipe !== '') mysqli_stmt_bind_param($st, $tipe, ...$params);
    return mysqli_stmt_execute($st) ? $st : false;
}
function ambil_semua($st) {
    $h = $st ? mysqli_stmt_get_result($st) : false;
    return $h ? mysqli_fetch_all($h, MYSQLI_ASSOC) : [];
}
function ambil_satu($st) { return ambil_semua($st)[0] ?? null; }
function hitung_baris($st) { $r = ambil_satu($st); return $r ? (int) array_values($r)[0] : 0; }

function redirect($file) { header("Location: $file"); exit; }

// Link pagination yang mempertahankan parameter GET lain (misal ?q=...).
function pager($halaman, $jumlah) {
    if ($jumlah <= 1) return '';
    $out = '<div class="pager">';
    for ($i = 1; $i <= $jumlah; $i++) {
        $qs = http_build_query(array_merge($_GET, ['page' => $i]));
        $out .= '<a class="' . ($i === $halaman ? 'on' : '') . '" href="?' . e($qs) . '">' . $i . '</a>';
    }
    return $out . '</div>';
}
function halaman_sekarang($total) {
    $jumlah = max(1, (int) ceil($total / PER_HALAMAN));
    return [min(max(1, (int) ($_GET['page'] ?? 1)), $jumlah), $jumlah];
}