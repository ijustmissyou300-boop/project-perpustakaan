<?php
// Sidebar super admin: semua menu admin + Kelola Admin.
// Sebelum include, isi: $halaman_aktif = 'dashboard' | 'buku' | 'kategori' | 'anggota' | 'peminjaman' | 'laporan' | 'admin';
$halaman_aktif = $halaman_aktif ?? '';
$menu = [
    'dashboard'  => ['dashboard_superadmin.php', '🏠', 'Dashboard'],
    'buku'       => ['buku.php',                 '📚', 'Data Buku'],
    'kategori'   => ['kategori.php',             '🗂️', 'Kategori / Rak'],
    'anggota'    => ['anggota.php',              '👥', 'Data Anggota'],
    'peminjaman' => ['peminjaman.php',           '🔄', 'Peminjaman'],
    'laporan'    => ['laporan.php',              '📊', 'Laporan & Denda'],
    'admin'      => ['kelola_admin.php',         '🛡️', 'Kelola Admin'],
];
?>
<aside class="sidebar">
  <div class="brand"><span>📖</span> Perpustakaan</div>
  <div class="label">Super Admin</div>
  <?php foreach ($menu as $kunci => [$href, $ikon, $nama]): ?>
    <a class="link <?= $halaman_aktif === $kunci ? 'aktif' : '' ?>" href="<?= $href ?>"><?= $ikon ?> <?= $nama ?></a>
  <?php endforeach; ?>
  <div class="spacer"></div>
  <div class="profil">
    <div class="avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)) ?></div>
    <div><b><?= htmlspecialchars($_SESSION['username']) ?></b><small>Super Admin</small></div>
  </div>
  <a class="link" href="logout.php">🚪 Keluar</a>
</aside>