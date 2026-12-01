<?php
require 'koneksi.php';
/** @var mysqli $koneksi*/ 
echo "<h3>Koneksi PHP-MySQL berhasil</h3>";
$q = mysqli_query($koneksi, "SELECT COUNT(*) AS n FROM users");
$r = $q ? mysqli_fetch_assoc($q) : null;
echo $r ? "Tabel users terbaca, jumlah akun: " . $r['n'] : "Tabel users belum ada. Import database.sql dulu.";