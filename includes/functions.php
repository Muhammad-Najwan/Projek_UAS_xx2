<?php
/**
 * Fungsi bantu bersama: sesi, keamanan (CSRF, escape), autentikasi, format.
 */
require_once __DIR__ . '/../config/koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

date_default_timezone_set('Asia/Makassar');

/* ---------- Output aman ---------- */
function e(?string $teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/* ---------- Flash message ---------- */
function flash(string $tipe, string $pesan): void
{
    $_SESSION['flash'][] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function tampilkan_flash(): void
{
    foreach ($_SESSION['flash'] ?? [] as $f) {
        echo '<div class="alert alert-' . e($f['tipe']) . '">' . e($f['pesan']) . '</div>';
    }
    unset($_SESSION['flash']);
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Hentikan request POST yang tidak membawa token CSRF yang valid. */
function csrf_cek(): void
{
    $kirim = $_POST['csrf'] ?? '';
    if (!is_string($kirim) || !hash_equals($_SESSION['csrf'] ?? '', $kirim)) {
        http_response_code(419);
        exit('Sesi formulir tidak valid. Silakan kembali dan muat ulang halaman.');
    }
}

/* ---------- Autentikasi & hak akses ---------- */
function user_login(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool
{
    return (user_login()['role'] ?? '') === 'admin';
}

function is_visitor_login(): bool
{
    return (user_login()['role'] ?? '') === 'visitor';
}

/** Halaman admin: hanya untuk role admin. Selain itu diarahkan ke login admin. */
function wajib_admin(): void
{
    if (!is_admin()) {
        flash('error', 'Silakan login sebagai admin untuk mengakses halaman tersebut.');
        redirect('admin/login.php');
    }
}

function wajib_visitor_login(): void
{
    if (!is_visitor_login()) {
        flash('error', 'Silakan login terlebih dahulu.');
        redirect('login.php');
    }
}

function proses_login(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'   => (int) $user['id'],
        'nama' => $user['nama'],
        'role' => $user['role'],
    ];
}

function proses_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/* ---------- Format ---------- */
function rupiah(int|float $angka): string
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function tanggal_id(string $tgl): string
{
    $hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($tgl);
    return $hari[(int) date('w', $t)] . ', ' . date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
}

function jam_pendek(string $jam): string
{
    return substr($jam, 0, 5);
}

/** Jadwal dianggap sudah lewat bila waktu mulai < sekarang. */
function jadwal_lewat(string $tanggal, string $jam): bool
{
    return strtotime($tanggal . ' ' . $jam) < time();
}

function kode_booking(PDO $pdo): string
{
    $huruf = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // tanpa O/0/I/1 agar mudah dibaca
    do {
        $kode = '';
        for ($i = 0; $i < 8; $i++) {
            $kode .= $huruf[random_int(0, strlen($huruf) - 1)];
        }
        $cek = $pdo->prepare('SELECT COUNT(*) FROM pemesanan WHERE kode = ?');
        $cek->execute([$kode]);
    } while ($cek->fetchColumn() > 0);
    return $kode;
}

/* ---------- Poster film ---------- */
/**
 * Proses upload poster. Mengembalikan nama file baru, null bila tidak ada upload,
 * atau melempar RuntimeException bila file tidak valid.
 */
function upload_poster(string $field): ?string
{
    if (empty($_FILES[$field]['name']) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload poster gagal. Coba lagi.');
    }
    if ($f['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Ukuran poster maksimal 2 MB.');
    }
    $info = @getimagesize($f['tmp_name']);
    $izin = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($izin[$info[2]])) {
        throw new RuntimeException('Poster harus berupa gambar JPG, PNG, atau WEBP.');
    }
    $nama = 'poster_' . bin2hex(random_bytes(8)) . '.' . $izin[$info[2]];
    if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/../uploads/' . $nama)) {
        throw new RuntimeException('Poster tidak dapat disimpan di folder uploads/.');
    }
    return $nama;
}

function hapus_poster(?string $nama): void
{
    if ($nama && preg_match('/^poster_[a-f0-9]+\.(jpg|png|webp)$/', $nama)) {
        $path = __DIR__ . '/../uploads/' . $nama;
        if (is_file($path)) {
            unlink($path);
        }
    }
}

/** Tag gambar poster, atau placeholder bergradasi bila belum ada poster. */
function poster_html(array $film, string $kelas = ''): string
{
    if (!empty($film['poster'])) {
        return '<img class="poster ' . e($kelas) . '" src="' . e(url('uploads/' . $film['poster'])) . '" alt="Poster ' . e($film['judul']) . '" loading="lazy">';
    }
    $hue = crc32($film['judul']) % 360;
    return '<div class="poster poster-ph ' . e($kelas) . '" style="--h:' . $hue . '"><span>' . e($film['judul']) . '</span></div>';
}
