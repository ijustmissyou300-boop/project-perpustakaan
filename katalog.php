<?php
require 'auth_guard.php';
wajib_login('anggota');
require 'koneksi.php';
require 'helper_perpus.php';
/** @var mysqli $koneksi */

$kategori = [];
$q = mysqli_query($koneksi, "SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori");
while ($q && ($r = mysqli_fetch_assoc($q))) {
    $kategori[] = $r;
}
$halaman_aktif = 'katalog';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>E-Catalog · Perpustakaan Sekolah</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="base.css?v=<?= @filemtime(__DIR__ . "/base.css") ?>">
  <link rel="stylesheet" href="anggota.css?v=<?= @filemtime(__DIR__ . "/anggota.css") ?>">
</head>
<body>
<?php require 'nav_anggota.php'; ?>

<main class="wrap">
  <section class="page-hero">
    <h1>E-Catalog Buku 🔎</h1>
    <p>Cari judul atau pengarang, lalu filter berdasarkan kategori. Klik <b>Pinjam</b> pada buku yang tersedia untuk meminjamnya.</p>
    <p class="aturan-hero">Lama pinjam <b><?= LAMA_PINJAM ?> hari</b> · Denda <b><?= rupiah(DENDA_PER_HARI) ?>/hari</b> keterlambatan · Maksimal <b><?= MAKS_PINJAM ?> buku</b> · Pengembalian lewat petugas.</p>
    <div class="search-bar">
      <input type="search" id="cari" placeholder="Ketik judul atau pengarang..." autocomplete="off" autofocus>
      <select id="kategori">
        <option value="0">Semua Kategori</option>
        <?php foreach ($kategori as $k): ?>
          <option value="<?= (int) $k['id_kategori'] ?>"><?= htmlspecialchars($k['nama_kategori']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </section>

  <div class="hasil-info" id="info">Memuat buku...</div>
  <section class="book-grid" id="daftar"></section>

  <div id="lightbox" class="lightbox" hidden><img alt="Cover buku"></div>

  <footer class="footer">© <?= date('Y') ?> Perpustakaan Sekolah</footer>
</main>

<script>
const CSRF = <?= json_encode(csrf_token()) ?>;
const cari = document.getElementById('cari');
const kategori = document.getElementById('kategori');
const daftar = document.getElementById('daftar');
const info = document.getElementById('info');
let timer, permintaanTerakhir = 0;

const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

async function muatBuku() {
  const id = ++permintaanTerakhir;                     // abaikan respons lama bila ada yang lebih baru
  info.textContent = 'Memuat buku...';
  try {
    const params = new URLSearchParams({ q: cari.value.trim(), kategori: kategori.value });
    const res = await fetch('api_katalog.php?' + params);
    const data = await res.json();
    if (id !== permintaanTerakhir) return;
    if (!res.ok) throw new Error(data.error || 'Gagal memuat data');

    info.textContent = data.length + ' buku ditemukan';
    daftar.innerHTML = data.length ? data.map(b => `
      <article class="book-card">
        ${b.cover ? `<img class="cover-img" src="${esc(b.cover)}" alt="Cover ${esc(b.judul)}" loading="lazy">` : '<div class="cover">📘</div>'}
        <h4>${esc(b.judul)}</h4>
        <p class="penulis">${esc(b.pengarang)}</p>
        <p class="meta">${esc(b.penerbit || '-')} · ${esc(b.tahun_terbit || '-')}</p>
        <div class="tags">
          <span class="badge badge-info">${esc(b.nama_kategori)}</span>
          <span class="badge badge-warn">Rak ${esc(b.rak)}</span>
        </div>
        <div class="stok ${b.stok > 0 ? 'ada' : 'habis'}">${b.stok > 0 ? '✅ Tersedia: ' + b.stok : '⛔ Stok habis'}</div>
        ${b.stok > 0 ? `<form method="post" action="dashboard_anggota.php" onsubmit="return confirm('Pinjam buku ini?')">
          <input type="hidden" name="csrf" value="${CSRF}"><input type="hidden" name="aksi" value="pinjam"><input type="hidden" name="id_buku" value="${b.id_buku}">
          <button type="submit" class="btn-pinjam">📚 Pinjam</button></form>` : ''}
      </article>`).join('') : '<div class="kosong">😕 Buku tidak ditemukan. Coba kata kunci lain.</div>';
  } catch (e) {
    if (id !== permintaanTerakhir) return;
    info.textContent = '';
    daftar.innerHTML = '<div class="kosong">⚠️ ' + esc(e.message) + '</div>';
  }
}

cari.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(muatBuku, 250); });
kategori.addEventListener('change', muatBuku);
muatBuku();

// Klik cover untuk memperbesar, klik lagi untuk menutup
const lightbox = document.getElementById('lightbox');
daftar.addEventListener('click', e => {
  if (e.target.classList.contains('cover-img')) {
    lightbox.querySelector('img').src = e.target.src;
    lightbox.hidden = false;
  }
});
lightbox.addEventListener('click', () => { lightbox.hidden = true; });
document.addEventListener('keydown', e => { if (e.key === 'Escape') lightbox.hidden = true; });
</script>
</body>
</html>