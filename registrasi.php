<?php
require 'auth_guard.php';
require 'koneksi.php';
/** @var mysqli $koneksi */

if (isset($_SESSION['id_user'])) {
    header("Location: " . halaman_role($_SESSION['role']));
    exit;
}

$error = "";
$old = ['nama' => '', 'kelas' => '', 'username' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $old = [
        'nama'     => trim($_POST['nama'] ?? ''),
        'kelas'    => trim($_POST['kelas'] ?? ''),
        'username' => trim($_POST['username'] ?? ''),
    ];
    $password = $_POST['password'] ?? '';
    $konfirm  = $_POST['konfirmasi'] ?? '';

    if ($old['nama'] === '' || $old['username'] === '') {
        $error = "Nama dan username wajib diisi.";
    } elseif (!preg_match('/^[a-zA-Z0-9_]{4,30}$/', $old['username'])) {
        $error = "Username 4-30 karakter, hanya huruf, angka, dan underscore.";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } elseif ($password !== $konfirm) {
        $error = "Konfirmasi password tidak sama.";
    } else {
        $cek = mysqli_prepare($koneksi, "SELECT id_user FROM users WHERE username = ?");
        mysqli_stmt_bind_param($cek, "s", $old['username']);
        mysqli_stmt_execute($cek);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($cek))) {
            $error = "Username sudah dipakai, pilih yang lain.";
        } else {
            mysqli_begin_transaction($koneksi);
            try {
                $hash = buat_hash($password);
                $st = mysqli_prepare($koneksi, "INSERT INTO users (username, password, role) VALUES (?, ?, 'anggota')");
                mysqli_stmt_bind_param($st, "ss", $old['username'], $hash);
                mysqli_stmt_execute($st);
                $idUser = mysqli_insert_id($koneksi);

                $noAnggota = 'AGT' . str_pad((string) $idUser, 4, '0', STR_PAD_LEFT);
                $st = mysqli_prepare($koneksi, "INSERT INTO anggota (id_user, no_anggota, nama, kelas) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($st, "isss", $idUser, $noAnggota, $old['nama'], $old['kelas']);
                mysqli_stmt_execute($st);

                mysqli_commit($koneksi);
                header("Location: login.php?pesan=terdaftar");
                exit;
            } catch (Throwable $e) {
                mysqli_rollback($koneksi);
                $error = "Registrasi gagal: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Registrasi · Perpustakaan Sekolah</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="base.css">
  <link rel="stylesheet" href="login.css">
</head>
<body>
<div class="login-page">
  <section class="login-hero">
    <div class="hero-brand"><span>📖</span> Perpustakaan Sekolah</div>
    <h1>Daftar &amp; mulai <em>meminjam</em> buku</h1>
    <p>Buat akun anggota untuk mencari buku di E-Catalog dan memantau peminjamanmu.</p>
    <ul class="hero-list">
      <li><span>📝</span> Registrasi gratis &amp; cepat</li>
      <li><span>📚</span> Ribuan koleksi buku sekolah</li>
      <li><span>🔒</span> Password tersimpan aman (terenkripsi)</li>
    </ul>
  </section>
  <section class="login-panel">
    <div class="login-box">
      <div class="mobile-brand">📝</div>
      <h2>Buat Akun Baru</h2>
      <p class="sub">Isi data berikut untuk mendaftar</p>
      <form method="post">
        <?= csrf_field() ?>
        <label for="nama">Nama Lengkap</label>
        <input type="text" id="nama" name="nama" value="<?= htmlspecialchars($old['nama']) ?>" placeholder="Nama lengkap" required autofocus>
        <label for="kelas">Kelas</label>
        <input type="text" id="kelas" name="kelas" value="<?= htmlspecialchars($old['kelas']) ?>" placeholder="Contoh: XI RPL 1">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" value="<?= htmlspecialchars($old['username']) ?>" placeholder="Huruf/angka, min 4 karakter" required>
        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="Minimal 6 karakter" required>
        <label for="konfirmasi">Konfirmasi Password</label>
        <input type="password" id="konfirmasi" name="konfirmasi" placeholder="Ulangi password" required>
        <button type="submit">Daftar</button>
        <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
      </form>
      <p class="alt-link">Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
    </div>
  </section>
</div>
</body>
</html>