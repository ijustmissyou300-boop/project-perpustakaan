<?php
// Endpoint AJAX untuk E-Catalog: mengembalikan daftar buku (JSON).
require 'auth_guard.php';
wajib_login();
require 'koneksi.php';
require 'helper_perpus.php';
pastikan_kolom_cover($koneksi);
/** @var mysqli $koneksi */

header('Content-Type: application/json; charset=utf-8');

$kata     = '%' . trim($_GET['q'] ?? '') . '%';
$kategori = (int) ($_GET['kategori'] ?? 0);

$sql = "SELECT b.id_buku, b.judul, b.pengarang, b.penerbit, b.tahun_terbit, b.stok, b.cover, k.nama_kategori, k.rak
        FROM buku b
        JOIN kategori k ON k.id_kategori = b.id_kategori
        WHERE (b.judul LIKE ? OR b.pengarang LIKE ?)";
$tipe   = "ss";
$params = [$kata, $kata];
if ($kategori > 0) {
    $sql .= " AND b.id_kategori = ?";
    $tipe .= "i";
    $params[] = $kategori;
}
$sql .= " ORDER BY b.judul ASC LIMIT 60";

$st = mysqli_prepare($koneksi, $sql);
if (!$st) {
    http_response_code(500);
    echo json_encode(['error' => mysqli_error($koneksi)]);
    exit;
}
mysqli_stmt_bind_param($st, $tipe, ...$params);
mysqli_stmt_execute($st);
$hasil = mysqli_stmt_get_result($st);
echo json_encode(mysqli_fetch_all($hasil, MYSQLI_ASSOC));