<?php
/** Daftar seluruh film dengan pencarian dan filter genre. */
require_once __DIR__ . '/includes/functions.php';

$cari  = trim($_GET['q'] ?? '');
$genre = trim($_GET['genre'] ?? '');
$daftar_genre = $pdo->query('SELECT DISTINCT genre FROM films ORDER BY genre')->fetchAll(PDO::FETCH_COLUMN);

$sql = 'SELECT * FROM films WHERE 1=1';
$params = [];
if ($cari !== '') {
    $sql .= ' AND judul LIKE ?';
    $params[] = '%' . $cari . '%';
}
if ($genre !== '') {
    $sql .= ' AND genre = ?';
    $params[] = $genre;
}
$sql .= " ORDER BY CASE WHEN status = 'tayang' THEN 0 ELSE 1 END, created_at DESC, id DESC";
$st = $pdo->prepare($sql);
$st->execute($params);
$film = $st->fetchAll();
$tayang = array_values(array_filter($film, fn($f) => $f['status'] === 'tayang'));
$segera = array_values(array_filter($film, fn($f) => $f['status'] === 'segera'));

function kartu_film_daftar(array $f): void
{ ?>
  <article class="kartu-film">
    <a href="<?= e(url('film.php?id=' . $f['id'])) ?>">
      <?= poster_html($f) ?>
      <div class="info">
        <h3><?= e($f['judul']) ?></h3>
        <div class="meta"><?= e($f['genre']) ?> · <?= (int) $f['durasi'] ?> mnt</div>
        <span class="badge badge-usia"><?= e($f['rating_usia']) ?></span>
        <?php if ($f['status'] === 'segera'): ?>
          <span class="badge badge-merah">Segera tayang</span>
        <?php endif; ?>
      </div>
    </a>
  </article>
<?php }

$judul = 'Daftar Film';
require __DIR__ . '/includes/header.php';
?>

<div class="bagian-judul"><h1>Daftar Film</h1></div>
<form class="filter" method="get" action="<?= e(url('daftar_film.php')) ?>">
  <input type="search" name="q" placeholder="Cari judul film…" value="<?= e($cari) ?>" aria-label="Cari judul">
  <select name="genre" aria-label="Filter genre">
    <option value="">Semua genre</option>
    <?php foreach ($daftar_genre as $g): ?>
      <option value="<?= e($g) ?>" <?= $g === $genre ? 'selected' : '' ?>><?= e($g) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn" type="submit">Cari</button>
  <?php if ($cari !== '' || $genre !== ''): ?>
    <a class="btn btn-ghost" href="<?= e(url('daftar_film.php')) ?>">Reset</a>
  <?php endif; ?>
</form>

<section id="sedang-tayang">
  <div class="bagian-judul"><h2>Sedang Tayang</h2></div>
  <?php if ($tayang): ?>
    <div class="grid-film"><?php foreach ($tayang as $f) kartu_film_daftar($f); ?></div>
  <?php else: ?>
    <div class="kosong">Tidak ada film yang sedang tayang<?= ($cari !== '' || $genre !== '') ? ' sesuai pencarian' : '' ?>.</div>
  <?php endif; ?>
</section>

<section id="segera-tayang">
  <div class="bagian-judul"><h2>Segera Tayang</h2></div>
  <?php if ($segera): ?>
    <div class="grid-film"><?php foreach ($segera as $f) kartu_film_daftar($f); ?></div>
  <?php else: ?>
    <div class="kosong">Belum ada film yang akan tayang.</div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
