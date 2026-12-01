<?php
// Kerangka atas halaman petugas. Isi dulu: $judul dan $halaman_aktif.
require_once 'helper_perpus.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul ?? 'Perpustakaan') ?> · Perpustakaan Sekolah</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="base.css">
  <link rel="stylesheet" href="petugas.css">
</head>
<body>
<div class="app-layout">
  <?php require 'sidebar_petugas.php'; ?>
  <main class="main">
    <?php tampil_flash(); tampil_galat(); ?>