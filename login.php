<?php
/** Login visitor (opsional). Admin memakai admin/login.php. */
require_once __DIR__ . '/includes/functions.php';

if (is_visitor_login()) redirect('index.php');
if (is_admin()) redirect('admin/index.php');

$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $username = trim($_POST['username'] ?? '');
    $pass     = (string) ($_POST['password'] ?? '');

    $st = $pdo->prepare('SELECT * FROM users WHERE (username = ? OR email = ?) AND role = "visitor" LIMIT 1');
    $st->execute([$username, $username]);
    $u = $st->fetch();

    if ($u && password_verify($pass, $u['password'])) {
        proses_login($u);
        flash('sukses', 'Selamat datang kembali, ' . $u['nama'] . '!');
        redirect('index.php');
    }
    usleep(300000); // perlambat tebak-tebakan password
    flash('error', 'Username/email atau password salah.');
}

$judul = 'Masuk';
require __DIR__ . '/includes/header.php';
?>
<form class="kartu form-sempit" method="post">
  <h1>Masuk</h1>
  <?= csrf_field() ?>
  <div class="field"><label for="username">Username atau email</label>
    <input type="text" id="username" name="username" required autocomplete="username" value="<?= e($username) ?>"></div>
  <div class="field"><label for="password">Password</label>
    <input type="password" id="password" name="password" required autocomplete="current-password"></div>
  <button class="btn btn-blok" type="submit">Masuk</button>
  <p class="muted kecil tengah">Belum punya akun? <a href="<?= e(url('register.php')) ?>">Daftar</a></p>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
