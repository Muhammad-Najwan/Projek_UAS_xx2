<?php
/** Admin: daftar jadwal tayang + hapus. */
require_once __DIR__ . '/../includes/functions.php';
wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    csrf_cek();
    $pdo->prepare('DELETE FROM jadwal WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
    flash('sukses', 'Jadwal dihapus (pemesanan terkait ikut terhapus).');
    redirect('admin/jadwal.php');
}

$rows = $pdo->query(
    'SELECT j.*, f.judul, s.nama AS studio,
            (SELECT COUNT(*) FROM pemesanan_kursi pk WHERE pk.jadwal_id = j.id) AS terisi,
            (SELECT COUNT(*) FROM kursi k WHERE k.studio_id = j.studio_id AND k.status = "aktif") AS kapasitas
     FROM jadwal j
     JOIN films f ON f.id = j.film_id
     JOIN studios s ON s.id = j.studio_id
     ORDER BY j.tanggal DESC, j.jam DESC'
)->fetchAll();

$judul = 'Jadwal Tayang';
$menu_aktif = 'jadwal';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="aksi-atas">
  <span class="muted"><?= count($rows) ?> jadwal</span>
  <a class="btn" href="<?= e(url('admin/jadwal_form.php')) ?>">+ Tambah Jadwal</a>
</div>
<?php if (!$rows): ?>
  <div class="kosong">Belum ada jadwal.</div>
<?php else: ?>
<div class="tabel-wrap"><table>
  <thead><tr><th>Film</th><th>Tanggal</th><th>Jam</th><th>Studio</th><th>Harga</th><th>Terisi</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $j): $lewat = jadwal_lewat($j['tanggal'], $j['jam']); ?>
    <tr class="<?= $lewat ? 'tr-batal' : '' ?>">
      <td><strong><?= e($j['judul']) ?></strong></td>
      <td><?= e(tanggal_id($j['tanggal'])) ?><?= $lewat ? ' <span class="badge">lewat</span>' : '' ?></td>
      <td><?= e(jam_pendek($j['jam'])) ?></td>
      <td><?= e($j['studio']) ?></td>
      <td><?= e(rupiah((int) $j['harga'])) ?></td>
      <td><?= (int) $j['terisi'] ?> / <?= (int) $j['kapasitas'] ?></td>
      <td><div class="sel-aksi">
        <a class="btn btn-small btn-ghost" href="<?= e(url('admin/jadwal_form.php?id=' . $j['id'])) ?>">Ubah</a>
        <form method="post" data-konfirmasi="Hapus jadwal ini? Pemesanan yang sudah masuk ikut terhapus.">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="hapus">
          <input type="hidden" name="id" value="<?= (int) $j['id'] ?>">
          <button class="btn btn-small btn-bahaya" type="submit">Hapus</button>
        </form>
      </div></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
