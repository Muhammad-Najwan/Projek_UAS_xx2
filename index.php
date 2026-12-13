<?php
/** Beranda visitor: pengenalan XX2 dan beberapa film unggulan. */
require_once __DIR__ . '/includes/functions.php';

$st = $pdo->prepare("SELECT * FROM films WHERE status = 'tayang' ORDER BY id ASC LIMIT 4");
$st->execute();
$unggulan = $st->fetchAll();

$st = $pdo->prepare("SELECT * FROM films WHERE status = 'segera' ORDER BY id ASC LIMIT 4");
$st->execute();
$segera = $st->fetchAll();

function kartu_film_beranda(array $f): void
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

$judul = 'Beranda';
require __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div>
    <span class="label">Selamat datang di</span>
    <h1>XX2 Cinema</h1>
    <p>Nikmati pengalaman menonton film favorit dengan mudah. Temukan film yang sedang tayang, lihat jadwal, lalu pesan tiket pilihanmu.</p>
    <a class="btn" href="<?= e(url('daftar_film.php')) ?>">Jelajahi Semua Film</a>
  </div>
  <?php if (!empty($unggulan[0])): ?>
    <?= poster_html($unggulan[0]) ?>
  <?php else: ?>
    <div class="poster poster-ph" style="--h:350"><span>XX2 Cinema</span></div>
  <?php endif; ?>
</section>

<section>
  <div class="bagian-judul">
    <h2>Film Sedang Tayang</h2>
    <a class="btn btn-small btn-ghost" href="<?= e(url('daftar_film.php#sedang-tayang')) ?>">Lihat Semua</a>
  </div>
  <?php if ($unggulan): ?>
    <div class="grid-film"><?php foreach ($unggulan as $f) kartu_film_beranda($f); ?></div>
  <?php else: ?>
    <div class="kosong">Belum ada film yang sedang tayang.</div>
  <?php endif; ?>
</section>

<section>
  <div class="bagian-judul">
    <h2>Segera Tayang</h2>
    <a class="btn btn-small btn-ghost" href="<?= e(url('daftar_film.php#segera-tayang')) ?>">Lihat Semua</a>
  </div>
  <?php if ($segera): ?>
    <div class="grid-film"><?php foreach ($segera as $f) kartu_film_beranda($f); ?></div>
  <?php else: ?>
    <div class="kosong">Belum ada film yang akan tayang.</div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
