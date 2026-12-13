<?php
/** Pendaftaran akun visitor (opsional, untuk menyimpan riwayat pesanan). */
require_once __DIR__ . '/includes/functions.php';

if (user_login()) {
    redirect('index.php');
}

$in = ['nama' => '', 'username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $in['nama']     = trim($_POST['nama'] ?? '');
    $in['username'] = trim($_POST['username'] ?? '');
    $in['email']    = trim($_POST['email'] ?? '');
    $pass           = (string) ($_POST['password'] ?? '');
    $konfirmasi     = (string) ($_POST['konfirmasi'] ?? '');

    $err = [];
    if ($in['nama'] === '' || mb_strlen($in['nama']) > 100)          $err[] = 'Nama wajib diisi (maks. 100 karakter).';
    if (!preg_match('/^[a-zA-Z0-9_]{4,30}$/', $in['username']))      $err[] = 'Username 4-30 karakter: huruf, angka, atau underscore.';
    if (!filter_var($in['email'], FILTER_VALIDATE_EMAIL))            $err[] = 'Format email tidak valid.';
    if (strlen($pass) < 6)                                           $err[] = 'Password minimal 6 karakter.';
    if ($pass !== $konfirmasi)                                       $err[] = 'Konfirmasi password tidak cocok.';

    if (!$err) {
        $cek = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ? OR email = ?');
        $cek->execute([$in['username'], $in['email']]);
        if ($cek->fetchColumn() > 0) {
            $err[] = 'Username atau email sudah terdaftar.';
        }
    }

    if (!$err) {
        $ins = $pdo->prepare('INSERT INTO users (nama, username, email, password, role) VALUES (?,?,?,?, "visitor")');
        $ins->execute([$in['nama'], $in['username'], $in['email'], password_hash($pass, PASSWORD_DEFAULT)]);
        flash('sukses', 'Akun berhasil dibuat. Silakan masuk.');
        redirect('login.php');
    }
    foreach ($err as $m) flash('error', $m);
}

$judul = 'Daftar Akun';
require __DIR__ . '/includes/header.php';
?>
<form class="kartu form-sempit" method="post" novalidate>
  <h1>Daftar Akun</h1>
  <p class="muted">Akun bersifat opsional. Anda tetap bisa memesan tiket tanpa login.</p>
  <?= csrf_field() ?>
  <div class="field"><label for="nama">Nama lengkap</label>
    <input type="text" id="nama" name="nama" maxlength="100" required value="<?= e($in['nama']) ?>"></div>
  <div class="field"><label for="username">Username</label>
    <input type="text" id="username" name="username" maxlength="30" required autocomplete="username" value="<?= e($in['username']) ?>"></div>
  <div class="field"><label for="email">Email</label>
    <input type="email" id="email" name="email" maxlength="120" required value="<?= e($in['email']) ?>"></div>
  <div class="field"><label for="password">Password</label>
    <input type="password" id="password" name="password" minlength="6" required autocomplete="new-password"></div>
  <div class="field"><label for="konfirmasi">Ulangi password</label>
    <input type="password" id="konfirmasi" name="konfirmasi" minlength="6" required autocomplete="new-password"></div>
  <button class="btn btn-blok" type="submit">Daftar</button>
  <p class="muted kecil tengah">Sudah punya akun? <a href="<?= e(url('login.php')) ?>">Masuk</a></p>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
