<?php
/** Dashboard admin: ringkasan statistik + pesanan terbaru. */
require_once __DIR__ . '/../includes/functions.php';
wajib_admin();

$stat = [
    'film'      => (int) $pdo->query('SELECT COUNT(*) FROM films')->fetchColumn(),
    'tayang'    => (int) $pdo->query('SELECT COUNT(*) FROM films WHERE status = "tayang"')->fetchColumn(),
    'jadwal'    => (int) $pdo->query('SELECT COUNT(*) FROM jadwal WHERE tanggal >= CURDATE()')->fetchColumn(),
    'pesanan'   => (int) $pdo->query('SELECT COUNT(*) FROM pemesanan WHERE status = "aktif"')->fetchColumn(),
    'kursi'     => (int) $pdo->query('SELECT COUNT(*) FROM pemesanan_kursi')->fetchColumn(),
    'pendapatan'=> (int) $pdo->query('SELECT COALESCE(SUM(total),0) FROM pemesanan WHERE status = "aktif"')->fetchColumn(),
    'visitor'   => (int) $pdo->query('SELECT COUNT(*) FROM users WHERE role = "visitor"')->fetchColumn(),
];

$terbaru = $pdo->query(
    'SELECT p.kode, p.nama, p.total, p.status, p.created_at, f.judul
     FROM pemesanan p JOIN jadwal j ON j.id = p.jadwal_id JOIN films f ON f.id = j.film_id
     ORDER BY p.created_at DESC LIMIT 8'
)->fetchAll();

$judul = 'Dashboard';
$menu_aktif = 'dashboard';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="statistik">
  <div class="stat merah"><div class="angka"><?= $stat['film'] ?></div><div class="nama">Total film (<?= $stat['tayang'] ?> sedang tayang)</div></div>
  <div class="stat"><div class="angka"><?= $stat['jadwal'] ?></div><div class="nama">Jadwal mendatang</div></div>
  <div class="stat hijau"><div class="angka"><?= $stat['pesanan'] ?></div><div class="nama">Pemesanan aktif</div></div>
  <div class="stat"><div class="angka"><?= $stat['kursi'] ?></div><div class="nama">Kursi terjual</div></div>
  <div class="stat emas"><div class="angka"><?= e(rupiah($stat['pendapatan'])) ?></div><div class="nama">Pendapatan</div></div>
  <div class="stat"><div class="angka"><?= $stat['visitor'] ?></div><div class="nama">Visitor terdaftar</div></div>
</div>

<div class="aksi-atas"><h2 style="margin:0">Pemesanan Terbaru</h2>
  <a class="btn btn-small btn-ghost" href="<?= e(url('admin/pemesanan.php')) ?>">Lihat semua</a></div>
<?php if (!$terbaru): ?>
  <div class="kosong">Belum ada pemesanan.</div>
<?php else: ?>
<div class="tabel-wrap"><table>
  <thead><tr><th>Kode</th><th>Pemesan</th><th>Film</th><th>Total</th><th>Status</th><th>Waktu</th></tr></thead>
  <tbody>
  <?php foreach ($terbaru as $r): ?>
    <tr class="<?= $r['status'] === 'dibatalkan' ? 'tr-batal' : '' ?>">
      <td><strong><?= e($r['kode']) ?></strong></td>
      <td><?= e($r['nama']) ?></td>
      <td><?= e($r['judul']) ?></td>
      <td><?= e(rupiah((int) $r['total'])) ?></td>
      <td><span class="badge <?= $r['status'] === 'aktif' ? 'badge-hijau' : 'badge-merah' ?>"><?= e(ucfirst($r['status'])) ?></span></td>
      <td class="muted"><?= e(date('d/m H:i', strtotime($r['created_at']))) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
