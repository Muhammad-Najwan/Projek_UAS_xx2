<?php
/**
 * Admin: tambah / ubah studio.
 * Saat studio baru dibuat, kursi (A1, A2, ...) dibuat otomatis sesuai baris x kolom.
 * Ukuran tidak bisa diubah setelah dibuat (agar data pemesanan tetap konsisten).
 */
require_once __DIR__ . '/../includes/functions.php';
wajib_admin();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$s = ['nama' => '', 'tipe' => 'Regular', 'baris' => 6, 'kolom' => 10];

if ($id) {
    $st = $pdo->prepare('SELECT * FROM studios WHERE id = ?');
    $st->execute([$id]);
    $ada = $st->fetch();
    if (!$ada) {
        flash('error', 'Studio tidak ditemukan.');
        redirect('admin/studio.php');
    }
    $s = $ada;
}

$tipe_ok = ['Regular', 'Premium', 'Gold Class'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $s['nama'] = trim($_POST['nama'] ?? '');
    $s['tipe'] = $_POST['tipe'] ?? 'Regular';
    if (!$id) {
        $s['baris'] = (int) ($_POST['baris'] ?? 0);
        $s['kolom'] = (int) ($_POST['kolom'] ?? 0);
    }

    $err = [];
    if ($s['nama'] === '' || mb_strlen($s['nama']) > 50)   $err[] = 'Nama studio wajib diisi (maks. 50 karakter).';
    if (!in_array($s['tipe'], $tipe_ok, true))             $err[] = 'Tipe studio tidak valid.';
    if (!$id && ($s['baris'] < 1 || $s['baris'] > 15))     $err[] = 'Jumlah baris harus 1-15.';
    if (!$id && ($s['kolom'] < 1 || $s['kolom'] > 20))     $err[] = 'Jumlah kolom harus 1-20.';

    if (!$err) {
        if ($id) {
            $pdo->prepare('UPDATE studios SET nama = ?, tipe = ? WHERE id = ?')->execute([$s['nama'], $s['tipe'], $id]);
            flash('sukses', 'Studio berhasil diperbarui.');
        } else {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO studios (nama, tipe, baris, kolom) VALUES (?,?,?,?)')
                ->execute([$s['nama'], $s['tipe'], $s['baris'], $s['kolom']]);
            $sid = (int) $pdo->lastInsertId();
            $ik = $pdo->prepare('INSERT INTO kursi (studio_id, kode, baris_label, nomor) VALUES (?,?,?,?)');
            for ($r = 1; $r <= $s['baris']; $r++) {
                $huruf = chr(64 + $r);
                for ($c = 1; $c <= $s['kolom']; $c++) {
                    $ik->execute([$sid, $huruf . $c, $huruf, $c]);
                }
            }
            $pdo->commit();
            flash('sukses', 'Studio ditambahkan dan ' . ($s['baris'] * $s['kolom']) . ' kursi dibuat otomatis.');
        }
        redirect('admin/studio.php');
    }
    foreach ($err as $m) flash('error', $m);
}

$judul = $id ? 'Ubah Studio' : 'Tambah Studio';
$menu_aktif = 'studio';
require __DIR__ . '/../includes/admin_header.php';
?>
<form class="kartu form-sedang" method="post" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $id ?>">
  <div class="baris-2">
    <div class="field"><label for="nama">Nama studio</label>
      <input type="text" id="nama" name="nama" maxlength="50" required value="<?= e($s['nama']) ?>"></div>
    <div class="field"><label for="tipe">Tipe</label>
      <select id="tipe" name="tipe">
        <?php foreach ($tipe_ok as $t): ?>
          <option value="<?= e($t) ?>" <?= $s['tipe'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
        <?php endforeach; ?>
      </select></div>
  </div>
  <div class="baris-2">
    <div class="field"><label for="baris">Jumlah baris (A, B, C…)</label>
      <input type="number" id="baris" name="baris" min="1" max="15" required value="<?= (int) $s['baris'] ?>" <?= $id ? 'readonly' : '' ?>></div>
    <div class="field"><label for="kolom">Kursi per baris</label>
      <input type="number" id="kolom" name="kolom" min="1" max="20" required value="<?= (int) $s['kolom'] ?>" <?= $id ? 'readonly' : '' ?>></div>
  </div>
  <?php if ($id): ?>
    <p class="bantuan">Ukuran studio tidak dapat diubah setelah dibuat. Untuk menonaktifkan kursi tertentu, gunakan menu <a href="<?= e(url('admin/kursi.php?studio=' . $id)) ?>">Kelola kursi</a>.</p>
  <?php else: ?>
    <p class="bantuan">Kursi dibuat otomatis (A1, A2, …) sesuai ukuran di atas.</p>
  <?php endif; ?>
  <div class="aksi">
    <button class="btn" type="submit">Simpan</button>
    <a class="btn btn-ghost" href="<?= e(url('admin/studio.php')) ?>">Batal</a>
  </div>
</form>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
