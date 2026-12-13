<?php
/** Admin: tambah / ubah jadwal tayang. */
require_once __DIR__ . '/../includes/functions.php';
wajib_admin();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$j = ['film_id' => '', 'studio_id' => '', 'tanggal' => date('Y-m-d'), 'jam' => '', 'harga' => ''];

if ($id) {
    $st = $pdo->prepare('SELECT * FROM jadwal WHERE id = ?');
    $st->execute([$id]);
    $ada = $st->fetch();
    if (!$ada) {
        flash('error', 'Jadwal tidak ditemukan.');
        redirect('admin/jadwal.php');
    }
    $j = $ada;
}

$films   = $pdo->query('SELECT id, judul FROM films ORDER BY judul')->fetchAll();
$studios = $pdo->query('SELECT id, nama, tipe FROM studios ORDER BY nama')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $j['film_id']   = (int) ($_POST['film_id'] ?? 0);
    $j['studio_id'] = (int) ($_POST['studio_id'] ?? 0);
    $j['tanggal']   = trim($_POST['tanggal'] ?? '');
    $j['jam']       = trim($_POST['jam'] ?? '');
    $j['harga']     = (int) ($_POST['harga'] ?? 0);

    $err = [];
    $cf = $pdo->prepare('SELECT COUNT(*) FROM films WHERE id = ?');   $cf->execute([$j['film_id']]);
    $cs = $pdo->prepare('SELECT COUNT(*) FROM studios WHERE id = ?'); $cs->execute([$j['studio_id']]);
    if (!$cf->fetchColumn())                                    $err[] = 'Pilih film yang valid.';
    if (!$cs->fetchColumn())                                    $err[] = 'Pilih studio yang valid.';
    $d = DateTime::createFromFormat('Y-m-d', $j['tanggal']);
    if (!$d || $d->format('Y-m-d') !== $j['tanggal'])           $err[] = 'Tanggal tidak valid.';
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $j['jam']))  $err[] = 'Jam tidak valid (format HH:MM).';
    if ($j['harga'] < 5000 || $j['harga'] > 1000000)            $err[] = 'Harga harus antara Rp 5.000 dan Rp 1.000.000.';

    // Cegah bentrok: studio & jam yang sama
    if (!$err) {
        $b = $pdo->prepare('SELECT COUNT(*) FROM jadwal WHERE studio_id = ? AND tanggal = ? AND jam = ? AND id <> ?');
        $b->execute([$j['studio_id'], $j['tanggal'], $j['jam'] . ':00', $id]);
        if ($b->fetchColumn() > 0) $err[] = 'Studio tersebut sudah punya jadwal pada tanggal dan jam yang sama.';
    }

    if (!$err) {
        if ($id) {
            $pdo->prepare('UPDATE jadwal SET film_id=?, studio_id=?, tanggal=?, jam=?, harga=? WHERE id=?')
                ->execute([$j['film_id'], $j['studio_id'], $j['tanggal'], $j['jam'], $j['harga'], $id]);
            flash('sukses', 'Jadwal berhasil diperbarui.');
        } else {
            $pdo->prepare('INSERT INTO jadwal (film_id, studio_id, tanggal, jam, harga) VALUES (?,?,?,?,?)')
                ->execute([$j['film_id'], $j['studio_id'], $j['tanggal'], $j['jam'], $j['harga']]);
            flash('sukses', 'Jadwal berhasil ditambahkan.');
        }
        redirect('admin/jadwal.php');
    }
    foreach ($err as $m) flash('error', $m);
}

$judul = $id ? 'Ubah Jadwal' : 'Tambah Jadwal';
$menu_aktif = 'jadwal';
require __DIR__ . '/../includes/admin_header.php';
?>
<?php if (!$films || !$studios): ?>
  <div class="alert alert-info">Tambahkan minimal satu film dan satu studio terlebih dahulu.</div>
<?php endif; ?>
<form class="kartu form-sedang" method="post" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $id ?>">
  <div class="field"><label for="film_id">Film</label>
    <select id="film_id" name="film_id" required>
      <option value="">— pilih film —</option>
      <?php foreach ($films as $f): ?>
        <option value="<?= (int) $f['id'] ?>" <?= (int) $j['film_id'] === (int) $f['id'] ? 'selected' : '' ?>><?= e($f['judul']) ?></option>
      <?php endforeach; ?>
    </select></div>
  <div class="field"><label for="studio_id">Studio</label>
    <select id="studio_id" name="studio_id" required>
      <option value="">— pilih studio —</option>
      <?php foreach ($studios as $s): ?>
        <option value="<?= (int) $s['id'] ?>" <?= (int) $j['studio_id'] === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['nama']) ?> (<?= e($s['tipe']) ?>)</option>
      <?php endforeach; ?>
    </select></div>
  <div class="baris-2">
    <div class="field"><label for="tanggal">Tanggal</label>
      <input type="date" id="tanggal" name="tanggal" required value="<?= e($j['tanggal']) ?>"></div>
    <div class="field"><label for="jam">Jam tayang</label>
      <input type="time" id="jam" name="jam" required value="<?= e(substr((string) $j['jam'], 0, 5)) ?>"></div>
  </div>
  <div class="field"><label for="harga">Harga per kursi (Rp)</label>
    <input type="number" id="harga" name="harga" min="5000" max="1000000" step="1000" required value="<?= e((string) $j['harga']) ?>"></div>
  <div class="aksi">
    <button class="btn" type="submit">Simpan</button>
    <a class="btn btn-ghost" href="<?= e(url('admin/jadwal.php')) ?>">Batal</a>
  </div>
</form>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
