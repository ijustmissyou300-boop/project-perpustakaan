<?php
require 'auth_guard.php';
wajib_login(['petugas', 'super_admin']);
require 'koneksi.php';
require 'helper_perpus.php';

$bulan = preg_match('/^\d{4}-\d{2}$/', $_GET['bulan'] ?? '') ? $_GET['bulan'] : date('Y-m');

// Tampilkan transaksi yang DIPINJAM atau DIKEMBALIKAN pada bulan yang dipilih,
// sehingga buku yang dipinjam bulan lalu tapi dikembalikan (dan kena denda) bulan ini tetap muncul.
$rows = ambil_semua(jalankan_stmt($koneksi,
    "SELECT a.no_anggota, a.nama, b.judul, p.tgl_pinjam, p.tgl_jatuh_tempo, p.tgl_kembali, p.status,
            GREATEST(DATEDIFF(COALESCE(p.tgl_kembali, CURDATE()), p.tgl_jatuh_tempo), 0) AS telat
     FROM peminjaman p
     JOIN anggota a ON a.id_anggota = p.id_anggota
     JOIN buku b ON b.id_buku = p.id_buku
     WHERE DATE_FORMAT(p.tgl_pinjam, '%Y-%m') = ? OR DATE_FORMAT(p.tgl_kembali, '%Y-%m') = ?
     ORDER BY COALESCE(p.tgl_kembali, p.tgl_pinjam) DESC, p.id_peminjaman DESC", 'ss', $bulan, $bulan));

$dikembalikan = 0;
$dendaTercatat = 0;   // denda dari buku yang dikembalikan pada bulan ini
$dendaBerjalan = 0;   // denda sementara dari buku yang belum dikembalikan
foreach ($rows as $r) {
    $denda = $r['telat'] * DENDA_PER_HARI;
    if ($r['status'] === 'kembali') {
        $dikembalikan++;
        if (substr((string) $r['tgl_kembali'], 0, 7) === $bulan) $dendaTercatat += $denda;
    } else {
        $dendaBerjalan += $denda;
    }
}

$judul = 'Laporan & Denda';
$halaman_aktif = 'laporan';
require 'layout_atas.php';
?>
<div class="banner"><div><h2>Laporan &amp; Denda 📊</h2><p>Rekap peminjaman dan pengembalian bulan <?= e($bulan) ?></p></div></div>

<form class="toolbar no-print" method="get">
  <input type="month" name="bulan" value="<?= e($bulan) ?>" style="max-width:220px">
  <button type="submit">Tampilkan</button>
  <button type="button" class="btn-soft" onclick="window.print()">🖨️ Cetak / Simpan PDF</button>
</form>

<div class="stat-grid">
  <div class="stat-card"><div class="ico ico-lavender">🔄</div><div><small>Total Transaksi</small><b><?= count($rows) ?></b></div></div>
  <div class="stat-card"><div class="ico ico-mint">✅</div><div><small>Dikembalikan</small><b><?= $dikembalikan ?></b></div></div>
  <div class="stat-card"><div class="ico ico-rose">💰</div><div><small>Denda Tercatat</small><b style="font-size:1.4rem"><?= rupiah($dendaTercatat) ?></b></div></div>
  <div class="stat-card"><div class="ico ico-peach">⏳</div><div><small>Denda Berjalan</small><b style="font-size:1.4rem"><?= rupiah($dendaBerjalan) ?></b></div></div>
</div>

<div class="table-wrap"><table>
  <tr><th>No</th><th>Anggota</th><th>Buku</th><th>Pinjam</th><th>Jatuh Tempo</th><th>Kembali</th><th>Status</th><th>Denda</th></tr>
  <?php foreach ($rows as $i => $r): $d = $r['telat'] * DENDA_PER_HARI; ?>
    <tr>
      <td><?= $i + 1 ?></td><td><?= e($r['no_anggota'] . ' - ' . $r['nama']) ?></td><td><?= e($r['judul']) ?></td>
      <td><?= e($r['tgl_pinjam']) ?></td><td><?= e($r['tgl_jatuh_tempo']) ?></td><td><?= e($r['tgl_kembali'] ?? '-') ?></td>
      <td><span class="badge <?= $r['status'] === 'kembali' ? 'badge-ok' : 'badge-info' ?>"><?= $r['status'] === 'kembali' ? 'dikembalikan' : 'dipinjam' ?></span></td>
      <td><?= $d ? '<b>' . rupiah($d) . '</b><br><small>' . (int) $r['telat'] . ' hari</small>' : '-' ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="8">Tidak ada transaksi pada bulan ini.</td></tr><?php endif; ?>
  <tr class="total-row"><td colspan="7">Denda tercatat <small>(buku dikembalikan bulan ini)</small></td><td><?= rupiah($dendaTercatat) ?></td></tr>
  <tr class="total-row"><td colspan="7">Denda berjalan <small>(buku belum dikembalikan)</small></td><td><?= rupiah($dendaBerjalan) ?></td></tr>
</table></div>
  </main>
</div>
</body>
</html>