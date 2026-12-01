<?php
require 'auth_guard.php';
wajib_login('anggota');
require 'koneksi.php';
require 'helper_perpus.php';

$idUser = (int) $_SESSION['id_user'];

// Anggota meminjam buku dari dashboard
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'pinjam') {
    csrf_cek();
    $err = pinjam_mandiri($koneksi, $idUser, (int) ($_POST['id_buku'] ?? 0));
    $err === ''
        ? set_flash('ok', 'Peminjaman berhasil! Batas pengembalian ' . LAMA_PINJAM . ' hari dari hari ini.')
        : set_flash('err', $err);
    redirect('dashboard_anggota.php');
}

$ringkas = ambil_satu(jalankan_stmt($koneksi,
    "SELECT COALESCE(SUM(p.status = 'dipinjam'), 0) AS aktif,
            COALESCE(SUM(p.status = 'dipinjam' AND p.tgl_jatuh_tempo < CURDATE()), 0) AS terlambat,
            COALESCE(SUM(GREATEST(DATEDIFF(COALESCE(p.tgl_kembali, CURDATE()), p.tgl_jatuh_tempo), 0)), 0) AS hari_telat
     FROM peminjaman p JOIN anggota a ON a.id_anggota = p.id_anggota WHERE a.id_user = ?", 'i', $idUser))
    ?: ['aktif' => 0, 'terlambat' => 0, 'hari_telat' => 0];

$pinjaman = ambil_semua(jalankan_stmt($koneksi,
    "SELECT b.judul, p.tgl_pinjam, p.tgl_jatuh_tempo, p.tgl_kembali, p.status,
            GREATEST(DATEDIFF(COALESCE(p.tgl_kembali, CURDATE()), p.tgl_jatuh_tempo), 0) AS telat
     FROM peminjaman p JOIN anggota a ON a.id_anggota = p.id_anggota JOIN buku b ON b.id_buku = p.id_buku
     WHERE a.id_user = ?
     ORDER BY (p.status = 'dipinjam') DESC, p.tgl_pinjam DESC, p.id_peminjaman DESC LIMIT 10", 'i', $idUser));

$halaman_aktif = 'beranda';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Beranda · Perpustakaan Sekolah</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="base.css?v=<?= @filemtime(__DIR__ . "/base.css") ?>">
  <link rel="stylesheet" href="anggota.css?v=<?= @filemtime(__DIR__ . "/anggota.css") ?>">
</head>
<body>
<?php require 'nav_anggota.php'; ?>

<main class="wrap">
  <section class="hero">
    <span class="tag">📚 E-Catalog Buku Digital</span>
    <h1>Halo, <?= e($_SESSION['username']) ?>! Pinjam buku <em>favoritmu</em> hari ini</h1>
    <p>Cari dan pinjam buku lewat E-Catalog, lalu pantau tanggal pinjam, jatuh tempo, dan dendamu di sini.</p>
    <div class="actions">
      <a class="btn" href="katalog.php">📚 Pinjam Buku di E-Catalog</a>
      <a class="btn btn-soft" href="riwayat.php">🕘 Riwayat Pinjam</a>
    </div>
  </section>

  <?php tampil_flash(); tampil_galat(); ?>

  <section class="stats">
    <div class="stat"><div class="ico ico-peach">🔄</div><div><small>Sedang Dipinjam</small><b><?= (int) $ringkas['aktif'] ?></b></div></div>
    <div class="stat"><div class="ico ico-rose">⏰</div><div><small>Terlambat</small><b><?= (int) $ringkas['terlambat'] ?></b></div></div>
    <div class="stat"><div class="ico ico-mint">💰</div><div><small>Total Denda</small><b style="font-size:1.4rem"><?= rupiah($ringkas['hari_telat'] * DENDA_PER_HARI) ?></b></div></div>
  </section>

  <div class="section-head"><h3>Pinjaman Saya</h3><p>Tanggal pinjam, batas kembali, tanggal dikembalikan, dan denda</p></div>
  <div class="table-wrap"><table>
    <tr><th>Buku</th><th>Tgl Pinjam</th><th>Jatuh Tempo</th><th>Tgl Kembali</th><th>Status</th><th>Denda</th></tr>
    <?php foreach ($pinjaman as $r): $denda = $r['telat'] * DENDA_PER_HARI; ?>
      <tr>
        <td><b><?= e($r['judul']) ?></b></td>
        <td><?= e($r['tgl_pinjam']) ?></td>
        <td><?= e($r['tgl_jatuh_tempo']) ?></td>
        <td><?= e($r['tgl_kembali'] ?? '-') ?></td>
        <td><?php
          if ($r['status'] === 'kembali') echo $r['telat'] > 0 ? '<span class="badge badge-warn">Dikembalikan terlambat</span>' : '<span class="badge badge-ok">Dikembalikan</span>';
          else echo $r['telat'] > 0 ? '<span class="badge badge-danger">Terlambat</span>' : '<span class="badge badge-info">Dipinjam</span>'; ?></td>
        <td><?= $denda > 0 ? '<b>' . rupiah($denda) . '</b><br><small>' . (int) $r['telat'] . ' hari</small>' : '-' ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$pinjaman): ?><tr><td colspan="6">Kamu belum meminjam buku. Pilih buku di atas untuk mulai meminjam 🎉</td></tr><?php endif; ?>
  </table></div>
  <p style="margin-top:12px"><a href="riwayat.php">Lihat semua riwayat →</a></p>

  <footer class="footer">© <?= date('Y') ?> Perpustakaan Sekolah</footer>
</main>
</body>
</html>