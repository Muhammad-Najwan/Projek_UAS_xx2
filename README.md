# xx2 Cinema — Web Pemesanan Tiket Bioskop

Proyek UAS Pemrograman Web Dasar (UINSI Samarinda, Ganjil 2026–2027).
Dibuat dengan **HTML5, CSS3, JavaScript, PHP Native, dan MySQL** (tanpa framework, tanpa Bootstrap/Tailwind).

## Cara menjalankan (XAMPP / Laragon)

1. Salin folder `xx2` ke `htdocs` (XAMPP) atau `www` (Laragon).
2. Nyalakan Apache dan MySQL.
3. Import `database.sql` lewat phpMyAdmin (database `xx2_db` dibuat otomatis).
4. Cek `config/koneksi.php` (default: user `root`, password kosong).
5. Buka `http://localhost/xx2/generateUser.php`, buat akun admin pertama (tanpa kunci)
   Admin berikutnya hanya bisa dibuat oleh admin yang login, atau dengan kunci setup (`ADMIN_SETUP_KEY` di `config/koneksi.php`, default `xx2-setup-2026` — ganti).
6. Login admin di `http://localhost/xx2/admin/login.php`.
7. Setelah admin dibuat, **hapus `generateUser.php`** dari server.

## Fitur

### Visitor (tanpa wajib login)
- Beranda: hero film, pencarian judul, filter genre, daftar *Sedang Tayang* / *Segera Tayang*
- Detail film + jadwal tayang per tanggal
- Pilih kursi pada denah studio (maks. 8 kursi), isi data pemesan, dapat kode booking
- E-tiket (bisa dicetak) dan halaman *Cek Tiket* berdasarkan kode booking
- Daftar/login akun visitor (opsional) untuk melihat riwayat pesanan

### Admin
- Login / logout, dashboard statistik
- CRUD **Film** (termasuk upload poster)
- CRUD **Jadwal tayang** (cek bentrok studio + jam)
- CRUD **Studio** (kursi dibuat otomatis) + kelola **kursi** (aktif / rusak)
- Kelola **Pemesanan** (cari, batalkan, hapus) dan daftar **Pengguna**

## Struktur folder

```
xx2/
├── index.php          Beranda visitor
├── film.php           Detail film + jadwal
├── pesan.php          Pilih kursi & pesan
├── tiket.php          E-tiket
├── cek_tiket.php      Cek tiket via kode
├── login.php / register.php / logout.php / riwayat.php   Akun visitor (opsional)
├── generateUser.php   Pembuatan akun admin
├── database.sql       Skema + data contoh
├── admin/             Panel admin (login, dashboard, film, jadwal, studio, kursi, pemesanan, pengguna)
├── includes/          functions.php, header/footer visitor & admin
├── config/koneksi.php Koneksi PDO + konfigurasi
├── assets/css, assets/js
└── uploads/           Poster film
```

## Keamanan
- Password disimpan dengan `password_hash()` (bukan plaintext), diperiksa dengan `password_verify()`
- Semua halaman admin dilindungi `wajib_admin()` (cek sesi + role)
- Semua query memakai PDO *prepared statement* (anti SQL injection)
- Output di-escape dengan `htmlspecialchars` (anti XSS)
- Token CSRF di setiap form POST; hapus/ubah data hanya lewat POST oleh admin
- Validasi input di server; upload poster dicek tipe & ukuran, folder `uploads/` menolak eksekusi PHP
- Kursi tidak bisa dipesan ganda: `UNIQUE (jadwal_id, kursi_id)` + transaksi database
