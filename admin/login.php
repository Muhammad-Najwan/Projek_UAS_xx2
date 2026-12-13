<?php
/** Login admin. Hanya akun dengan role "admin" yang diterima. */
require_once __DIR__ . '/../includes/functions.php';

if (is_admin()) redirect('admin/index.php');

$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $username = trim($_POST['username'] ?? '');
    $pass     = (string) ($_POST['password'] ?? '');

    $st = $pdo->prepare('SELECT * FROM users WHERE (username = ? OR email = ?) AND role = "admin" LIMIT 1');
    $st->execute([$username, $username]);
    $u = $st->fetch();

    if ($u && password_verify($pass, $u['password'])) {
        if (password_needs_rehash($u['password'], PASSWORD_DEFAULT)) {
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
                ->execute([password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
        }
        proses_login($u);
        redirect('admin/index.php');
    }
    usleep(300000);
    flash('error', 'Username atau password admin salah.');
}

$judul = 'Login Admin';
require __DIR__ . '/../includes/header.php';
?>
<form class="kartu form-sempit" method="post">
  <h1>Login Admin</h1>
  <p class="muted">Khusus pengelola xx2.</p>
  <?= csrf_field() ?>
  <div class="field"><label for="username">Username atau email</label>
    <input type="text" id="username" name="username" required autocomplete="username" value="<?= e($username) ?>"></div>
  <div class="field"><label for="password">Password</label>
    <input type="password" id="password" name="password" required autocomplete="current-password"></div>
  <button class="btn btn-blok" type="submit">Masuk</button>
<?php require __DIR__ . '/../includes/footer.php'; ?>
