<?php
/**
 * generateUser.php - Pembuatan akun ADMIN xx2.
 *
 * Aturan akses:
 *   - Belum ada admin sama sekali  -> halaman terbuka (setup pertama kali), tanpa kunci.
 *   - Sudah ada admin              -> hanya bisa dipakai oleh admin yang sedang login,
 *                                     atau siapa pun yang tahu ADMIN_SETUP_KEY (config/koneksi.php).
 *
 * Akun yang dibuat selalu berrole "admin". Akun visitor dibuat lewat register.php.
 * Password disimpan sebagai hash (password_hash), bukan plaintext.
 * Setelah selesai, sebaiknya file ini dihapus dari server produksi.
 */
require_once __DIR__ . '/includes/functions.php';

$total_admin = (int) $pdo->query('SELECT COUNT(*) FROM users WHERE role = "admin"')->fetchColumn();
$setup_awal  = $total_admin === 0;
$butuh_kunci = !$setup_awal && !is_admin();

$in = ['nama' => '', 'username' => '', 'email' => ''];
$dibuat = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $in['nama']     = trim($_POST['nama'] ?? '');
    $in['username'] = trim($_POST['username'] ?? '');
    $in['email']    = trim($_POST['email'] ?? '');
    $pass           = (string) ($_POST['password'] ?? '');
    $konfirmasi     = (string) ($_POST['konfirmasi'] ?? '');
    $kunci          = (string) ($_POST['kunci'] ?? '');

    $err = [];
    if ($butuh_kunci && !hash_equals(ADMIN_SETUP_KEY, $kunci))       $err[] = 'Kunci setup salah.';
    if ($in['nama'] === '' || mb_strlen($in['nama']) > 100)          $err[] = 'Nama wajib diisi (maks. 100 karakter).';
    if (!preg_match('/^[a-zA-Z0-9_]{4,30}$/', $in['username']))      $err[] = 'Username 4-30 karakter: huruf, angka, atau underscore.';
    if (!filter_var($in['email'], FILTER_VALIDATE_EMAIL))            $err[] = 'Format email tidak valid.';
    if (strlen($pass) < 8)                                           $err[] = 'Password admin minimal 8 karakter.';
    if ($pass !== $konfirmasi)                                       $err[] = 'Konfirmasi password tidak cocok.';

    if (!$err) {
        $cek = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ? OR email = ?');
        $cek->execute([$in['username'], $in['email']]);
        if ($cek->fetchColumn() > 0) $err[] = 'Username atau email sudah terdaftar.';
    }

    if (!$err) {
        $pdo->prepare('INSERT INTO users (nama, username, email, password, role) VALUES (?,?,?,?, "admin")')
            ->execute([$in['nama'], $in['username'], $in['email'], password_hash($pass, PASSWORD_DEFAULT)]);
        $dibuat = $in;
        $in = ['nama' => '', 'username' => '', 'email' => ''];
        $total_admin++;
        $setup_awal = false;
    } else {
        usleep(300000);
        foreach ($err as $m) flash('error', $m);
    }
}

$daftar_admin = $pdo->query('SELECT nama, username, email, created_at FROM users WHERE role = "admin" ORDER BY created_at')->fetchAll();

$judul = 'Generate Admin';
require __DIR__ . '/includes/header.php';
?>
<div class="form-sedang" style="margin-inline:auto">
  <h1>Generate Akun Admin</h1>

  <?php if ($dibuat): ?>
    <div class="alert alert-sukses">
      Akun admin <strong><?= e($dibuat['username']) ?></strong> (<?= e($dibuat['nama']) ?>) berhasil dibuat.
      <a href="<?= e(url('admin/login.php')) ?>">Masuk ke panel admin →</a>
    </div>
  <?php endif; ?>

  <?php if ($setup_awal): ?>
    <p class="alert alert-info">Belum ada akun admin. Buat akun admin pertama Anda di bawah ini.</p>
  <?php elseif ($butuh_kunci): ?>
    <p class="alert alert-info">Sudah ada <?= $total_admin ?> akun admin. Untuk menambah admin baru, masukkan kunci setup atau
      <a href="<?= e(url('admin/login.php')) ?>">login sebagai admin</a> terlebih dahulu.</p>
  <?php else: ?>
    <p class="muted">Anda login sebagai admin, kunci setup tidak diperlukan.</p>
  <?php endif; ?>

  <form class="kartu" method="post" novalidate autocomplete="off">
    <?= csrf_field() ?>
    <div class="field"><label for="nama">Nama lengkap</label>
      <input type="text" id="nama" name="nama" maxlength="100" required value="<?= e($in['nama']) ?>"></div>
    <div class="baris-2">
      <div class="field"><label for="username">Username</label>
        <input type="text" id="username" name="username" maxlength="30" required value="<?= e($in['username']) ?>">
        <div class="bantuan">4-30 karakter: huruf, angka, underscore.</div></div>
      <div class="field"><label for="email">Email</label>
        <input type="email" id="email" name="email" maxlength="120" required value="<?= e($in['email']) ?>"></div>
    </div>
    <div class="baris-2">
      <div class="field"><label for="password">Password</label>
        <input type="password" id="password" name="password" minlength="8" required autocomplete="new-password">
        <div class="bantuan">Minimal 8 karakter.</div></div>
      <div class="field"><label for="konfirmasi">Ulangi password</label>
        <input type="password" id="konfirmasi" name="konfirmasi" minlength="8" required autocomplete="new-password"></div>
    </div>
    <?php if ($butuh_kunci): ?>
      <div class="field"><label for="kunci">Kunci setup</label>
        <input type="password" id="kunci" name="kunci" required>
        <div class="bantuan">Nilai <code>ADMIN_SETUP_KEY</code> di <code>config/koneksi.php</code>.</div></div>
    <?php endif; ?>
    <button class="btn btn-blok" type="submit">Buat Akun Admin</button>
  </form>

  <?php if ($daftar_admin): ?>
    <h2 style="margin-top:2rem">Admin terdaftar (<?= count($daftar_admin) ?>)</h2>
    <div class="tabel-wrap"><table>
      <thead><tr><th>Nama</th><th>Username</th><th>Email</th><th>Dibuat</th></tr></thead>
      <tbody>
      <?php foreach ($daftar_admin as $a): ?>
        <tr>
          <td><?= e($a['nama']) ?></td>
          <td><?= e($a['username']) ?></td>
          <td><?= e($a['email']) ?></td>
          <td class="muted"><?= e(date('d/m/Y H:i', strtotime($a['created_at']))) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>

  <p class="alert alert-info kecil" style="margin-top:1.5rem">
    Setelah akun admin selesai dibuat, hapus <code>generateUser.php</code> dari server agar tidak bisa diakses orang lain.
  </p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
