<?php
// helper_perpus.php : fungsi bantu untuk halaman petugas & super admin.
if (isset($koneksi) && !($koneksi instanceof mysqli)) {
    die('Koneksi database tidak valid (variabel $koneksi bukan koneksi MySQL). Periksa koneksi.php.');
}
if (!defined('DENDA_PER_HARI')) define('DENDA_PER_HARI', 1000);
if (!defined('LAMA_PINJAM')) define('LAMA_PINJAM', 7);
if (!defined('MAKS_PINJAM')) define('MAKS_PINJAM', 3);
if (!defined('PER_HALAMAN')) define('PER_HALAMAN', 10);

if (!function_exists('e')) {
    function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('rupiah')) {
function rupiah($n) { return 'Rp ' . number_format((int) $n, 0, ',', '.'); }
}

if (!function_exists('set_flash')) {
function set_flash($tipe, $pesan) { $_SESSION['flash'] = [$tipe, $pesan]; }
}
if (!function_exists('tampil_flash')) {
function tampil_flash() {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    if ($f) {
        echo '<div class="alert alert-' . ($f[0] === 'ok' ? 'ok' : 'error') . '">' . e($f[1]) . '</div>';
    }
}
}

// Prepared statement: mengembalikan statement yang sudah dieksekusi, atau false jika gagal.
if (!function_exists('catat_galat')) {
function catat_galat($pesan, $no = 0) {
    $GLOBALS['galat_sql'][] = $pesan;
    $GLOBALS['galat_terakhir'] = [$no, $pesan];
}
}
if (!function_exists('galat_no')) {
function galat_no() { return (int) ($GLOBALS['galat_terakhir'][0] ?? 0); }
}
if (!function_exists('galat_pesan')) {
function galat_pesan() { return (string) ($GLOBALS['galat_terakhir'][1] ?? ''); }
}
if (!function_exists('tampil_galat')) {
function tampil_galat() {
    foreach (array_unique($GLOBALS['galat_sql'] ?? []) as $p) {
        echo '<div class="alert alert-error"><b>SQL error:</b> ' . e($p) . '</div>';
    }
}
}
if (!function_exists('jalankan_stmt')) {
function jalankan_stmt($k, $sql, $tipe = '', ...$params) {
    try {
        $st = mysqli_prepare($k, $sql);
        if (!$st) { catat_galat(mysqli_error($k) . '  →  ' . $sql, mysqli_errno($k)); return false; }
        if ($tipe !== '') mysqli_stmt_bind_param($st, $tipe, ...$params);
        if (!mysqli_stmt_execute($st)) { catat_galat(mysqli_stmt_error($st), mysqli_stmt_errno($st)); return false; }
        return $st;
    } catch (Throwable $e) {
        catat_galat($e->getMessage() . '  →  ' . $sql, (int) $e->getCode());
        return false;
    }
}
}
if (!function_exists('ambil_semua')) {
function ambil_semua($st) {
    if (!($st instanceof mysqli_stmt)) return [];
    $h = mysqli_stmt_get_result($st);
    return ($h instanceof mysqli_result) ? mysqli_fetch_all($h, MYSQLI_ASSOC) : [];
}
}
if (!function_exists('ambil_satu')) {
function ambil_satu($st) { return ambil_semua($st)[0] ?? null; }
}
if (!function_exists('hitung_baris')) {
function hitung_baris($st) { $r = ambil_satu($st); return $r ? (int) array_values($r)[0] : 0; }
}

if (!function_exists('redirect')) {
function redirect($file) { header("Location: $file"); exit; }
}

// Link pagination yang mempertahankan parameter GET lain (misal ?q=...).
if (!function_exists('pager')) {
function pager($halaman, $jumlah) {
    if ($jumlah <= 1) return '';
    $out = '<div class="pager">';
    for ($i = 1; $i <= $jumlah; $i++) {
        $qs = http_build_query(array_merge($_GET, ['page' => $i]));
        $out .= '<a class="' . ($i === $halaman ? 'on' : '') . '" href="?' . e($qs) . '">' . $i . '</a>';
    }
    return $out . '</div>';
}
}
if (!function_exists('halaman_sekarang')) {
function halaman_sekarang($total) {
    $jumlah = max(1, (int) ceil($total / PER_HALAMAN));
    return [min(max(1, (int) ($_GET['page'] ?? 1)), $jumlah), $jumlah];
}
}

// Menambah anggota baru (akun users + data anggota) dalam satu transaksi.
// Mengembalikan string kosong jika berhasil, atau pesan error jika gagal.
if (!function_exists('tambah_anggota')) {
function tambah_anggota($k, $username, $hash, $no, $nama, $kelas, $telepon) {
    if (!($k instanceof mysqli)) return 'Koneksi database tidak valid.';
    try {
        mysqli_begin_transaction($k);
        $u = jalankan_stmt($k, "INSERT INTO users (username, password, role) VALUES (?, ?, 'anggota')", 'ss', $username, $hash);
        if (!$u) throw new RuntimeException(galat_pesan() ?: 'Gagal membuat akun login.');
        $idUser = (int) mysqli_stmt_insert_id($u);
        if ($no === '') $no = 'AGT' . str_pad((string) $idUser, 4, '0', STR_PAD_LEFT);
        $a = jalankan_stmt($k, "INSERT INTO anggota (id_user, no_anggota, nama, kelas, telepon) VALUES (?,?,?,?,?)", 'issss', $idUser, $no, $nama, $kelas, $telepon);
        if (!$a) throw new RuntimeException(galat_no() == 1062 ? 'No anggota sudah dipakai.' : (galat_pesan() ?: 'Gagal menyimpan data anggota.'));
        mysqli_commit($k);
        return '';
    } catch (Throwable $e) {
        try { mysqli_rollback($k); } catch (Throwable $x) {}
        return $e->getMessage();
    }
}
}

// Anggota meminjam buku sendiri. Mengembalikan '' jika berhasil, atau pesan error.
if (!function_exists('pinjam_mandiri')) {
function pinjam_mandiri($k, $idUser, $idBuku) {
    if (!($k instanceof mysqli)) return 'Koneksi database tidak valid.';
    $ang = ambil_satu(jalankan_stmt($k, "SELECT id_anggota FROM anggota WHERE id_user = ?", 'i', (int) $idUser));
    if (!$ang) return 'Data anggota untuk akunmu belum ada. Hubungi petugas.';
    $idA = (int) $ang['id_anggota'];
    try {
        mysqli_begin_transaction($k);
        $buku = ambil_satu(jalankan_stmt($k, "SELECT stok FROM buku WHERE id_buku = ? FOR UPDATE", 'i', (int) $idBuku));
        if (!$buku) throw new RuntimeException('Buku tidak ditemukan.');
        if ((int) $buku['stok'] < 1) throw new RuntimeException('Maaf, stok buku ini sedang habis.');

        $telat = hitung_baris(jalankan_stmt($k, "SELECT COUNT(*) FROM peminjaman WHERE id_anggota = ? AND status = 'dipinjam' AND tgl_jatuh_tempo < CURDATE()", 'i', $idA));
        if ($telat > 0) throw new RuntimeException('Kamu masih punya pinjaman yang terlambat. Kembalikan dulu ke petugas sebelum meminjam lagi.');

        $aktif = hitung_baris(jalankan_stmt($k, "SELECT COUNT(*) FROM peminjaman WHERE id_anggota = ? AND status = 'dipinjam'", 'i', $idA));
        if ($aktif >= MAKS_PINJAM) throw new RuntimeException('Batas peminjaman ' . MAKS_PINJAM . ' buku sudah tercapai.');

        $sama = hitung_baris(jalankan_stmt($k, "SELECT COUNT(*) FROM peminjaman WHERE id_anggota = ? AND id_buku = ? AND status = 'dipinjam'", 'ii', $idA, (int) $idBuku));
        if ($sama > 0) throw new RuntimeException('Kamu sedang meminjam buku ini.');

        $a = jalankan_stmt($k, "INSERT INTO peminjaman (id_anggota, id_buku, tgl_pinjam, tgl_jatuh_tempo, status)
                                VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL " . LAMA_PINJAM . " DAY), 'dipinjam')", 'ii', $idA, (int) $idBuku);
        $b = jalankan_stmt($k, "UPDATE buku SET stok = stok - 1 WHERE id_buku = ?", 'i', (int) $idBuku);
        if (!$a || !$b) throw new RuntimeException('Gagal menyimpan peminjaman.');
        mysqli_commit($k);
        return '';
    } catch (Throwable $e) {
        try { mysqli_rollback($k); } catch (Throwable $x) {}
        return $e->getMessage();
    }
}
}

// ===== Cover buku =====
// Menambah kolom cover di tabel buku jika belum ada (otomatis, tanpa SQL manual).
if (!function_exists('pastikan_kolom_cover')) {
function pastikan_kolom_cover($k) {
    static $sudah = false;
    if ($sudah || !($k instanceof mysqli)) return;
    $r = mysqli_query($k, "SHOW COLUMNS FROM buku LIKE 'cover'");
    if ($r instanceof mysqli_result && mysqli_num_rows($r) === 0) {
        mysqli_query($k, "ALTER TABLE buku ADD COLUMN cover VARCHAR(255) NULL");
    }
    $sudah = true;
}
}

// Memeriksa & menyimpan foto cover. Mengembalikan [path|null, pesan_error].
if (!function_exists('simpan_cover')) {
function simpan_cover($f) {
    if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [null, ''];
    if ($f['error'] !== UPLOAD_ERR_OK) return [null, 'Upload foto gagal (kode ' . $f['error'] . '). Coba foto yang lebih kecil.'];
    if ($f['size'] > 2 * 1024 * 1024) return [null, 'Ukuran foto maksimal 2 MB.'];

    $info = @getimagesize($f['tmp_name']);
    $izin = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
    if (!$info || !isset($izin[$info[2]])) return [null, 'File harus berupa gambar JPG, PNG, WEBP, atau GIF.'];

    $dir = __DIR__ . '/uploads/cover';
    if (!is_dir($dir) && !@mkdir($dir, 0777, true)) return [null, 'Folder uploads/cover tidak bisa dibuat.'];
    // Larang eksekusi skrip PHP di folder uploads
    $ht = __DIR__ . '/uploads/.htaccess';
    if (!is_file($ht)) {
        @file_put_contents($ht, '<FilesMatch "\.(php|phtml|php5|phar)$">' . "\n  Require all denied\n</FilesMatch>\n");
    }
    $nama = bin2hex(random_bytes(8)) . '.' . $izin[$info[2]];
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $nama)) return [null, 'Gagal menyimpan foto ke folder uploads/cover.'];
    return ['uploads/cover/' . $nama, ''];
}
}

if (!function_exists('hapus_file_cover')) {
function hapus_file_cover($path) {
    if ($path && preg_match('#^uploads/cover/[a-f0-9]+\.(jpg|png|webp|gif)$#', $path) && is_file(__DIR__ . '/' . $path)) {
        @unlink(__DIR__ . '/' . $path);
    }
}
}

// Menghapus anggota beserta seluruh riwayat peminjaman & dendanya.
// Buku yang masih dipinjam dikembalikan ke stok. Mengembalikan '' jika berhasil, atau pesan error.
if (!function_exists('hapus_anggota')) {
function hapus_anggota($k, $idAnggota) {
    if (!($k instanceof mysqli)) return 'Koneksi database tidak valid.';
    $idAnggota = (int) $idAnggota;
    $a = ambil_satu(jalankan_stmt($k, "SELECT id_user FROM anggota WHERE id_anggota = ?", 'i', $idAnggota));
    if (!$a) return 'Anggota tidak ditemukan.';
    try {
        mysqli_begin_transaction($k);
        $langkah = [
            // 1. Buku yang masih dipinjam kembali ke stok
            ["UPDATE buku b JOIN peminjaman p ON p.id_buku = b.id_buku SET b.stok = b.stok + 1 WHERE p.id_anggota = ? AND p.status = 'dipinjam'", $idAnggota],
            // 2. Hapus denda milik peminjamannya
            ["DELETE d FROM denda d JOIN peminjaman p ON p.id_peminjaman = d.id_peminjaman WHERE p.id_anggota = ?", $idAnggota],
            // 3. Hapus riwayat peminjaman
            ["DELETE FROM peminjaman WHERE id_anggota = ?", $idAnggota],
            // 4. Hapus data anggota
            ["DELETE FROM anggota WHERE id_anggota = ?", $idAnggota],
            // 5. Hapus akun login
            ["DELETE FROM users WHERE id_user = ? AND role = 'anggota'", (int) $a['id_user']],
        ];
        foreach ($langkah as [$sql, $param]) {
            if (!jalankan_stmt($k, $sql, 'i', $param)) throw new RuntimeException(galat_pesan() ?: 'Gagal menghapus data anggota.');
        }
        mysqli_commit($k);
        return '';
    } catch (Throwable $e) {
        try { mysqli_rollback($k); } catch (Throwable $x) {}
        return $e->getMessage();
    }
}
}

// Menghapus buku beserta seluruh riwayat peminjaman & dendanya (juga yang sedang dipinjam), dan foto covernya.
// Mengembalikan '' jika berhasil, atau pesan error.
if (!function_exists('hapus_buku')) {
function hapus_buku($k, $idBuku) {
    if (!($k instanceof mysqli)) return 'Koneksi database tidak valid.';
    $idBuku = (int) $idBuku;
    $b = ambil_satu(jalankan_stmt($k, "SELECT cover FROM buku WHERE id_buku = ?", 'i', $idBuku));
    if (!$b) return 'Buku tidak ditemukan.';
    try {
        mysqli_begin_transaction($k);
        $langkah = [
            "DELETE d FROM denda d JOIN peminjaman p ON p.id_peminjaman = d.id_peminjaman WHERE p.id_buku = ?",
            "DELETE FROM peminjaman WHERE id_buku = ?",
            "DELETE FROM buku WHERE id_buku = ?",
        ];
        foreach ($langkah as $sql) {
            if (!jalankan_stmt($k, $sql, 'i', $idBuku)) throw new RuntimeException(galat_pesan() ?: 'Gagal menghapus buku.');
        }
        mysqli_commit($k);
        hapus_file_cover($b['cover'] ?? null);   // hapus foto setelah data benar-benar terhapus
        return '';
    } catch (Throwable $e) {
        try { mysqli_rollback($k); } catch (Throwable $x) {}
        return $e->getMessage();
    }
}
}