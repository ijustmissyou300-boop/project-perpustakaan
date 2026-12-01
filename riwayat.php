<?php
require 'auth_guard.php';
wajib_login('anggota');
require 'koneksi.php';
/** @var mysqli $koneksi */

const DENDA_PER_HARI = 1000;
const PER_HALAMAN = 10;

$galat = [];

// Menjalankan query tanpa fatal error: hasilnya mysqli_result, atau null jika query gagal.
function jalankan($k, string $sql)
{
    global $galat;
    $hasil = mysqli_query($k, $sql);
    if ($hasil instanceof mysqli_result) {
        return $hasil;
    }
    $galat[] = mysqli_error($k);
    return null;
}

$idUser  = (int) $_SESSION['id_user'];
$halaman = max(1, (int) ($_GET['page'] ?? 1));

$total = 0;
$q = jalankan($koneksi, "SELECT COUNT(*) FROM peminjaman p JOIN anggota a ON a.id_anggota = p.id_anggota WHERE a.id_user = $idUser");
if ($q) {
    $total = (int) mysqli_fetch_row($q)[0];
}
$jumlahHalaman = max(1, (int) ceil($total / PER_HALAMAN));
$halaman = min($halaman, $jumlahHalaman);
$offset  = ($halaman - 1) * PER_HALAMAN;

$rows = [];
$q = jalankan($koneksi,
    "SELECT b.judul, p.tgl_pinjam, p.tgl_jatuh_tempo, p.tgl_kembali, p.status,
            GREATEST(DATEDIFF(COALESCE(p.tgl_kembali, CURDATE()), p.tgl_jatuh_tempo), 0) AS telat
     FROM peminjaman p
     JOIN anggota a ON a.id_anggota = p.id_anggota
     JOIN buku b ON b.id_buku = p.id_buku
     WHERE a.id_user = $idUser
     ORDER BY p.tgl_pinjam DESC, p.id_peminjaman DESC
     LIMIT " . PER_HALAMAN . " OFFSET $offset");
while ($q && ($r = mysqli_fetch_assoc($q))) {
    $rows[] = $r;
}

$ringkasan = ['total' => $total, 'aktif' => 0, 'denda' => 0];
$q = jalankan($koneksi,
    "SELECT SUM(p.status = 'dipinjam') AS aktif,
            SUM(GREATEST(DATEDIFF(COALESCE(p.tgl_kembali, CURDATE()), p.tgl_jatuh_tempo), 0)) AS hari_telat
     FROM peminjaman p JOIN anggota a ON a.id_anggota = p.id_anggota WHERE a.id_user = $idUser");
if ($q && ($r = mysqli_fetch_assoc($q))) {
    $ringkasan['aktif'] = (int) $r['aktif'];
    $ringkasan['denda'] = (int) $r['hari_telat'] * DENDA_PER_HARI;
}
$halaman_aktif = 'riwayat';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Riwayat Peminjaman · Perpustakaan Sekolah</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="base.css?v=<?= @filemtime(__DIR__ . "/base.css") ?>">
  <link rel="stylesheet" href="anggota.css?v=<?= @filemtime(__DIR__ . "/anggota.css") ?>">
</head>
<body>
<?php require 'nav_anggota.php'; ?>

<main class="wrap">
  <section class="page-hero">
    <h1>Riwayat Peminjaman 🕘</h1>
    <p>Semua buku yang pernah kamu pinjam, lengkap dengan status dan denda.</p>
  </section>

  <?php foreach (array_unique($galat) as $pesan): ?><div class="alert alert-error"><b>SQL error:</b> <?= htmlspecialchars($pesan) ?></div><?php endforeach; ?>

  <section class="stats">
    <div class="stat"><div class="ico ico-lavender">📚</div><div><small>Total Peminjaman</small><b><?= $ringkasan['total'] ?></b></div></div>
    <div class="stat"><div class="ico ico-peach">🔄</div><div><small>Sedang Dipinjam</small><b><?= $ringkasan['aktif'] ?></b></div></div>
    <div class="stat"><div class="ico ico-rose">💰</div><div><small>Total Denda</small><b>Rp <?= number_format($ringkasan['denda'], 0, ',', '.') ?></b></div></div>
  </section>

  <div class="table-wrap"><table>
    <tr><th>Buku</th><th>Tgl Pinjam</th><th>Jatuh Tempo</th><th>Tgl Kembali</th><th>Status</th><th>Denda</th></tr>
    <?php foreach ($rows as $r): $denda = $r['telat'] * DENDA_PER_HARI; ?>
      <tr>
        <td><?= htmlspecialchars($r['judul']) ?></td>
        <td><?= $r['tgl_pinjam'] ?></td>
        <td><?= $r['tgl_jatuh_tempo'] ?></td>
        <td><?= $r['tgl_kembali'] ?? '-' ?></td>
        <td><?php
          if ($r['status'] === 'kembali')      echo '<span class="badge badge-ok">Dikembalikan</span>';
          elseif ($r['telat'] > 0)             echo '<span class="badge badge-danger">Terlambat</span>';
          else                                 echo '<span class="badge badge-info">Dipinjam</span>'; ?></td>
        <td><?= $denda > 0 ? '<b>Rp ' . number_format($denda, 0, ',', '.') . '</b>' : '-' ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6">Belum ada riwayat peminjaman.</td></tr><?php endif; ?>
  </table></div>

  <?php if ($jumlahHalaman > 1): ?>
    <div class="pager">
      <?php for ($i = 1; $i <= $jumlahHalaman; $i++): ?>
        <a class="<?= $i === $halaman ? 'on' : '' ?>" href="?page=<?= $i ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
  <?php endif; ?>

  <footer class="footer">© <?= date('Y') ?> Perpustakaan Sekolah</footer>
</main>
</body>
</html>