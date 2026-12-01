<?php
require 'auth_guard.php';
wajib_login(['petugas', 'super_admin']);
require 'koneksi.php';
require 'helper_perpus.php';

function pinjam_buku($k, int $idAnggota, int $idBuku, string $tgl): void
{
    mysqli_begin_transaction($k);
    try {
        $buku = ambil_satu(jalankan_stmt($k, "SELECT stok FROM buku WHERE id_buku = ? FOR UPDATE", 'i', $idBuku));
        if (!$buku || (int) $buku['stok'] < 1) throw new RuntimeException('Stok buku habis.');

        $aktif = hitung_baris(jalankan_stmt($k, "SELECT COUNT(*) FROM peminjaman WHERE id_anggota = ? AND status = 'dipinjam'", 'i', $idAnggota));
        if ($aktif >= MAKS_PINJAM) throw new RuntimeException('Anggota sudah mencapai batas ' . MAKS_PINJAM . ' pinjaman.');

        $sama = hitung_baris(jalankan_stmt($k, "SELECT COUNT(*) FROM peminjaman WHERE id_anggota = ? AND id_buku = ? AND status = 'dipinjam'", 'ii', $idAnggota, $idBuku));
        if ($sama > 0) throw new RuntimeException('Anggota sedang meminjam buku yang sama.');

        $ok = jalankan_stmt($k, "INSERT INTO peminjaman (id_anggota, id_buku, tgl_pinjam, tgl_jatuh_tempo, status) VALUES (?, ?, ?, DATE_ADD(?, INTERVAL " . LAMA_PINJAM . " DAY), 'dipinjam')", 'iiss', $idAnggota, $idBuku, $tgl, $tgl);
        $ok2 = jalankan_stmt($k, "UPDATE buku SET stok = stok - 1 WHERE id_buku = ?", 'i', $idBuku);
        if (!$ok || !$ok2) throw new RuntimeException('Gagal menyimpan transaksi.');
        mysqli_commit($k);
    } catch (Throwable $e) {
        mysqli_rollback($k);
        throw $e;
    }
}

function kembalikan_buku($k, int $idPinjam): int
{
    mysqli_begin_transaction($k);
    try {
        $p = ambil_satu(jalankan_stmt($k, "SELECT * FROM peminjaman WHERE id_peminjaman = ? AND status = 'dipinjam' FOR UPDATE", 'i', $idPinjam));
        if (!$p) throw new RuntimeException('Transaksi tidak ditemukan atau sudah dikembalikan.');

        $telat = max(0, (int) round((strtotime(date('Y-m-d')) - strtotime($p['tgl_jatuh_tempo'])) / 86400));
        $total = $telat * DENDA_PER_HARI;

        $a = jalankan_stmt($k, "UPDATE peminjaman SET status = 'kembali', tgl_kembali = CURDATE() WHERE id_peminjaman = ?", 'i', $idPinjam);
        $b = jalankan_stmt($k, "UPDATE buku SET stok = stok + 1 WHERE id_buku = ?", 'i', (int) $p['id_buku']);
        $c = $telat > 0
            ? jalankan_stmt($k, "INSERT INTO denda (id_peminjaman, jumlah_hari_telat, total_denda, status_bayar) VALUES (?, ?, ?, 'belum')
                                 ON DUPLICATE KEY UPDATE jumlah_hari_telat = VALUES(jumlah_hari_telat), total_denda = VALUES(total_denda)", 'iii', $idPinjam, $telat, $total)
            : true;
        if (!$a || !$b || !$c) throw new RuntimeException('Gagal memproses pengembalian.');
        mysqli_commit($k);
        return $total;
    } catch (Throwable $e) {
        mysqli_rollback($k);
        throw $e;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    try {
        if (($_POST['aksi'] ?? '') === 'kembali') {
            $denda = kembalikan_buku($koneksi, (int) $_POST['id']);
            set_flash('ok', 'Buku dikembalikan. Denda: ' . rupiah($denda));
        } else {
            $tgl = $_POST['tgl_pinjam'] ?? '';
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl) || (int) $_POST['id_anggota'] < 1 || (int) $_POST['id_buku'] < 1) {
                throw new RuntimeException('Lengkapi anggota, buku, dan tanggal pinjam.');
            }
            pinjam_buku($koneksi, (int) $_POST['id_anggota'], (int) $_POST['id_buku'], $tgl);
            set_flash('ok', 'Peminjaman dicatat. Stok buku otomatis berkurang.');
        }
    } catch (RuntimeException $ex) {
        set_flash('err', $ex->getMessage());
    }
    redirect('peminjaman.php');
}

$anggota = ambil_semua(jalankan_stmt($koneksi, "SELECT id_anggota, no_anggota, nama FROM anggota ORDER BY nama"));
$bukuTersedia = ambil_semua(jalankan_stmt($koneksi, "SELECT id_buku, judul, stok FROM buku WHERE stok > 0 ORDER BY judul"));

$total = hitung_baris(jalankan_stmt($koneksi, "SELECT COUNT(*) FROM peminjaman WHERE status = 'dipinjam'"));
[$halaman, $jumlahHal] = halaman_sekarang($total);
$offset = ($halaman - 1) * PER_HALAMAN;
$aktif = ambil_semua(jalankan_stmt($koneksi,
    "SELECT p.id_peminjaman, a.no_anggota, a.nama, b.judul, p.tgl_pinjam, p.tgl_jatuh_tempo,
            GREATEST(DATEDIFF(CURDATE(), p.tgl_jatuh_tempo), 0) AS telat
     FROM peminjaman p JOIN anggota a ON a.id_anggota = p.id_anggota JOIN buku b ON b.id_buku = p.id_buku
     WHERE p.status = 'dipinjam' ORDER BY p.tgl_jatuh_tempo ASC LIMIT " . PER_HALAMAN . " OFFSET $offset"));

$judul = 'Peminjaman';
$halaman_aktif = 'peminjaman';
require 'layout_atas.php';
?>
<div class="banner"><div><h2>Peminjaman &amp; Pengembalian 🔄</h2><p>Lama pinjam <?= LAMA_PINJAM ?> hari · Denda <?= rupiah(DENDA_PER_HARI) ?>/hari · Maks <?= MAKS_PINJAM ?> buku per anggota</p></div></div>

<div class="card" style="margin-bottom:26px">
  <h3>➕ Catat Peminjaman</h3>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <div><label>Anggota *</label><select name="id_anggota" required><option value="">-- pilih anggota --</option>
      <?php foreach ($anggota as $a): ?><option value="<?= (int) $a['id_anggota'] ?>"><?= e($a['no_anggota'] . ' - ' . $a['nama']) ?></option><?php endforeach; ?></select></div>
    <div><label>Buku *</label><select name="id_buku" required><option value="">-- pilih buku --</option>
      <?php foreach ($bukuTersedia as $b): ?><option value="<?= (int) $b['id_buku'] ?>"><?= e($b['judul']) ?> (stok <?= (int) $b['stok'] ?>)</option><?php endforeach; ?></select></div>
    <div><label>Tanggal Pinjam *</label><input type="date" name="tgl_pinjam" value="<?= date('Y-m-d') ?>" required></div>
    <div class="aksi" style="align-self:end"><button type="submit">Pinjamkan</button></div>
  </form>
</div>

<div class="section-title"><h3>Sedang Dipinjam (<?= $total ?>)</h3></div>
<div class="table-wrap"><table>
  <tr><th>Anggota</th><th>Buku</th><th>Tgl Pinjam</th><th>Jatuh Tempo</th><th>Denda</th><th>Aksi</th></tr>
  <?php foreach ($aktif as $p): $d = $p['telat'] * DENDA_PER_HARI; ?>
    <tr>
      <td><?= e($p['no_anggota'] . ' - ' . $p['nama']) ?></td><td><?= e($p['judul']) ?></td><td><?= e($p['tgl_pinjam']) ?></td><td><?= e($p['tgl_jatuh_tempo']) ?></td>
      <td><?= $d ? '<span class="badge badge-danger">' . rupiah($d) . ' (' . (int) $p['telat'] . ' hari)</span>' : '<span class="badge badge-ok">Aman</span>' ?></td>
      <td><form method="post" onsubmit="return confirm('Proses pengembalian buku ini?')">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="kembali"><input type="hidden" name="id" value="<?= (int) $p['id_peminjaman'] ?>">
        <button class="btn-sm" type="submit">Kembalikan</button></form></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$aktif): ?><tr><td colspan="6">Tidak ada peminjaman aktif.</td></tr><?php endif; ?>
</table></div>
<?= pager($halaman, $jumlahHal) ?>
  </main>
</div>
</body>
</html>