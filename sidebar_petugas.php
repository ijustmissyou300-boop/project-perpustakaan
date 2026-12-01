<?php
// Super admin memakai sidebar-nya sendiri (menu admin + Kelola Admin).
if (($_SESSION['role'] ?? '') === 'super_admin') {
    require 'sidebar_superadmin.php';
    return;
}
// Sidebar petugas. Sebelum include, isi: $halaman_aktif = 'dashboard' | 'buku' | 'kategori' | 'anggota' | 'peminjaman' | 'laporan' | 'admin';
$halaman_aktif = $halaman_aktif ?? '';
$menu = [
    'dashboard'  => ['dashboard_petugas.php', '🏠', 'Dashboard'],
    'buku'       => ['buku.php',              '📚', 'Data Buku'],
    'kategori'   => ['kategori.php',          '🗂️', 'Kategori / Rak'],
    'anggota'    => ['anggota.php',           '👥', 'Data Anggota'],
    'peminjaman' => ['peminjaman.php',        '🔄', 'Peminjaman'],
    'laporan'    => ['laporan.php',           '📊', 'Laporan & Denda'],
];
$is_super = ($_SESSION['role'] ?? '') === 'super_admin';
if ($is_super) {
    $menu['admin'] = ['kelola_admin.php', '🛡️', 'Kelola Admin'];   // hanya super admin
}
?>
<aside class="sidebar">
  <div class="brand"><span>📖</span> Perpustakaan</div>
  <div class="label">Menu Utama</div>
  <?php foreach ($menu as $kunci => [$href, $ikon, $nama]): ?>
    <a class="link <?= $halaman_aktif === $kunci ? 'aktif' : '' ?>" href="<?= $href ?>"><?= $ikon ?> <?= $nama ?></a>
  <?php endforeach; ?>
  <div class="spacer"></div>
  <div class="profil">
    <div class="avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)) ?></div>
    <div><b><?= htmlspecialchars($_SESSION['username']) ?></b><small><?= $is_super ? 'Super Admin' : 'Petugas' ?></small></div>
  </div>
  <a class="link" href="logout.php">🚪 Keluar</a>
</aside>