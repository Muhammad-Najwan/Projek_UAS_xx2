<?php
/** Admin: daftar pemesanan, batalkan (kursi dibebaskan), atau hapus permanen. */
require_once __DIR__ . '/../includes/functions.php';
wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi = $_POST['aksi'] ?? '';
    $pid  = (int) ($_POST['id'] ?? 0);

    if ($aksi === 'batal') {
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM pemesanan_kursi WHERE pemesanan_id = ?')->execute([$pid]);
        $pdo->prepare('UPDATE pemesanan SET status = "dibatalkan" WHERE id = ?')->execute([$pid]);
        $pdo->commit();
        flash('sukses', 'Pemesanan dibatalkan dan kursi dibebaskan kembali.');
    } elseif ($aksi === 'hapus') {
        $pdo->prepare('DELETE FROM pemesanan WHERE id = ?')->execute([$pid]);
        flash('sukses', 'Data pemesanan dihapus.');
    }
    redirect('admin/pemesanan.php' . (!empty($_GET['q']) ? '?q=' . urlencode($_GET['q']) : ''));
}

$cari = trim($_GET['q'] ?? '');
$sql = 'SELECT p.*, j.tanggal, j.jam, f.judul,
               (SELECT GROUP_CONCAT(k.kode ORDER BY k.baris_label, k.nomor SEPARATOR ", ")
                  FROM pemesanan_kursi pk JOIN kursi k ON k.id = pk.kursi_id WHERE pk.pemesanan_id = p.id) AS kursi
        FROM pemesanan p
        JOIN jadwal j ON j.id = p.jadwal_id
        JOIN films f ON f.id = j.film_id';
$params = [];
if ($cari !== '') {
    $sql .= ' WHERE p.kode LIKE ? OR p.nama LIKE ? OR f.judul LIKE ?';
    $params = ['%' . $cari . '%', '%' . $cari . '%', '%' . $cari . '%'];
}
$sql .= ' ORDER BY p.created_at DESC LIMIT 200';
$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$judul = 'Pemesanan';
$menu_aktif = 'pemesanan';
require __DIR__ . '/../includes/admin_header.php';
?>
<form class="filter" method="get">
  <input type="search" name="q" placeholder="Cari kode, nama pemesan, atau judul film…" value="<?= e($cari) ?>">
  <button class="btn" type="submit">Cari</button>
  <?php if ($cari !== ''): ?><a class="btn btn-ghost" href="<?= e(url('admin/pemesanan.php')) ?>">Reset</a><?php endif; ?>
</form>
<?php if (!$rows): ?>
  <div class="kosong">Tidak ada data pemesanan.</div>
<?php else: ?>
<div class="tabel-wrap"><table>
  <thead><tr><th>Kode</th><th>Pemesan</th><th>Film</th><th>Tayang</th><th>Kursi</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr class="<?= $r['status'] === 'dibatalkan' ? 'tr-batal' : '' ?>">
      <td><strong><?= e($r['kode']) ?></strong></td>
      <td><?= e($r['nama']) ?><br><span class="muted kecil"><?= e($r['email']) ?> · <?= e($r['telepon']) ?></span></td>
      <td><?= e($r['judul']) ?></td>
      <td><?= e(tanggal_id($r['tanggal'])) ?>, <?= e(jam_pendek($r['jam'])) ?></td>
      <td><?= e($r['kursi'] ?? '-') ?></td>
      <td><?= e(rupiah((int) $r['total'])) ?></td>
      <td><span class="badge <?= $r['status'] === 'aktif' ? 'badge-hijau' : 'badge-merah' ?>"><?= e(ucfirst($r['status'])) ?></span></td>
      <td><div class="sel-aksi">
        <a class="btn btn-small btn-ghost" target="_blank" rel="noopener" href="<?= e(url('tiket.php?kode=' . $r['kode'])) ?>">Tiket</a>
        <?php if ($r['status'] === 'aktif'): ?>
        <form method="post" data-konfirmasi="Batalkan pemesanan <?= e($r['kode']) ?>? Kursi akan dibebaskan.">
          <?= csrf_field() ?><input type="hidden" name="aksi" value="batal"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
          <button class="btn btn-small btn-ghost" type="submit">Batalkan</button>
        </form>
        <?php endif; ?>
        <form method="post" data-konfirmasi="Hapus permanen data pemesanan <?= e($r['kode']) ?>?">
          <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
          <button class="btn btn-small btn-bahaya" type="submit">Hapus</button>
        </form>
      </div></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
