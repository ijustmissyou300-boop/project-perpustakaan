<?php
// Jalankan SEKALI: http://perpustakaan.test/buat_superadmin.php  lalu HAPUS file ini.
require 'koneksi.php';
require 'auth_guard.php';
/** @var mysqli $koneksi */

// 1. Pastikan kolom role mendukung super_admin
$ok = mysqli_query($koneksi, "ALTER TABLE users MODIFY role ENUM('super_admin','petugas','anggota') NOT NULL DEFAULT 'anggota'");
echo $ok ? "✅ Role super_admin tersedia.<br>" : "❌ Gagal ALTER: " . htmlspecialchars(mysqli_error($koneksi)) . "<br>";

// 2. Buat / reset akun super admin (password: 12345)
$username = 'superadmin';
$hash = buat_hash('12345');

$st = mysqli_prepare($koneksi, "SELECT id_user FROM users WHERE username = ?");
mysqli_stmt_bind_param($st, "s", $username);
mysqli_stmt_execute($st);
$ada = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

$st = mysqli_prepare($koneksi, $ada
    ? "UPDATE users SET password = ?, role = 'super_admin' WHERE username = ?"
    : "INSERT INTO users (password, username, role) VALUES (?, ?, 'super_admin')");
mysqli_stmt_bind_param($st, "ss", $hash, $username);
echo mysqli_stmt_execute($st)
    ? "✅ Akun <b>superadmin</b> " . ($ada ? "di-reset" : "dibuat") . " (password: <b>12345</b>).<br>"
    : "❌ " . htmlspecialchars(mysqli_error($koneksi)) . "<br>";

echo "<br><b>Hapus file buat_superadmin.php setelah selesai.</b>";