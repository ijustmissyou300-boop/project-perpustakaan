<?php
// Session guard: include di baris paling atas halaman yang butuh login.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Halaman tujuan setelah login, sesuai role.
function halaman_role($role) {
    return [
        'super_admin' => 'dashboard_superadmin.php',
        'petugas'     => 'dashboard_petugas.php',
        'anggota'     => 'dashboard_anggota.php',
    ][$role] ?? 'login.php';
}

// $role_diizinkan boleh berupa string ('petugas') atau array (['petugas','super_admin']).
function wajib_login($role_diizinkan = null) {
    if (!isset($_SESSION['id_user'])) {
        header("Location: login.php?pesan=belum_login");
        exit;
    }
    if ($role_diizinkan !== null && !in_array($_SESSION['role'], (array) $role_diizinkan, true)) {
        http_response_code(403);
        die("Akses ditolak: halaman ini bukan untuk role Anda. <a href='login.php'>Kembali</a>");
    }
}

// Perlindungan CSRF untuk form POST.
function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}
function csrf_field() {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}
function csrf_cek() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        die("Token form tidak valid. Muat ulang halaman.");
    }
}

// ===== Hash password (dipusatkan di sini) =====
// Memakai MD5 (32 karakter). Untuk beralih ke yang lebih aman, ganti isi dua fungsi ini
// dengan password_hash() dan password_verify().
function buat_hash($password) {
    return md5($password);
}
function cek_password($password, $hash) {
    return hash_equals($hash, md5($password));
}

// Escape HTML. Dipasang di sini agar tersedia di semua halaman.
if (!function_exists('e')) {
    function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
}