<?php
/** Header & navbar untuk sisi visitor. Set $judul sebelum meng-include. */
$judul = $judul ?? 'xx2';
$user  = user_login();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul) ?> · xx2 Cinema</title>
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css') . '?v=' . (is_file(__DIR__ . '/../assets/css/style.css') ? filemtime(__DIR__ . '/../assets/css/style.css') : time())) ?>">
</head>
<body>
<header class="navbar">
  <div class="container nav-inner">
    <a class="logo" href="<?= e(url('index.php')) ?>">xx<span>2</span></a>
    <button class="nav-toggle" type="button" aria-label="Buka menu" aria-expanded="false">☰</button>
    <nav class="nav-menu" id="navMenu">
      <a href="<?= e(url('index.php')) ?>">Beranda</a>
      <a href="<?= e(url('daftar_film.php')) ?>">Film</a>
      <a href="<?= e(url('cek_tiket.php')) ?>">Cek Tiket</a>
      <?php if (is_visitor_login()): ?>
        <a href="<?= e(url('riwayat.php')) ?>">Riwayat</a>
        <span class="nav-user">Hai, <?= e(explode(' ', $user['nama'])[0]) ?></span>
        <a class="btn btn-small btn-ghost" href="<?= e(url('logout.php')) ?>">Keluar</a>
      <?php elseif (is_admin()): ?>
        <a href="<?= e(url('admin/index.php')) ?>">Panel Admin</a>
        <a class="btn btn-small btn-ghost" href="<?= e(url('admin/logout.php')) ?>">Keluar</a>
      <?php else: ?>
        <a class="btn btn-small btn-ghost" href="<?= e(url('login.php')) ?>">Masuk</a>
        <a class="btn btn-small" href="<?= e(url('register.php')) ?>">Daftar</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="container main">
<?php tampilkan_flash(); ?>
