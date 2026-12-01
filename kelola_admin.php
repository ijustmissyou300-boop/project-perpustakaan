<?php
require 'auth_guard.php';
wajib_login('super_admin');
require 'koneksi.php';
/** @var mysqli $koneksi */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi = $_POST['aksi'] ?? '';
    $flash = ['err', 'Aksi tidak dikenal.'];

    if ($aksi === 'tambah') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        if (!preg_match('/^[a-zA-Z0-9_]{4,30}$/', $username)) {
            $flash = ['err', 'Username 4-30 karakter, hanya huruf, angka, dan underscore.'];
        } elseif (strlen($password) < 6) {
            $flash = ['err', 'Password minimal 6 karakter.'];
        } else {
            $cek = mysqli_prepare($koneksi, "SELECT id_user FROM users WHERE username = ?");
            mysqli_stmt_bind_param($cek, "s", $username);
            mysqli_stmt_execute($cek);
            if (mysqli_fetch_assoc(mysqli_stmt_get_result($cek))) {
                $flash = ['err', 'Username sudah dipakai.'];
            } else {
                $hash = buat_hash($password);
                $st = mysqli_prepare($koneksi, "INSERT INTO users (username, password, role) VALUES (?, ?, 'petugas')");
                mysqli_stmt_bind_param($st, "ss", $username, $hash);
                $flash = mysqli_stmt_execute($st) ? ['ok', "Admin $username berhasil ditambahkan."] : ['err', 'Gagal menyimpan admin.'];
            }
        }
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $st = mysqli_prepare($koneksi, "DELETE FROM users WHERE id_user = ? AND role = 'petugas'");
        mysqli_stmt_bind_param($st, "i", $id);
        mysqli_stmt_execute($st);
        $flash = mysqli_stmt_affected_rows($st) > 0 ? ['ok', 'Admin dihapus.'] : ['err', 'Admin tidak ditemukan.'];
    } elseif ($aksi === 'reset') {
        $id = (int) ($_POST['id'] ?? 0);
        $baru = $_POST['password_baru'] ?? '';
        if (strlen($baru) < 6) {
            $flash = ['err', 'Password baru minimal 6 karakter.'];
        } else {
            $hash = buat_hash($baru);
            $st = mysqli_prepare($koneksi, "UPDATE users SET password = ? WHERE id_user = ? AND role = 'petugas'");
            mysqli_stmt_bind_param($st, "si", $hash, $id);
            mysqli_stmt_execute($st);
            $flash = ['ok', 'Password admin berhasil direset.'];
        }
    }
    $_SESSION['flash'] = $flash;
    header("Location: kelola_admin.php");
    exit;
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$daftar = mysqli_query($koneksi, "SELECT id_user, username, created_at FROM users WHERE role = 'petugas' ORDER BY id_user DESC");
$halaman_aktif = 'admin';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kelola Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="base.css">
  <link rel="stylesheet" href="petugas.css">
</head>
<body>
<div class="app-layout">
  <?php require 'sidebar_petugas.php'; ?>
  <main class="main">
    <div class="banner">
      <div><h2>Kelola Admin 🛡️</h2><p>Tambah, reset password, atau hapus akun admin (petugas).</p></div>
    </div>

    <?php if ($flash): ?><div class="alert alert-<?= $flash[0] === 'ok' ? 'ok' : 'error' ?>"><?= htmlspecialchars($flash[1]) ?></div><?php endif; ?>

    <div class="card" style="margin-bottom:26px">
      <h3>➕ Tambah Admin Baru</h3>
      <form method="post" class="form-inline">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="tambah">
        <div><label>Username</label><input type="text" name="username" placeholder="Contoh: admin_budi" required></div>
        <div><label>Password</label><input type="password" name="password" placeholder="Minimal 6 karakter" required></div>
        <button type="submit">Tambah Admin</button>
      </form>
    </div>

    <div class="section-title"><h3>Daftar Admin</h3></div>
    <div class="table-wrap"><table>
      <tr><th>Username</th><th>Dibuat</th><th>Reset Password</th><th>Aksi</th></tr>
      <?php if ($daftar && mysqli_num_rows($daftar) > 0): while ($a = mysqli_fetch_assoc($daftar)): ?>
        <tr>
          <td><b><?= htmlspecialchars($a['username']) ?></b> <span class="badge badge-info">Admin</span></td>
          <td><?= htmlspecialchars($a['created_at'] ?? '-') ?></td>
          <td>
            <form method="post" class="form-mini">
              <?= csrf_field() ?><input type="hidden" name="aksi" value="reset"><input type="hidden" name="id" value="<?= $a['id_user'] ?>">
              <input type="password" name="password_baru" placeholder="Password baru" required>
              <button class="btn-sm btn-soft" type="submit">Reset</button>
            </form>
          </td>
          <td>
            <form method="post" onsubmit="return confirm('Hapus admin <?= htmlspecialchars($a['username'], ENT_QUOTES) ?>?')">
              <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $a['id_user'] ?>">
              <button class="btn-sm btn-danger" type="submit">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endwhile; else: ?>
        <tr><td colspan="4">Belum ada admin. Tambahkan lewat form di atas.</td></tr>
      <?php endif; ?>
    </table></div>
  </main>
</div>
</body>
</html>