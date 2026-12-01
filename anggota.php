<?php
require 'auth_guard.php';
wajib_login(['petugas', 'super_admin']);
require 'koneksi.php';
require 'helper_perpus.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'hapus') {
        $err = hapus_anggota($koneksi, (int) $_POST['id']);
        $err === '' ? set_flash('ok', 'Anggota beserta riwayat peminjamannya dihapus.') : set_flash('err', 'Gagal menghapus anggota: ' . $err);
    } else {
        $id       = (int) ($_POST['id'] ?? 0);
        $nama     = trim($_POST['nama'] ?? '');
        $kelas    = trim($_POST['kelas'] ?? '');
        $telepon  = trim($_POST['telepon'] ?? '');
        $no       = trim($_POST['no_anggota'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($nama === '') {
            set_flash('err', 'Nama wajib diisi.');
        } elseif ($id) {
            $st = jalankan_stmt($koneksi, "UPDATE anggota SET no_anggota=?, nama=?, kelas=?, telepon=? WHERE id_anggota=?", 'ssssi', $no, $nama, $kelas, $telepon, $id);
            if ($st && $password !== '') {
                jalankan_stmt($koneksi, "UPDATE users SET password = ? WHERE id_user = (SELECT id_user FROM anggota WHERE id_anggota = ?)", 'si', buat_hash($password), $id);
            }
            set_flash($st ? 'ok' : 'err', $st ? 'Data anggota diperbarui.' : 'Gagal memperbarui (No anggota mungkin sudah dipakai).');
        } elseif (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
            set_flash('err', 'Username 3-30 karakter (huruf, angka, underscore).');
        } elseif (strlen($password) < 3) {
            set_flash('err', 'Password minimal 3 karakter.');
        } elseif (hitung_baris(jalankan_stmt($koneksi, "SELECT COUNT(*) FROM users WHERE username = ?", 's', $username)) > 0) {
            set_flash('err', 'Username sudah dipakai.');
        } else {
            $err = tambah_anggota($koneksi, $username, buat_hash($password), $no, $nama, $kelas, $telepon);
            $err === '' ? set_flash('ok', 'Anggota ditambahkan.') : set_flash('err', 'Gagal menambah anggota: ' . $err);
        }
    }
    redirect('anggota.php');
}

$edit = ['id_anggota' => '', 'no_anggota' => '', 'nama' => '', 'kelas' => '', 'telepon' => '', 'username' => ''];
if (isset($_GET['edit'])) {
    $edit = ambil_satu(jalankan_stmt($koneksi, "SELECT a.*, u.username FROM anggota a JOIN users u ON u.id_user = a.id_user WHERE a.id_anggota = ?", 'i', (int) $_GET['edit'])) ?: $edit;
}

$q = trim($_GET['q'] ?? '');
$like = "%$q%";
$total = hitung_baris(jalankan_stmt($koneksi, "SELECT COUNT(*) FROM anggota WHERE nama LIKE ? OR no_anggota LIKE ?", 'ss', $like, $like));
[$halaman, $jumlahHal] = halaman_sekarang($total);
$offset = ($halaman - 1) * PER_HALAMAN;
$daftar = ambil_semua(jalankan_stmt($koneksi,
    "SELECT a.*, u.username FROM anggota a JOIN users u ON u.id_user = a.id_user
     WHERE a.nama LIKE ? OR a.no_anggota LIKE ? ORDER BY a.nama LIMIT " . PER_HALAMAN . " OFFSET $offset", 'ss', $like, $like));

$judul = 'Data Anggota';
$halaman_aktif = 'anggota';
require 'layout_atas.php';
?>
<div class="banner"><div><h2>Data Anggota 👥</h2><p>Kelola data anggota / siswa perpustakaan.</p></div></div>

<div class="card" style="margin-bottom:26px">
  <h3><?= $edit['id_anggota'] ? '✏️ Edit Anggota' : '➕ Tambah Anggota' ?></h3>
  <form method="post" class="form-grid">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($edit['id_anggota']) ?>">
    <div><label>Nama *</label><input type="text" name="nama" value="<?= e($edit['nama']) ?>" required></div>
    <div><label>No Anggota <?= $edit['id_anggota'] ? '' : '(opsional)' ?></label><input type="text" name="no_anggota" value="<?= e($edit['no_anggota']) ?>"></div>
    <div><label>Kelas</label><input type="text" name="kelas" value="<?= e($edit['kelas']) ?>"></div>
    <div><label>Telepon</label><input type="text" name="telepon" value="<?= e($edit['telepon']) ?>"></div>
    <div><label>Username <?= $edit['id_anggota'] ? '' : '*' ?></label><input type="text" name="username" value="<?= e($edit['username']) ?>" <?= $edit['id_anggota'] ? 'readonly' : 'required' ?>></div>
    <div><label>Password <?= $edit['id_anggota'] ? '(kosong = tetap)' : '*' ?></label><input type="password" name="password" <?= $edit['id_anggota'] ? '' : 'required' ?>></div>
    <div class="aksi" style="align-self:end"><button type="submit">Simpan</button>
      <?php if ($edit['id_anggota']): ?><a class="btn btn-soft" href="anggota.php">Batal</a><?php endif; ?></div>
  </form>
</div>

<form class="toolbar" method="get"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama / no anggota..."><button type="submit">Cari</button></form>
<div class="table-wrap"><table>
  <tr><th>No</th><th>Nama</th><th>Username</th><th>Kelas</th><th>Telepon</th><th>Aksi</th></tr>
  <?php foreach ($daftar as $a): ?>
    <tr>
      <td><?= e($a['no_anggota']) ?></td><td><b><?= e($a['nama']) ?></b></td><td><?= e($a['username']) ?></td><td><?= e($a['kelas']) ?></td><td><?= e($a['telepon']) ?></td>
      <td class="aksi">
        <a class="btn btn-soft btn-sm" href="?edit=<?= (int) $a['id_anggota'] ?>">Edit</a>
        <form method="post" onsubmit="return confirm('Hapus anggota ini? Riwayat peminjaman dan dendanya juga akan terhapus, dan buku yang masih dipinjam otomatis kembali ke stok.')">
          <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $a['id_anggota'] ?>">
          <button class="btn-sm btn-danger" type="submit">Hapus</button></form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$daftar): ?><tr><td colspan="6">Anggota tidak ditemukan.</td></tr><?php endif; ?>
</table></div>
<?= pager($halaman, $jumlahHal) ?>
  </main>
</div>
</body>
</html>