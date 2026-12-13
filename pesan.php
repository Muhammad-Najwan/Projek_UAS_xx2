<?php
/** Pilih kursi & pesan tiket. Visitor tidak wajib login. */
require_once __DIR__ . '/includes/functions.php';

const MAKS_KURSI = 8;

$jid = filter_input(INPUT_GET, 'jadwal', FILTER_VALIDATE_INT) ?: (int) ($_POST['jadwal'] ?? 0);
$st = $pdo->prepare(
    'SELECT j.*, f.judul, f.rating_usia, f.durasi, f.poster, s.nama AS studio, s.tipe, s.baris, s.kolom
     FROM jadwal j
     JOIN films f ON f.id = j.film_id
     JOIN studios s ON s.id = j.studio_id
     WHERE j.id = ?'
);
$st->execute([$jid]);
$j = $st->fetch();

if (!$j) {
    flash('error', 'Jadwal tidak ditemukan.');
    redirect('index.php');
}
if (jadwal_lewat($j['tanggal'], $j['jam'])) {
    flash('error', 'Jadwal ini sudah lewat dan tidak bisa dipesan.');
    redirect('film.php?id=' . $j['film_id']);
}

$user  = user_login();
$input = [
    'nama'    => $_POST['nama']    ?? (is_visitor_login() ? $user['nama'] : ''),
    'email'   => $_POST['email']   ?? '',
    'telepon' => $_POST['telepon'] ?? '',
];
if (is_visitor_login() && $input['email'] === '') {
    $u = $pdo->prepare('SELECT email FROM users WHERE id = ?');
    $u->execute([$user['id']]);
    $input['email'] = (string) $u->fetchColumn();
}

/* ---------- Proses pemesanan ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $nama    = trim($input['nama']);
    $email   = trim($input['email']);
    $telepon = trim($input['telepon']);
    $kode_k  = array_unique(array_filter(array_map('trim', explode(',', (string) ($_POST['kursi'] ?? '')))));

    $err = [];
    if ($nama === '' || mb_strlen($nama) > 100)            $err[] = 'Nama wajib diisi (maks. 100 karakter).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))        $err[] = 'Format email tidak valid.';
    if (!preg_match('/^[0-9+\-\s]{8,20}$/', $telepon))     $err[] = 'Nomor telepon tidak valid (8-20 digit).';
    if (!$kode_k)                                          $err[] = 'Pilih minimal 1 kursi.';
    if (count($kode_k) > MAKS_KURSI)                       $err[] = 'Maksimal ' . MAKS_KURSI . ' kursi per pemesanan.';

    $kursi_dipilih = [];
    if (!$err) {
        // Validasi kursi: harus milik studio ini dan berstatus aktif
        $in = implode(',', array_fill(0, count($kode_k), '?'));
        $q  = $pdo->prepare("SELECT id, kode FROM kursi WHERE studio_id = ? AND status = 'aktif' AND kode IN ($in)");
        $q->execute(array_merge([$j['studio_id']], array_values($kode_k)));
        $kursi_dipilih = $q->fetchAll();
        if (count($kursi_dipilih) !== count($kode_k)) {
            $err[] = 'Ada kursi yang tidak valid. Muat ulang halaman dan pilih lagi.';
        }
    }

    if (!$err) {
        try {
            $pdo->beginTransaction();
            $kode  = kode_booking($pdo);
            $total = count($kursi_dipilih) * (int) $j['harga'];
            $ins = $pdo->prepare(
                'INSERT INTO pemesanan (kode, user_id, jadwal_id, nama, email, telepon, total) VALUES (?,?,?,?,?,?,?)'
            );
            $ins->execute([$kode, is_visitor_login() ? $user['id'] : null, $j['id'], $nama, $email, $telepon, $total]);
            $pid = (int) $pdo->lastInsertId();

            $ik = $pdo->prepare('INSERT INTO pemesanan_kursi (pemesanan_id, jadwal_id, kursi_id) VALUES (?,?,?)');
            foreach ($kursi_dipilih as $k) {
                $ik->execute([$pid, $j['id'], $k['id']]);   // UNIQUE(jadwal_id, kursi_id) menolak kursi ganda
            }
            $pdo->commit();
            flash('sukses', 'Pemesanan berhasil! Simpan kode booking Anda.');
            redirect('tiket.php?kode=' . $kode);
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($ex->getCode() === '23000') {
                $err[] = 'Maaf, ada kursi yang baru saja dipesan orang lain. Silakan pilih kursi lain.';
            } else {
                $err[] = 'Terjadi kesalahan saat menyimpan pemesanan. Coba lagi.';
            }
        }
    }
    foreach ($err as $m) flash('error', $m);
}

/* ---------- Data kursi + status terisi ---------- */
$st = $pdo->prepare(
    'SELECT k.id, k.kode, k.baris_label, k.nomor, k.status,
            (SELECT COUNT(*) FROM pemesanan_kursi pk WHERE pk.kursi_id = k.id AND pk.jadwal_id = ?) AS terisi
     FROM kursi k WHERE k.studio_id = ? ORDER BY k.baris_label, k.nomor'
);
$st->execute([$j['id'], $j['studio_id']]);
$peta = [];
foreach ($st->fetchAll() as $k) {
    $peta[$k['baris_label']][(int) $k['nomor']] = $k;
}

$judul = 'Pilih Kursi · ' . $j['judul'];
$extra_js = 'kursi.js';
require __DIR__ . '/includes/header.php';
?>
<h1>Pilih Kursi</h1>
<p class="muted"><a href="<?= e(url('film.php?id=' . $j['film_id'])) ?>">← Kembali ke detail film</a></p>

<form method="post" action="<?= e(url('pesan.php?jadwal=' . $j['id'])) ?>" class="pesan-layout" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="jadwal" value="<?= (int) $j['id'] ?>">
  <input type="hidden" name="kursi" id="kursiTerpilih" value="">

  <section class="kartu">
    <div class="layar-label">Layar</div>
    <div class="layar"></div>
    <div class="peta-wrap">
      <div class="peta" id="petaKursi" data-maks="<?= MAKS_KURSI ?>" data-harga="<?= (int) $j['harga'] ?>"
           style="grid-template-columns: 24px repeat(<?= (int) $j['kolom'] ?>, auto);">
        <?php foreach ($peta as $baris => $kolom_arr): ?>
          <div class="label-baris"><?= e($baris) ?></div>
          <?php for ($n = 1; $n <= (int) $j['kolom']; $n++):
              $k = $kolom_arr[$n] ?? null;
              if (!$k) { echo '<span></span>'; continue; }
              if ($k['status'] === 'rusak') {
                  echo '<button type="button" class="kursi rusak" disabled title="Kursi tidak tersedia">✕</button>';
              } elseif ($k['terisi'] > 0) {
                  echo '<button type="button" class="kursi terisi" disabled title="Sudah dipesan">' . e($k['kode']) . '</button>';
              } else {
                  echo '<button type="button" class="kursi" data-kode="' . e($k['kode']) . '" aria-pressed="false" title="Kursi ' . e($k['kode']) . '">' . e($k['kode']) . '</button>';
              }
          endfor; ?>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="legenda">
      <span><i style="background:rgba(47,179,109,.18);border-color:#3a8f63"></i>Tersedia</span>
      <span><i style="background:var(--merah);border-color:var(--merah)"></i>Dipilih</span>
      <span><i style="background:var(--bg3);border-color:var(--garis)"></i>Terisi</span>
      <span><i style="border-style:dashed;border-color:var(--garis)"></i>Tidak tersedia</span>
    </div>
  </section>

  <aside class="kartu ringkasan">
    <h2><?= e($j['judul']) ?></h2>
    <dl>
      <dt>Tanggal</dt><dd><?= e(tanggal_id($j['tanggal'])) ?></dd>
      <dt>Jam</dt><dd><?= e(jam_pendek($j['jam'])) ?> WITA</dd>
      <dt>Studio</dt><dd><?= e($j['studio']) ?> (<?= e($j['tipe']) ?>)</dd>
      <dt>Harga/kursi</dt><dd><?= e(rupiah((int) $j['harga'])) ?></dd>
      <dt>Kursi</dt><dd id="daftarKursi">Belum ada kursi dipilih</dd>
    </dl>
    <p class="total" id="totalHarga">Rp 0</p>
    <p class="alert alert-info kecil" id="pesanMaks" hidden>Maksimal <?= MAKS_KURSI ?> kursi per pemesanan.</p>

    <div class="field"><label for="nama">Nama lengkap</label>
      <input type="text" id="nama" name="nama" maxlength="100" required value="<?= e($input['nama']) ?>"></div>
    <div class="field"><label for="email">Email</label>
      <input type="email" id="email" name="email" maxlength="120" required value="<?= e($input['email']) ?>"></div>
    <div class="field"><label for="telepon">No. telepon</label>
      <input type="text" id="telepon" name="telepon" maxlength="20" inputmode="tel" required value="<?= e($input['telepon']) ?>"></div>

    <button class="btn btn-blok" type="submit" id="tombolPesan" disabled>Pesan Tiket</button>
    <?php if (!is_visitor_login()): ?>
      <p class="muted kecil" style="margin-bottom:0">Tidak perlu login. <a href="<?= e(url('register.php')) ?>">Daftar akun</a> bila ingin menyimpan riwayat pesanan.</p>
    <?php endif; ?>
  </aside>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
