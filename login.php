<?php
require 'auth_guard.php';
require 'koneksi.php';
/** @var mysqli $koneksi */

if (isset($_SESSION['id_user'])) {
    header("Location: " . halaman_role($_SESSION['role']));
    exit;
}

$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare($koneksi, "SELECT id_user, username, password, role FROM users WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    $user  = mysqli_fetch_assoc($hasil);

    if ($user && cek_password($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['id_user']  = $user['id_user'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role']     = $user['role'];
        header("Location: " . halaman_role($user['role']));
        exit;
    }
    $error = "Username atau password salah.";
}
if (($_GET['pesan'] ?? '') === 'belum_login') {
    $error = "Silakan login terlebih dahulu.";
}
$sukses = ($_GET['pesan'] ?? '') === 'terdaftar' ? "Registrasi berhasil! Silakan login." : "";
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login · Perpustakaan Sekolah</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="base.css">
  <link rel="stylesheet" href="login.css">
</head>
<body>
<div class="login-page">
  <section class="login-hero">
    <div class="hero-brand"><span>📖</span> Perpustakaan Sekolah</div>
    <h1>Pinjam buku jadi lebih <em>mudah</em> &amp; rapi</h1>
    <p>Cari buku, cek ketersediaan stok, dan pantau peminjamanmu langsung dari satu tempat.</p>
    <ul class="hero-list">
      <li><span>🔎</span> E-Catalog dengan pencarian cepat</li>
      <li><span>🔄</span> Peminjaman &amp; pengembalian tercatat otomatis</li>
      <li><span>⏰</span> Denda keterlambatan dihitung akurat</li>
    </ul>
  </section>
  <section class="login-panel">
    <div class="login-box">
      <div class="mobile-brand">📖</div>
      <h2>Selamat Datang 👋</h2>
      <p class="sub">Masuk untuk melanjutkan ke perpustakaan</p>
      <form method="post">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" placeholder="Masukkan username" required autofocus>
        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="Masukkan password" required>
        <button type="submit">Masuk</button>
        <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($sukses): ?><div class="alert alert-ok"><?= htmlspecialchars($sukses) ?></div><?php endif; ?>
      </form>
      <p class="alt-link">Belum punya akun? <a href="registrasi.php">Daftar sebagai anggota</a></p>
      <div class="login-foot">© <?= date('Y') ?> Perpustakaan Sekolah</div>
    </div>
  </section>
</div>
</body>
</html>