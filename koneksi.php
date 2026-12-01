<?php
$host = "127.0.0.1";
$user = "root";
$pass = "";               // isi jika MySQL kamu memakai password
$db   = "db_perpustakaan";

mysqli_report(MYSQLI_REPORT_OFF);

// Coba port umum: 3306, lalu 3307 dan 3308 jika gagal
$koneksi = false;
foreach ([3306, 3307, 3308] as $port) {
    $koneksi = @mysqli_connect($host, $user, $pass, $db, $port);
    if ($koneksi) break;
    $kode = mysqli_connect_errno();
    if ($kode != 2002) break;
}

if (!$koneksi) {
    $kode  = mysqli_connect_errno();
    $saran = [
        1049 => "Database db_perpustakaan belum ada. Import database.sql.",
        1045 => "Username/password MySQL salah. Isi variabel \$pass di koneksi.php.",
        2002 => "MySQL belum jalan. Klik Start All di Laragon.",
    ];
    die("Koneksi gagal ($kode): " . mysqli_connect_error() . "<br>" . ($saran[$kode] ?? ""));
}
mysqli_set_charset($koneksi, "utf8mb4");