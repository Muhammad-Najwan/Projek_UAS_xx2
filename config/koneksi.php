<?php
/**
 * Konfigurasi koneksi database (MySQL via PDO).
 * Sesuaikan dengan server lokal Anda (XAMPP / Laragon default: root tanpa password).
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'xx2_db');
define('DB_USER', 'root');
define('DB_PASS', '');

/**
 * Kunci rahasia untuk membuka generateUser.php (pembuatan akun admin).
 * GANTI nilai ini sebelum project dikumpulkan / dipublikasikan.
 */
define('ADMIN_SETUP_KEY', 'xx2-setup-2026');

// BASE_URL (alamat web folder project) - lihat config/base_url.php bila CSS tidak termuat
require_once __DIR__ . '/base_url.php';

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Koneksi database gagal. Pastikan MySQL aktif dan database <b>xx2_db</b> sudah diimport dari database.sql.');
}
