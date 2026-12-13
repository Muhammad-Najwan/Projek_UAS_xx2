<?php
/** Header & sidebar panel admin. Wajib admin; set $judul dan $menu_aktif sebelum include. */
wajib_admin();
$judul      = $judul ?? 'Admin';
$menu_aktif = $menu_aktif ?? '';
$menu = [
    'dashboard' => ['index.php',     'Dashboard'],
    'film'      => ['film.php',      'Film'],
    'jadwal'    => ['jadwal.php',    'Jadwal Tayang'],
    'studio'    => ['studio.php',    'Studio & Kursi'],
    'pemesanan' => ['pemesanan.php', 'Pemesanan'],
    'pengguna'  => ['pengguna.php',  'Pengguna'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul) ?> · Admin xx2</title>
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css') . '?v=' . (is_file(__DIR__ . '/../assets/css/style.css') ? filemtime(__DIR__ . '/../assets/css/style.css') : time())) ?>">
</head>
<body class="admin-body">
<div class="admin-layout">
  <aside class="sidebar" id="sidebar">
    <a class="logo" href="<?= e(url('admin/index.php')) ?>">xx<span>2</span> <small>admin</small></a>
    <nav>
      <?php foreach ($menu as $kunci => [$file, $label]): ?>
        <a href="<?= e(url('admin/' . $file)) ?>" class="<?= $menu_aktif === $kunci ? 'aktif' : '' ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-bawah">
      <span class="muted">Login: <?= e(user_login()['nama']) ?></span>
      <a href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener">Lihat situs ↗</a>
      <a class="btn btn-small btn-ghost" href="<?= e(url('admin/logout.php')) ?>">Keluar</a>
    </div>
  </aside>
  <div class="admin-isi">
    <div class="admin-topbar">
      <button class="nav-toggle" type="button" id="sidebarToggle" aria-label="Buka menu">☰</button>
      <h1><?= e($judul) ?></h1>
    </div>
    <div class="admin-konten">
<?php tampilkan_flash(); ?>
