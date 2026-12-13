<?php
/** Admin: daftar film + hapus. */
require_once __DIR__ . '/../includes/functions.php';
wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    csrf_cek();
    $id = (int) ($_POST['id'] ?? 0);
    $st = $pdo->prepare('SELECT poster FROM films WHERE id = ?');
    $st->execute([$id]);
    $film = $st->fetch();
    if ($film) {
        $pdo->prepare('DELETE FROM films WHERE id = ?')->execute([$id]);
        hapus_poster($film['poster']);
        flash('sukses', 'Film berhasil dihapus beserta jadwal dan pemesanannya.');
    } else {
        flash('error', 'Film tidak ditemukan.');
    }
    redirect('admin/film.php');
}

$rows = $pdo->query(
    'SELECT f.*, (SELECT COUNT(*) FROM jadwal j WHERE j.film_id = f.id) AS jml_jadwal
     FROM films f ORDER BY f.id DESC'
)->fetchAll();

$judul = 'Kelola Film';
$menu_aktif = 'film';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="aksi-atas">
  <span class="muted"><?= count($rows) ?> film</span>
  <a class="btn" href="<?= e(url('admin/film_form.php')) ?>">+ Tambah Film</a>
</div>
<?php if (!$rows): ?>
  <div class="kosong">Belum ada film.</div>
<?php else: ?>
<div class="tabel-wrap"><table>
  <thead><tr><th>Poster</th><th>Judul</th><th>Genre</th><th>Durasi</th><th>Usia</th><th>Status</th><th>Jadwal</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $f): ?>
    <tr>
      <td><?= poster_html($f) ?></td>
      <td><strong><?= e($f['judul']) ?></strong></td>
      <td><?= e($f['genre']) ?></td>
      <td><?= (int) $f['durasi'] ?> mnt</td>
      <td><span class="badge badge-usia"><?= e($f['rating_usia']) ?></span></td>
      <td><span class="badge <?= $f['status'] === 'tayang' ? 'badge-hijau' : '' ?>"><?= $f['status'] === 'tayang' ? 'Tayang' : 'Segera' ?></span></td>
      <td><?= (int) $f['jml_jadwal'] ?></td>
      <td><div class="sel-aksi">
        <a class="btn btn-small btn-ghost" href="<?= e(url('admin/film_form.php?id=' . $f['id'])) ?>">Ubah</a>
        <form method="post" data-konfirmasi="Hapus film &quot;<?= e($f['judul']) ?>&quot;? Jadwal dan pemesanannya ikut terhapus.">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="hapus">
          <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
          <button class="btn btn-small btn-bahaya" type="submit">Hapus</button>
        </form>
      </div></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
