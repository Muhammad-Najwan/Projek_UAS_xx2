<?php
/** Admin: kelola kursi satu studio (klik kursi untuk aktif/rusak). */
require_once __DIR__ . '/../includes/functions.php';
wajib_admin();

$sid = (int) ($_GET['studio'] ?? $_POST['studio'] ?? 0);
$st = $pdo->prepare('SELECT * FROM studios WHERE id = ?');
$st->execute([$sid]);
$studio = $st->fetch();
if (!$studio) {
    flash('error', 'Studio tidak ditemukan.');
    redirect('admin/studio.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $kid = (int) ($_POST['kursi_id'] ?? 0);
    $q = $pdo->prepare('SELECT * FROM kursi WHERE id = ? AND studio_id = ?');
    $q->execute([$kid, $sid]);
    $k = $q->fetch();

    if (!$k) {
        flash('error', 'Kursi tidak ditemukan.');
    } elseif ($k['status'] === 'aktif') {
        // Jangan nonaktifkan kursi yang sudah dipesan untuk tayangan mendatang
        $c = $pdo->prepare(
            'SELECT COUNT(*) FROM pemesanan_kursi pk JOIN jadwal j ON j.id = pk.jadwal_id
             WHERE pk.kursi_id = ? AND TIMESTAMP(j.tanggal, j.jam) >= NOW()'
        );
        $c->execute([$kid]);
        if ($c->fetchColumn() > 0) {
            flash('error', 'Kursi ' . $k['kode'] . ' sudah dipesan untuk jadwal mendatang. Batalkan pemesanannya dulu.');
        } else {
            $pdo->prepare('UPDATE kursi SET status = "rusak" WHERE id = ?')->execute([$kid]);
            flash('sukses', 'Kursi ' . $k['kode'] . ' dinonaktifkan.');
        }
    } else {
        $pdo->prepare('UPDATE kursi SET status = "aktif" WHERE id = ?')->execute([$kid]);
        flash('sukses', 'Kursi ' . $k['kode'] . ' diaktifkan kembali.');
    }
    redirect('admin/kursi.php?studio=' . $sid);
}

$q = $pdo->prepare('SELECT * FROM kursi WHERE studio_id = ? ORDER BY baris_label, nomor');
$q->execute([$sid]);
$peta = [];
foreach ($q->fetchAll() as $k) {
    $peta[$k['baris_label']][(int) $k['nomor']] = $k;
}

$judul = 'Kursi · ' . $studio['nama'];
$menu_aktif = 'studio';
require __DIR__ . '/../includes/admin_header.php';
?>
<p class="muted"><a href="<?= e(url('admin/studio.php')) ?>">← Kembali ke daftar studio</a></p>
<div class="kartu">
  <p>Klik sebuah kursi untuk <strong>menonaktifkan</strong> (rusak/tidak dipakai) atau mengaktifkannya kembali.
     Kursi nonaktif tidak bisa dipilih visitor.</p>
  <div class="layar-label">Layar</div>
  <div class="layar"></div>
  <form method="post" class="peta-wrap">
    <?= csrf_field() ?>
    <input type="hidden" name="studio" value="<?= (int) $sid ?>">
    <div class="peta" style="grid-template-columns: 24px repeat(<?= (int) $studio['kolom'] ?>, auto);">
      <?php foreach ($peta as $baris => $kolom_arr): ?>
        <div class="label-baris"><?= e($baris) ?></div>
        <?php for ($n = 1; $n <= (int) $studio['kolom']; $n++):
            $k = $kolom_arr[$n] ?? null;
            if (!$k) { echo '<span></span>'; continue; } ?>
          <button type="submit" name="kursi_id" value="<?= (int) $k['id'] ?>"
                  class="kursi <?= $k['status'] === 'rusak' ? 'rusak-admin' : '' ?>"
                  title="<?= e($k['kode']) ?> — <?= $k['status'] === 'rusak' ? 'nonaktif, klik untuk mengaktifkan' : 'aktif, klik untuk menonaktifkan' ?>">
            <?= e($k['kode']) ?>
          </button>
        <?php endfor; ?>
      <?php endforeach; ?>
    </div>
  </form>
  <div class="legenda">
    <span><i style="background:rgba(47,179,109,.18);border-color:#3a8f63"></i>Aktif</span>
    <span><i style="border-style:dashed;border-color:var(--merah)"></i>Nonaktif</span>
  </div>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
