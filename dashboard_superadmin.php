<?php
require 'auth_guard.php';
wajib_login('super_admin');
require 'koneksi.php';
require 'helper_perpus.php';

$hitung = fn(string $sql) => hitung_baris(jalankan_stmt($koneksi, $sql));

$stat = [
    ['🛡️', 'ico-lavender', 'Admin (Petugas)',  $hitung("SELECT COUNT(*) FROM users WHERE role='petugas'")],
    ['👥', 'ico-mint',     'Anggota',           $hitung("SELECT COUNT(*) FROM anggota")],
    ['📚', 'ico-sky',      'Total Buku',        $hitung("SELECT COUNT(*) FROM buku")],
    ['🔄', 'ico-peach',    'Sedang Dipinjam',   $hitung("SELECT COUNT(*) FROM peminjaman WHERE status='dipinjam'")],
    ['⏰', 'ico-rose',     'Terlambat',         $hitung("SELECT COUNT(*) FROM peminjaman WHERE status='dipinjam' AND tgl_jatuh_tempo < CURDATE()")],
];

$terbaru = ambil_semua(jalankan_stmt($koneksi,
    "SELECT a.nama, b.judul, p.tgl_jatuh_tempo,
            GREATEST(DATEDIFF(CURDATE(), p.tgl_jatuh_tempo), 0) AS telat
     FROM peminjaman p JOIN anggota a ON a.id_anggota = p.id_anggota JOIN buku b ON b.id_buku = p.id_buku
     WHERE p.status = 'dipinjam' ORDER BY p.tgl_jatuh_tempo ASC LIMIT 6"));

$judul = 'Dashboard Super Admin';
$halaman_aktif = 'dashboard';
require 'layout_atas.php';
?>
<div class="banner">
  <div><h2>Halo, <?= e($_SESSION['username']) ?>! 🛡️</h2><p>Kamu masuk sebagai Super Admin. Semua fitur admin tersedia, ditambah kelola admin.</p></div>
  <span class="tanggal">📅 <?= date('d M Y') ?></span>
</div>

<div class="stat-grid">
  <?php foreach ($stat as [$ikon, $kelas, $label, $nilai]): ?>
    <div class="stat-card"><div class="ico <?= $kelas ?>"><?= $ikon ?></div><div><small><?= e($label) ?></small><b><?= (int) $nilai ?></b></div></div>
  <?php endforeach; ?>
</div>

<div class="card" style="margin-bottom:26px">
  <h3>🛡️ Kelola Admin</h3>
  <p>Tambah akun admin (petugas) baru, reset password, atau hapus admin yang sudah tidak bertugas.</p>
  <a class="btn" href="kelola_admin.php">Buka Kelola Admin</a>
</div>

<div class="section-title"><h3>Peminjaman Aktif Terdekat</h3><a class="btn btn-soft btn-sm" href="peminjaman.php">Lihat semua</a></div>
<div class="table-wrap"><table>
  <tr><th>Anggota</th><th>Buku</th><th>Jatuh Tempo</th><th>Status</th></tr>
  <?php foreach ($terbaru as $r): ?>
    <tr>
      <td><?= e($r['nama']) ?></td><td><?= e($r['judul']) ?></td><td><?= e($r['tgl_jatuh_tempo']) ?></td>
      <td><?= $r['telat'] > 0
          ? '<span class="badge badge-danger">Telat ' . (int) $r['telat'] . ' hari · ' . rupiah($r['telat'] * DENDA_PER_HARI) . '</span>'
          : '<span class="badge badge-ok">Aman</span>' ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$terbaru): ?><tr><td colspan="4">Belum ada peminjaman aktif.</td></tr><?php endif; ?>
</table></div>
  </main>
</div>
</body>
</html>