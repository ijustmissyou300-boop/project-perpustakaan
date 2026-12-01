<?php
require 'auth_guard.php';
wajib_login(['petugas', 'super_admin']);
require 'koneksi.php';
require 'helper_perpus.php';
pastikan_kolom_cover($koneksi);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    if (($_POST['aksi'] ?? '') === 'hapus') {
        $err = hapus_buku($koneksi, (int) $_POST['id']);
        $err === '' ? set_flash('ok', 'Buku beserta riwayat peminjamannya dihapus.') : set_flash('err', 'Gagal menghapus buku: ' . $err);
    } else {
        $id        = (int) ($_POST['id'] ?? 0);
        $kode      = trim($_POST['kode_buku'] ?? '');
        $judulBuku = trim($_POST['judul'] ?? '');
        $pengarang = trim($_POST['pengarang'] ?? '');
        $penerbit  = trim($_POST['penerbit'] ?? '');
        $tahun     = ($_POST['tahun_terbit'] ?? '') !== '' ? (int) $_POST['tahun_terbit'] : null;
        $idKat     = (int) ($_POST['id_kategori'] ?? 0);
        $stok      = (int) ($_POST['stok'] ?? 0);

        if ($kode === '' || $judulBuku === '' || $pengarang === '' || $idKat < 1) {
            set_flash('err', 'Kode, judul, pengarang, dan kategori wajib diisi.');
        } elseif ($stok < 0) {
            set_flash('err', 'Stok tidak boleh negatif.');
        } elseif ($tahun !== null && ($tahun < 1901 || $tahun > 2155)) {
            set_flash('err', 'Tahun terbit harus antara 1901 dan 2155.');
        } else {
            [$coverBaru, $errCover] = simpan_cover($_FILES['cover'] ?? null);
            if ($errCover !== '') {
                set_flash('err', $errCover);
            } else {
                $coverLama = $id ? (ambil_satu(jalankan_stmt($koneksi, "SELECT cover FROM buku WHERE id_buku = ?", 'i', $id))['cover'] ?? null) : null;
                $cover = $coverLama;
                if ($coverBaru !== null)              $cover = $coverBaru;   // ganti dengan foto baru
                elseif (!empty($_POST['hapus_cover'])) $cover = null;         // hapus foto

                $st = $id
                    ? jalankan_stmt($koneksi, "UPDATE buku SET kode_buku=?, judul=?, pengarang=?, penerbit=?, tahun_terbit=?, id_kategori=?, stok=?, cover=? WHERE id_buku=?", 'ssssiiisi', $kode, $judulBuku, $pengarang, $penerbit, $tahun, $idKat, $stok, $cover, $id)
                    : jalankan_stmt($koneksi, "INSERT INTO buku (kode_buku, judul, pengarang, penerbit, tahun_terbit, id_kategori, stok, cover) VALUES (?,?,?,?,?,?,?,?)", 'ssssiiis', $kode, $judulBuku, $pengarang, $penerbit, $tahun, $idKat, $stok, $cover);
                if ($st) {
                    if ($coverLama && $coverLama !== $cover) hapus_file_cover($coverLama);   // buang file lama
                    set_flash('ok', 'Buku disimpan.');
                } else {
                    hapus_file_cover($coverBaru);                                           // batal: buang file baru
                    set_flash('err', galat_no() == 1062 ? 'Kode buku sudah dipakai.' : 'Gagal menyimpan buku: ' . galat_pesan());
                }
            }
        }
    }
    redirect('buku.php');
}

$edit = ['id_buku' => '', 'kode_buku' => '', 'judul' => '', 'pengarang' => '', 'penerbit' => '', 'tahun_terbit' => '', 'id_kategori' => '', 'stok' => 0, 'cover' => null];
if (isset($_GET['edit'])) {
    $edit = ambil_satu(jalankan_stmt($koneksi, "SELECT * FROM buku WHERE id_buku = ?", 'i', (int) $_GET['edit'])) ?: $edit;
}
$kategori = ambil_semua(jalankan_stmt($koneksi, "SELECT id_kategori, nama_kategori, rak FROM kategori ORDER BY nama_kategori"));

$q = trim($_GET['q'] ?? '');
$like = "%$q%";
$total = hitung_baris(jalankan_stmt($koneksi, "SELECT COUNT(*) FROM buku WHERE judul LIKE ? OR kode_buku LIKE ? OR pengarang LIKE ?", 'sss', $like, $like, $like));
[$halaman, $jumlahHal] = halaman_sekarang($total);
$offset = ($halaman - 1) * PER_HALAMAN;
$daftar = ambil_semua(jalankan_stmt($koneksi,
    "SELECT b.*, k.nama_kategori, k.rak FROM buku b JOIN kategori k ON k.id_kategori = b.id_kategori
     WHERE b.judul LIKE ? OR b.kode_buku LIKE ? OR b.pengarang LIKE ?
     ORDER BY b.judul LIMIT " . PER_HALAMAN . " OFFSET $offset", 'sss', $like, $like, $like));

$judul = 'Data Buku';
$halaman_aktif = 'buku';
require 'layout_atas.php';
?>
<div class="banner"><div><h2>Data Buku 📚</h2><p>Kelola koleksi buku perpustakaan, termasuk foto cover.</p></div></div>

<div class="card" style="margin-bottom:26px">
  <h3><?= $edit['id_buku'] ? '✏️ Edit Buku' : '➕ Tambah Buku' ?></h3>
  <form method="post" enctype="multipart/form-data" class="form-grid">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($edit['id_buku']) ?>">
    <div><label>Kode Buku *</label><input type="text" name="kode_buku" value="<?= e($edit['kode_buku']) ?>" required></div>
    <div><label>Judul *</label><input type="text" name="judul" value="<?= e($edit['judul']) ?>" required></div>
    <div><label>Pengarang *</label><input type="text" name="pengarang" value="<?= e($edit['pengarang']) ?>" required></div>
    <div><label>Penerbit</label><input type="text" name="penerbit" value="<?= e($edit['penerbit']) ?>"></div>
    <div><label>Tahun Terbit</label><input type="number" name="tahun_terbit" min="1901" max="2155" value="<?= e($edit['tahun_terbit']) ?>"></div>
    <div><label>Kategori *</label>
      <select name="id_kategori" required><option value="">-- pilih --</option>
        <?php foreach ($kategori as $k): ?><option value="<?= (int) $k['id_kategori'] ?>" <?= $edit['id_kategori'] == $k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?> (<?= e($k['rak']) ?>)</option><?php endforeach; ?>
      </select></div>
    <div><label>Stok *</label><input type="number" name="stok" min="0" value="<?= e($edit['stok']) ?>" required></div>
    <div class="cover-field">
      <label>Foto Cover (dari galeri / file)</label>
      <div class="cover-row">
        <img id="previewCover" class="preview" alt="" src="<?= !empty($edit['cover']) ? e($edit['cover']) : '' ?>" style="<?= empty($edit['cover']) ? 'display:none' : '' ?>">
        <div class="cover-input">
          <input type="file" name="cover" id="inputCover" accept="image/jpeg,image/png,image/webp,image/gif">
          <small>JPG, PNG, WEBP, atau GIF · maksimal 2 MB</small>
          <?php if (!empty($edit['cover'])): ?>
            <label class="cek"><input type="checkbox" name="hapus_cover" value="1"> Hapus foto cover</label>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div class="aksi" style="align-self:end"><button type="submit">Simpan</button>
      <?php if ($edit['id_buku']): ?><a class="btn btn-soft" href="buku.php">Batal</a><?php endif; ?></div>
  </form>
</div>

<form class="toolbar" method="get"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari kode / judul / pengarang..."><button type="submit">Cari</button></form>
<div class="table-wrap"><table>
  <tr><th>Cover</th><th>Kode</th><th>Judul</th><th>Pengarang</th><th>Kategori</th><th>Stok</th><th>Aksi</th></tr>
  <?php foreach ($daftar as $b): ?>
    <tr>
      <td><?php if (!empty($b['cover'])): ?><img class="thumb" src="<?= e($b['cover']) ?>" alt="Cover <?= e($b['judul']) ?>"><?php else: ?><div class="thumb thumb-ph">📘</div><?php endif; ?></td>
      <td><?= e($b['kode_buku']) ?></td><td><b><?= e($b['judul']) ?></b></td><td><?= e($b['pengarang']) ?></td>
      <td><span class="badge badge-info"><?= e($b['nama_kategori']) ?></span> <span class="badge badge-warn"><?= e($b['rak']) ?></span></td>
      <td><span class="badge <?= $b['stok'] > 0 ? 'badge-ok' : 'badge-danger' ?>"><?= (int) $b['stok'] ?></span></td>
      <td class="aksi">
        <a class="btn btn-soft btn-sm" href="?edit=<?= (int) $b['id_buku'] ?>">Edit</a>
        <form method="post" onsubmit="return confirm('Hapus buku ini? Riwayat peminjaman dan denda buku ini juga akan terhapus, termasuk yang masih dipinjam.')">
          <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $b['id_buku'] ?>">
          <button class="btn-sm btn-danger" type="submit">Hapus</button></form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$daftar): ?><tr><td colspan="7">Buku tidak ditemukan.</td></tr><?php endif; ?>
</table></div>
<?= pager($halaman, $jumlahHal) ?>

<script>
// Pratinjau foto yang dipilih sebelum disimpan
const inputCover = document.getElementById('inputCover');
const previewCover = document.getElementById('previewCover');
inputCover.addEventListener('change', () => {
  const file = inputCover.files[0];
  if (!file) return;
  if (file.size > 2 * 1024 * 1024) { alert('Ukuran foto maksimal 2 MB.'); inputCover.value = ''; return; }
  previewCover.src = URL.createObjectURL(file);
  previewCover.style.display = 'block';
});
</script>
  </main>
</div>
</body>
</html>