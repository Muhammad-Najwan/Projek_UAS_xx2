<?php
/** Admin: daftar pengguna. Visitor dapat dihapus; akun admin dibuat via generateUser.php. */
require_once __DIR__ . '/../includes/functions.php';
wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    csrf_cek();
    $uid = (int) ($_POST['id'] ?? 0);
    // Hanya visitor yang bisa dihapus dari sini; admin tidak bisa menghapus admin (termasuk dirinya)
    $d = $pdo->prepare('DELETE FROM users WHERE id = ? AND role = "visitor"');
    $d->execute([$uid]);
    flash($d->rowCount() ? 'sukses' : 'error', $d->rowCount() ? 'Akun visitor dihapus (riwayat pesanan tetap tersimpan).' : 'Akun tidak dapat dihapus.');
    redirect('admin/pengguna.php');
}

$rows = $pdo->query(
    'SELECT u.*, (SELECT COUNT(*) FROM pemesanan p WHERE p.user_id = u.id) AS jml_pesanan
     FROM users u ORDER BY u.role, u.created_at DESC'
)->fetchAll();

$judul = 'Pengguna';
$menu_aktif = 'pengguna';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="aksi-atas">
  <span class="muted"><?= count($rows) ?> akun</span>
  <a class="btn btn-ghost" href="<?= e(url('generateUser.php')) ?>">Buat akun admin</a>
</div>
<div class="tabel-wrap"><table>
  <thead><tr><th>Nama</th><th>Username</th><th>Email</th><th>Role</th><th>Pesanan</th><th>Terdaftar</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $u): ?>
    <tr>
      <td><strong><?= e($u['nama']) ?></strong></td>
      <td><?= e($u['username']) ?></td>
      <td><?= e($u['email']) ?></td>
      <td><span class="badge <?= $u['role'] === 'admin' ? 'badge-usia' : '' ?>"><?= e(ucfirst($u['role'])) ?></span></td>
      <td><?= (int) $u['jml_pesanan'] ?></td>
      <td class="muted"><?= e(date('d/m/Y', strtotime($u['created_at']))) ?></td>
      <td>
        <?php if ($u['role'] === 'visitor'): ?>
        <form method="post" data-konfirmasi="Hapus akun <?= e($u['username']) ?>?">
          <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
          <button class="btn btn-small btn-bahaya" type="submit">Hapus</button>
        </form>
        <?php else: ?><span class="muted kecil">—</span><?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
