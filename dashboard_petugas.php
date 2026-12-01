<?php
require 'auth_guard.php';
wajib_login(['petugas', 'super_admin']);
require 'koneksi.php';
/** @var mysqli $koneksi */

const DENDA_PER_HARI = 1000;

$galat = []; // pesan error SQL, ditampilkan sebagai kotak merah

// Menjalankan query tanpa pernah melempar fatal error: hasilnya mysqli_result atau null.
function query_aman($k, string $sql)
{
    global $galat;
    $hasil = mysqli_query($k, $sql);
    if ($hasil instanceof mysqli_result) {
        return $hasil;
    }
    $galat[] = mysqli_error($k) . '  →  ' . $sql;
    return null;
}

function hitung($k, string $sql): int
{
    $hasil = query_aman($k, $sql);
    return $hasil ? (int) mysqli_fetch_row($hasil)[0] : 0;
}

$stat = [
    ['📚', 'ico-lavender', 'Total Buku',       hitung($koneksi, "SELECT COUNT(*) FROM buku")],
    ['👥', 'ico-mint',     'Anggota',          hitung($koneksi, "SELECT COUNT(*) FROM anggota")],
    ['🔄', 'ico-peach',    'Sedang Dipinjam',  hitung($koneksi, "SELECT COUNT(*) FROM peminjaman WHERE status='dipinjam'")],
    ['⏰', 'ico-rose',     'Terlambat',        hitung($koneksi, "SELECT COUNT(*) FROM peminjaman WHERE status='dipinjam' AND tgl_jatuh_tempo < CURDATE()")],
];

$terbaru = query_aman($koneksi,
    "SELECT a.nama, b.judul, p.tgl_pinjam, p.tgl_jatuh_tempo,
            GREATEST(DATEDIFF(CURDATE(), p.tgl_jatuh_tempo), 0) AS telat
     FROM peminjaman p
     JOIN anggota a ON a.id_anggota = p.id_anggota
     JOIN buku b ON b.id_buku = p.id_buku
     WHERE p.status = 'dipinjam'
     ORDER BY p.tgl_jatuh_tempo ASC LIMIT 6");

$halaman_aktif = 'dashboard';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard Petugas</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="base.css">
  <link rel="stylesheet" href="petugas.css">
</head>
<body>
<div class="app-layout">
  <?php require 'sidebar_petugas.php'; ?>
  <main class="main">
    <div class="banner">
      <div><h2>Halo, <?= htmlspecialchars($_SESSION['username']) ?>! 👋</h2><p>Berikut ringkasan perpustakaan hari ini.</p></div>
      <span class="tanggal">📅 <?= date('d M Y') ?></span>
    </div>

    <?php foreach ($galat as $pesan): ?>
      <div class="alert alert-error"><b>SQL error:</b> <?= htmlspecialchars($pesan) ?></div>
    <?php endforeach; ?>

    <div class="stat-grid">
      <?php foreach ($stat as [$ikon, $kelas, $label, $nilai]): ?>
        <div class="stat-card"><div class="ico <?= $kelas ?>"><?= $ikon ?></div><div><small><?= $label ?></small><b><?= $nilai ?></b></div></div>
      <?php endforeach; ?>
    </div>

    <div class="section-title"><h3>Peminjaman Aktif Terdekat</h3><a class="btn btn-soft btn-sm" href="peminjaman.php">Lihat semua</a></div>
    <div class="table-wrap"><table>
      <tr><th>Anggota</th><th>Buku</th><th>Tgl Pinjam</th><th>Jatuh Tempo</th><th>Status</th></tr>
      <?php if ($terbaru && mysqli_num_rows($terbaru) > 0): while ($r = mysqli_fetch_assoc($terbaru)): ?>
        <tr>
          <td><?= htmlspecialchars($r['nama']) ?></td>
          <td><?= htmlspecialchars($r['judul']) ?></td>
          <td><?= $r['tgl_pinjam'] ?></td>
          <td><?= $r['tgl_jatuh_tempo'] ?></td>
          <td><?= $r['telat'] > 0
              ? '<span class="badge badge-danger">Telat ' . $r['telat'] . ' hari · Rp ' . number_format($r['telat'] * DENDA_PER_HARI, 0, ',', '.') . '</span>'
              : '<span class="badge badge-ok">Aman</span>' ?></td>
        </tr>
      <?php endwhile; else: ?>
        <tr><td colspan="5">Belum ada peminjaman aktif.</td></tr>
      <?php endif; ?>
    </table></div>
  </main>
</div>
</body>
</html>