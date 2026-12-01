<?php
require 'auth_guard.php';
wajib_login(['petugas', 'super_admin']);
require 'koneksi.php';
require 'helper_perpus.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    if (($_POST['aksi'] ?? '') === 'hapus') {
        $st = jalankan_stmt($koneksi, "DELETE FROM kategori WHERE id_kategori = ?", 'i', (int) $_POST['id']);
        $st ? set_flash('ok', 'Kategori dihapus.') : set_flash('err', 'Kategori masih dipakai oleh data buku.');
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $nama = trim($_POST['nama_kategori'] ?? '');
        $rak  = trim($_POST['rak'] ?? '');
        if ($nama === '' || $rak === '') {
            set_flash('err', 'Nama kategori dan rak wajib diisi.');
        } else {
            $st = $id
                ? jalankan_stmt($koneksi, "UPDATE kategori SET nama_kategori = ?, rak = ? WHERE id_kategori = ?", 'ssi', $nama, $rak, $id)
                : jalankan_stmt($koneksi, "INSERT INTO kategori (nama_kategori, rak) VALUES (?, ?)", 'ss', $nama, $rak);
            $st ? set_flash('ok', 'Kategori disimpan.') : set_flash('err', 'Gagal menyimpan kategori.');
        }
    }
    redirect('kategori.php');
}

$edit = ['id_kategori' => '', 'nama_kategori' => '', 'rak' => ''];
if (isset($_GET['edit'])) {
    $edit = ambil_satu(jalankan_stmt($koneksi, "SELECT * FROM kategori WHERE id_kategori = ?", 'i', (int) $_GET['edit'])) ?: $edit;
}
$daftar = ambil_semua(jalankan_stmt($koneksi,
    "SELECT k.*, (SELECT COUNT(*) FROM buku b WHERE b.id_kategori = k.id_kategori) AS jumlah
     FROM kategori k ORDER BY k.nama_kategori"));

$judul = 'Kategori / Rak';
$halaman_aktif = 'kategori';
require 'layout_atas.php';
?>
<div class="banner"><div><h2>Kategori / Rak 🗂️</h2><p>Kelompokkan buku berdasarkan kategori dan lokasi rak.</p></div></div>

<div class="card" style="margin-bottom:26px">
  <h3><?= $edit['id_kategori'] ? '✏️ Edit Kategori' : '➕ Tambah Kategori' ?></h3>
  <form method="post" class="form-inline">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($edit['id_kategori']) ?>">
    <div><label>Nama Kategori</label><input type="text" name="nama_kategori" value="<?= e($edit['nama_kategori']) ?>" required></div>
    <div><label>Rak</label><input type="text" name="rak" value="<?= e($edit['rak']) ?>" placeholder="Contoh: A1" required></div>
    <div class="aksi"><button type="submit">Simpan</button>
      <?php if ($edit['id_kategori']): ?><a class="btn btn-soft" href="kategori.php">Batal</a><?php endif; ?></div>
  </form>
</div>

<div class="table-wrap"><table>
  <tr><th>Kategori</th><th>Rak</th><th>Jumlah Judul</th><th>Aksi</th></tr>
  <?php foreach ($daftar as $k): ?>
    <tr>
      <td><b><?= e($k['nama_kategori']) ?></b></td><td><span class="badge badge-warn"><?= e($k['rak']) ?></span></td><td><?= (int) $k['jumlah'] ?></td>
      <td class="aksi">
        <a class="btn btn-soft btn-sm" href="?edit=<?= (int) $k['id_kategori'] ?>">Edit</a>
        <form method="post" onsubmit="return confirm('Hapus kategori ini?')">
          <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $k['id_kategori'] ?>">
          <button class="btn-sm btn-danger" type="submit">Hapus</button></form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$daftar): ?><tr><td colspan="4">Belum ada kategori.</td></tr><?php endif; ?>
</table></div>
  </main>
</div>
</body>
</html>