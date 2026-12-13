<?php
/** Detail film + daftar jadwal tayang (dikelompokkan per tanggal). */
require_once __DIR__ . '/includes/functions.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$st = $pdo->prepare('SELECT * FROM films WHERE id = ?');
$st->execute([$id ?: 0]);
$film = $st->fetch();

if (!$film) {
    http_response_code(404);
    flash('error', 'Film tidak ditemukan.');
    redirect('index.php');
}

$st = $pdo->prepare(
    'SELECT j.*, s.nama AS studio, s.tipe,
            (SELECT COUNT(*) FROM kursi k WHERE k.studio_id = s.id AND k.status = "aktif") AS kapasitas,
            (SELECT COUNT(*) FROM pemesanan_kursi pk WHERE pk.jadwal_id = j.id) AS terisi
     FROM jadwal j
     JOIN studios s ON s.id = j.studio_id
     WHERE j.film_id = ? AND j.tanggal >= CURDATE()
     ORDER BY j.tanggal, j.jam'
);
$st->execute([$film['id']]);
$per_hari = [];
foreach ($st->fetchAll() as $j) {
    $per_hari[$j['tanggal']][] = $j;
}

$judul = $film['judul'];
require __DIR__ . '/includes/header.php';
?>
<section class="detail">
  <?= poster_html($film) ?>
  <div>
    <h1><?= e($film['judul']) ?></h1>
    <div class="chips">
      <span class="badge"><?= e($film['genre']) ?></span>
      <span class="badge"><?= (int) $film['durasi'] ?> menit</span>
      <span class="badge badge-usia"><?= e($film['rating_usia']) ?></span>
      <?php if ($film['status'] === 'segera'): ?><span class="badge badge-merah">Segera tayang</span><?php endif; ?>
    </div>
    <p><?= nl2br(e($film['sinopsis'])) ?></p>
    <?php if ($film['sutradara']): ?>
      <p class="muted">Sutradara: <strong style="color:var(--teks)"><?= e($film['sutradara']) ?></strong></p>
    <?php endif; ?>

    <h2 style="margin-top:1.8rem">Jadwal Tayang</h2>
    <?php if (!$per_hari): ?>
      <div class="kosong">Belum ada jadwal untuk film ini.</div>
    <?php else: foreach ($per_hari as $tgl => $slots): ?>
      <div class="hari-jadwal">
        <h3><?= e(tanggal_id($tgl)) ?></h3>
        <div class="slot-grup">
          <?php foreach ($slots as $j):
              $lewat = jadwal_lewat($j['tanggal'], $j['jam']);
              $penuh = $j['terisi'] >= $j['kapasitas'];
              $nonaktif = $lewat || $penuh; ?>
            <a class="slot <?= $nonaktif ? 'lewat' : '' ?>"
               <?= $nonaktif ? 'aria-disabled="true" tabindex="-1"' : 'href="' . e(url('pesan.php?jadwal=' . $j['id'])) . '"' ?>>
              <strong><?= e(jam_pendek($j['jam'])) ?></strong>
              <small><?= e($j['studio']) ?> · <?= e($j['tipe']) ?></small>
              <small><?= $penuh ? 'Penuh' : ($lewat ? 'Sudah lewat' : rupiah($j['harga'])) ?></small>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
