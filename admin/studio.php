<?php
/** Admin: daftar studio + hapus. Kursi per studio dikelola di kursi.php. */
require_once __DIR__ . '/../includes/functions.php';
wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    csrf_cek();
    $pdo->prepare('DELETE FROM studios WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
    flash('sukses', 'Studio dihapus beserta kursi, jadwal, dan pemesanannya.');
    redirect('admin/studio.php');
}

$rows = $pdo->query(
    'SELECT s.*,
            (SELECT COUNT(*) FROM kursi k WHERE k.studio_id = s.id) AS jml_kursi,
            (SELECT COUNT(*) FROM kursi k WHERE k.studio_id = s.id AND k.status = "rusak") AS jml_rusak,
            (SELECT COUNT(*) FROM jadwal j WHERE j.studio_id = s.id) AS jml_jadwal
     FROM studios s ORDER BY s.nama'
)->fetchAll();

$judul = 'Studio & Kursi';
$menu_aktif = 'studio';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="aksi-atas">
  <span class="muted"><?= count($rows) ?> studio</span>
  <a class="btn" href="<?= e(url('admin/studio_form.php')) ?>">+ Tambah Studio</a>
</div>
<?php if (!$rows): ?>
  <div class="kosong">Belum ada studio.</div>
<?php else: ?>
<div class="tabel-wrap"><table>
  <thead><tr><th>Nama</th><th>Tipe</th><th>Ukuran</th><th>Kursi</th><th>Rusak</th><th>Jadwal</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $s): ?>
    <tr>
      <td><strong><?= e($s['nama']) ?></strong></td>
      <td><?= e($s['tipe']) ?></td>
      <td><?= (int) $s['baris'] ?> baris × <?= (int) $s['kolom'] ?> kolom</td>
      <td><?= (int) $s['jml_kursi'] ?></td>
      <td><?= (int) $s['jml_rusak'] ?></td>
      <td><?= (int) $s['jml_jadwal'] ?></td>
      <td><div class="sel-aksi">
        <a class="btn btn-small" href="<?= e(url('admin/kursi.php?studio=' . $s['id'])) ?>">Kelola kursi</a>
        <a class="btn btn-small btn-ghost" href="<?= e(url('admin/studio_form.php?id=' . $s['id'])) ?>">Ubah</a>
        <form method="post" data-konfirmasi="Hapus studio &quot;<?= e($s['nama']) ?>&quot;? Kursi, jadwal, dan pemesanan terkait ikut terhapus.">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="hapus">
          <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
          <button class="btn btn-small btn-bahaya" type="submit">Hapus</button>
        </form>
      </div></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
