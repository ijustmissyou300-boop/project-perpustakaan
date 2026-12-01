<?php
// Navbar anggota. Sebelum include, isi: $halaman_aktif = 'beranda' | 'katalog' | 'riwayat';
$halaman_aktif = $halaman_aktif ?? '';
$menu_anggota = [
    'beranda' => ['dashboard_anggota.php', 'Beranda'],
    'katalog' => ['katalog.php',           'E-Catalog'],
    'riwayat' => ['riwayat.php',           'Riwayat'],
];
?>
<header class="nav">
  <div class="nav-in">
    <div class="brand"><span>📖</span> Perpustakaan</div>
    <nav class="links">
      <?php foreach ($menu_anggota as $kunci => [$href, $nama]): ?>
        <a class="<?= $halaman_aktif === $kunci ? 'aktif' : '' ?>" href="<?= $href ?>"><?= $nama ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="user">
      <div class="avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)) ?></div>
      <span class="nama"><?= htmlspecialchars($_SESSION['username']) ?></span>
      <a class="btn btn-soft btn-sm" href="logout.php">Keluar</a>
    </div>
  </div>
</header>