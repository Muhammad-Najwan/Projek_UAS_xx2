<?php
/** Riwayat pesanan milik visitor yang login. */
require_once __DIR__ . '/includes/functions.php';
wajib_visitor_login();

$st = $pdo->prepare(
    'SELECT p.kode, p.total, p.status, p.created_at, j.tanggal, j.jam, f.judul,
            (SELECT GROUP_CONCAT(k.kode ORDER BY k.baris_label, k.nomor SEPARATOR ", ")
               FROM pemesanan_kursi pk JOIN kursi k ON k.id = pk.kursi_id WHERE pk.pemesanan_id = p.id) AS kursi
     FROM pemesanan p
     JOIN jadwal j ON j.id = p.jadwal_id
     JOIN films f ON f.id = j.film_id
     WHERE p.user_id = ?
     ORDER BY p.created_at DESC'
);
$st->execute([user_login()['id']]);
$rows = $st->fetchAll();

$judul = 'Riwayat Pesanan';
require __DIR__ . '/includes/header.php';
?>
<h1>Riwayat Pesanan</h1>
<?php if (!$rows): ?>
  <div class="kosong">Belum ada pesanan. <a href="<?= e(url('index.php')) ?>">Cari film sekarang</a></div>
<?php else: ?>
<div class="tabel-wrap">
  <table>
    <thead><tr><th>Kode</th><th>Film</th><th>Tayang</th><th>Kursi</th><th>Total</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr class="<?= $r['status'] === 'dibatalkan' ? 'tr-batal' : '' ?>">
        <td><strong><?= e($r['kode']) ?></strong></td>
        <td><?= e($r['judul']) ?></td>
        <td><?= e(tanggal_id($r['tanggal'])) ?>, <?= e(jam_pendek($r['jam'])) ?></td>
        <td><?= e($r['kursi'] ?? '-') ?></td>
        <td><?= e(rupiah((int) $r['total'])) ?></td>
        <td><span class="badge <?= $r['status'] === 'aktif' ? 'badge-hijau' : 'badge-merah' ?>"><?= e(ucfirst($r['status'])) ?></span></td>
        <td><a class="btn btn-small btn-ghost" href="<?= e(url('tiket.php?kode=' . $r['kode'])) ?>">Tiket</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
