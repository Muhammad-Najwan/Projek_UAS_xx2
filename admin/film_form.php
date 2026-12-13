<?php
/** Admin: tambah / ubah film (create & update). */
require_once __DIR__ . '/../includes/functions.php';
wajib_admin();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$film = ['judul' => '', 'genre' => '', 'durasi' => '', 'rating_usia' => 'SU', 'sinopsis' => '', 'sutradara' => '', 'status' => 'tayang', 'poster' => null];

if ($id) {
    $st = $pdo->prepare('SELECT * FROM films WHERE id = ?');
    $st->execute([$id]);
    $ada = $st->fetch();
    if (!$ada) {
        flash('error', 'Film tidak ditemukan.');
        redirect('admin/film.php');
    }
    $film = $ada;
}

$ratings = ['SU', 'R13+', 'D17+', 'D21+'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $data = [
        'judul'       => trim($_POST['judul'] ?? ''),
        'genre'       => trim($_POST['genre'] ?? ''),
        'durasi'      => (int) ($_POST['durasi'] ?? 0),
        'rating_usia' => $_POST['rating_usia'] ?? 'SU',
        'sinopsis'    => trim($_POST['sinopsis'] ?? ''),
        'sutradara'   => trim($_POST['sutradara'] ?? ''),
        'status'      => $_POST['status'] ?? 'tayang',
    ];
    $film = array_merge($film, $data);

    $err = [];
    if ($data['judul'] === '' || mb_strlen($data['judul']) > 150)   $err[] = 'Judul wajib diisi (maks. 150 karakter).';
    if ($data['genre'] === '' || mb_strlen($data['genre']) > 80)    $err[] = 'Genre wajib diisi (maks. 80 karakter).';
    if ($data['durasi'] < 1 || $data['durasi'] > 600)               $err[] = 'Durasi harus 1-600 menit.';
    if (!in_array($data['rating_usia'], $ratings, true))            $err[] = 'Rating usia tidak valid.';
    if ($data['sinopsis'] === '')                                   $err[] = 'Sinopsis wajib diisi.';
    if (mb_strlen($data['sutradara']) > 100)                        $err[] = 'Nama sutradara maks. 100 karakter.';
    if (!in_array($data['status'], ['tayang', 'segera'], true))     $err[] = 'Status tidak valid.';

    $poster_baru = null;
    if (!$err) {
        try {
            $poster_baru = upload_poster('poster');
        } catch (RuntimeException $ex) {
            $err[] = $ex->getMessage();
        }
    }

    if (!$err) {
        $sut = $data['sutradara'] !== '' ? $data['sutradara'] : null;
        if ($id) {
            $poster_final = $poster_baru ?? $film['poster'];
            $pdo->prepare(
                'UPDATE films SET judul=?, genre=?, durasi=?, rating_usia=?, sinopsis=?, sutradara=?, status=?, poster=? WHERE id=?'
            )->execute([$data['judul'], $data['genre'], $data['durasi'], $data['rating_usia'], $data['sinopsis'], $sut, $data['status'], $poster_final, $id]);
            if ($poster_baru && !empty($ada['poster'])) {
                hapus_poster($ada['poster']);
            }
            flash('sukses', 'Film berhasil diperbarui.');
        } else {
            $pdo->prepare(
                'INSERT INTO films (judul, genre, durasi, rating_usia, sinopsis, sutradara, status, poster) VALUES (?,?,?,?,?,?,?,?)'
            )->execute([$data['judul'], $data['genre'], $data['durasi'], $data['rating_usia'], $data['sinopsis'], $sut, $data['status'], $poster_baru]);
            flash('sukses', 'Film berhasil ditambahkan.');
        }
        redirect('admin/film.php');
    }
    foreach ($err as $m) flash('error', $m);
}

$judul = $id ? 'Ubah Film' : 'Tambah Film';
$menu_aktif = 'film';
require __DIR__ . '/../includes/admin_header.php';
?>
<form class="kartu form-sedang" method="post" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $id ?>">
  <div class="field"><label for="judul">Judul film</label>
    <input type="text" id="judul" name="judul" maxlength="150" required value="<?= e($film['judul']) ?>"></div>
  <div class="baris-2">
    <div class="field"><label for="genre">Genre</label>
      <input type="text" id="genre" name="genre" maxlength="80" required value="<?= e($film['genre']) ?>" placeholder="Aksi, Drama, Horor…"></div>
    <div class="field"><label for="durasi">Durasi (menit)</label>
      <input type="number" id="durasi" name="durasi" min="1" max="600" required value="<?= e((string) $film['durasi']) ?>"></div>
  </div>
  <div class="baris-2">
    <div class="field"><label for="rating_usia">Rating usia</label>
      <select id="rating_usia" name="rating_usia">
        <?php foreach ($ratings as $r): ?>
          <option value="<?= e($r) ?>" <?= $film['rating_usia'] === $r ? 'selected' : '' ?>><?= e($r) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div class="field"><label for="status">Status</label>
      <select id="status" name="status">
        <option value="tayang" <?= $film['status'] === 'tayang' ? 'selected' : '' ?>>Sedang tayang</option>
        <option value="segera" <?= $film['status'] === 'segera' ? 'selected' : '' ?>>Segera tayang</option>
      </select></div>
  </div>
  <div class="field"><label for="sutradara">Sutradara (opsional)</label>
    <input type="text" id="sutradara" name="sutradara" maxlength="100" value="<?= e((string) $film['sutradara']) ?>"></div>
  <div class="field"><label for="sinopsis">Sinopsis</label>
    <textarea id="sinopsis" name="sinopsis" required><?= e($film['sinopsis']) ?></textarea></div>
  <div class="field"><label for="poster">Poster (JPG/PNG/WEBP, maks. 2 MB)</label>
    <input type="file" id="poster" name="poster" accept="image/jpeg,image/png,image/webp">
    <?php if ($film['poster']): ?>
      <div class="bantuan">Poster saat ini (kosongkan input untuk mempertahankan):</div>
      <img id="posterPreview" src="<?= e(url('uploads/' . $film['poster'])) ?>" alt="Poster saat ini">
    <?php else: ?>
      <img id="posterPreview" alt="Pratinjau poster" hidden>
    <?php endif; ?>
  </div>
  <div class="aksi">
    <button class="btn" type="submit">Simpan</button>
    <a class="btn btn-ghost" href="<?= e(url('admin/film.php')) ?>">Batal</a>
  </div>
</form>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
