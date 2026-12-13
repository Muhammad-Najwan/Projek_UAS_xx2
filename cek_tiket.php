<?php
/** Cek tiket dengan kode booking (untuk pemesan tanpa akun). */
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $kode = strtoupper(trim($_POST['kode'] ?? ''));
    if (preg_match('/^[A-Z0-9]{8}$/', $kode)) {
        redirect('tiket.php?kode=' . $kode);
    }
    flash('error', 'Kode booking terdiri dari 8 huruf/angka.');
}

$judul = 'Cek Tiket';
require __DIR__ . '/includes/header.php';
?>
<form class="kartu form-sempit" method="post">
  <h1>Cek Tiket</h1>
  <p class="muted">Masukkan kode booking yang Anda terima setelah memesan.</p>
  <?= csrf_field() ?>
  <div class="field">
    <label for="kode">Kode booking</label>
    <input type="text" id="kode" name="kode" maxlength="8" required autocomplete="off" style="text-transform:uppercase;letter-spacing:3px">
  </div>
  <button class="btn btn-blok" type="submit">Lihat Tiket</button>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
