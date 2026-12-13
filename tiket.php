<?php
/** E-tiket berdasarkan kode booking. */
require_once __DIR__ . '/includes/functions.php';

$kode = strtoupper(trim($_GET['kode'] ?? ''));
$st = $pdo->prepare(
    'SELECT p.*, j.tanggal, j.jam, j.harga, f.judul, f.rating_usia, s.nama AS studio, s.tipe
     FROM pemesanan p
     JOIN jadwal j ON j.id = p.jadwal_id
     JOIN films f ON f.id = j.film_id
     JOIN studios s ON s.id = j.studio_id
     WHERE p.kode = ?'
);
$st->execute([$kode]);
$p = $st->fetch();

if (!$p) {
    flash('error', 'Kode booking tidak ditemukan.');
    redirect('cek_tiket.php');
}

$sk = $pdo->prepare(
    'SELECT k.kode FROM pemesanan_kursi pk JOIN kursi k ON k.id = pk.kursi_id
     WHERE pk.pemesanan_id = ? ORDER BY k.baris_label, k.nomor'
);
$sk->execute([$p['id']]);
$kursi = $sk->fetchAll(PDO::FETCH_COLUMN);

$judul = 'Tiket ' . $p['kode'];
require __DIR__ . '/includes/header.php';
?>
<div class="tiket">
  <div class="tiket-atas">
    <span class="logo">xx<span>2</span></span>
    <?php if ($p['status'] === 'aktif'): ?>
      <span class="badge badge-hijau">Tiket Aktif</span>
    <?php else: ?>
      <span class="badge badge-merah">Dibatalkan</span>
    <?php endif; ?>
  </div>
  <div class="tiket-badan">
    <h2><?= e($p['judul']) ?></h2>
    <div><div class="lbl">Tanggal</div><div class="nilai"><?= e(tanggal_id($p['tanggal'])) ?></div></div>
    <div><div class="lbl">Jam</div><div class="nilai"><?= e(jam_pendek($p['jam'])) ?> WITA</div></div>
    <div><div class="lbl">Studio</div><div class="nilai"><?= e($p['studio']) ?> · <?= e($p['tipe']) ?></div></div>
    <div><div class="lbl">Kursi</div><div class="nilai"><?= e(implode(', ', $kursi)) ?></div></div>
    <div><div class="lbl">Pemesan</div><div class="nilai"><?= e($p['nama']) ?></div></div>
    <div><div class="lbl">Total bayar</div><div class="nilai"><?= e(rupiah((int) $p['total'])) ?></div></div>
  </div>
  <div class="tiket-bawah">
    <div class="lbl muted kecil">KODE BOOKING</div>
    <div class="kode-besar"><?= e($p['kode']) ?></div>
    <p class="muted kecil">Tunjukkan kode ini di loket. Dipesan pada <?= e(date('d/m/Y H:i', strtotime($p['created_at']))) ?></p>
  </div>
</div>
<div class="tengah tidak-dicetak aksi" style="justify-content:center;margin-top:1rem">
  <button class="btn" type="button" onclick="window.print()">Cetak Tiket</button>
  <a class="btn btn-ghost" href="<?= e(url('index.php')) ?>">Kembali ke Beranda</a>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
