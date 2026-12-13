-- =====================================================
--  xx2 - Database Pemesanan Tiket Bioskop
--  Import file ini lewat phpMyAdmin atau:
--  mysql -u root < database.sql
-- =====================================================

CREATE DATABASE IF NOT EXISTS xx2_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE xx2_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS pemesanan_kursi, pemesanan, jadwal, kursi, studios, films, users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------- USERS (admin & visitor terdaftar) ----------
CREATE TABLE users (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama       VARCHAR(100) NOT NULL,
  username   VARCHAR(50)  NOT NULL UNIQUE,
  email      VARCHAR(120) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,              -- hash (password_hash), bukan plaintext
  role       ENUM('admin','visitor') NOT NULL DEFAULT 'visitor',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- FILMS ----------
CREATE TABLE films (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  judul       VARCHAR(150) NOT NULL,
  genre       VARCHAR(80)  NOT NULL,
  durasi      SMALLINT UNSIGNED NOT NULL,        -- menit
  rating_usia VARCHAR(5)   NOT NULL DEFAULT 'SU', -- SU, R13+, D17+, D21+
  sinopsis    TEXT NOT NULL,
  sutradara   VARCHAR(100) NULL,
  poster      VARCHAR(255) NULL,                 -- nama file di folder uploads/
  status      ENUM('tayang','segera') NOT NULL DEFAULT 'tayang',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- STUDIOS ----------
CREATE TABLE studios (
  id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama   VARCHAR(50) NOT NULL,
  tipe   ENUM('Regular','Premium','Gold Class') NOT NULL DEFAULT 'Regular',
  baris  TINYINT UNSIGNED NOT NULL,
  kolom  TINYINT UNSIGNED NOT NULL
) ENGINE=InnoDB;

-- ---------- KURSI (per studio) ----------
CREATE TABLE kursi (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  studio_id   INT UNSIGNED NOT NULL,
  kode        VARCHAR(6) NOT NULL,               -- contoh: A1, C7
  baris_label CHAR(1) NOT NULL,
  nomor       TINYINT UNSIGNED NOT NULL,
  status      ENUM('aktif','rusak') NOT NULL DEFAULT 'aktif',
  UNIQUE KEY uq_kursi (studio_id, kode),
  CONSTRAINT fk_kursi_studio FOREIGN KEY (studio_id) REFERENCES studios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- JADWAL TAYANG ----------
CREATE TABLE jadwal (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  film_id   INT UNSIGNED NOT NULL,
  studio_id INT UNSIGNED NOT NULL,
  tanggal   DATE NOT NULL,
  jam       TIME NOT NULL,
  harga     INT UNSIGNED NOT NULL,
  CONSTRAINT fk_jadwal_film   FOREIGN KEY (film_id)   REFERENCES films(id)   ON DELETE CASCADE,
  CONSTRAINT fk_jadwal_studio FOREIGN KEY (studio_id) REFERENCES studios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- PEMESANAN ----------
CREATE TABLE pemesanan (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode       VARCHAR(10) NOT NULL UNIQUE,
  user_id    INT UNSIGNED NULL,                  -- NULL = pemesan tanpa akun
  jadwal_id  INT UNSIGNED NOT NULL,
  nama       VARCHAR(100) NOT NULL,
  email      VARCHAR(120) NOT NULL,
  telepon    VARCHAR(20)  NOT NULL,
  total      INT UNSIGNED NOT NULL,
  status     ENUM('aktif','dibatalkan') NOT NULL DEFAULT 'aktif',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pesan_user   FOREIGN KEY (user_id)   REFERENCES users(id)  ON DELETE SET NULL,
  CONSTRAINT fk_pesan_jadwal FOREIGN KEY (jadwal_id) REFERENCES jadwal(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- KURSI YANG DIPESAN ----------
-- UNIQUE (jadwal_id, kursi_id) mencegah kursi yang sama dipesan dua kali
CREATE TABLE pemesanan_kursi (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pemesanan_id INT UNSIGNED NOT NULL,
  jadwal_id    INT UNSIGNED NOT NULL,
  kursi_id     INT UNSIGNED NOT NULL,
  UNIQUE KEY uq_kursi_jadwal (jadwal_id, kursi_id),
  CONSTRAINT fk_pk_pesan  FOREIGN KEY (pemesanan_id) REFERENCES pemesanan(id) ON DELETE CASCADE,
  CONSTRAINT fk_pk_jadwal FOREIGN KEY (jadwal_id)    REFERENCES jadwal(id)    ON DELETE CASCADE,
  CONSTRAINT fk_pk_kursi  FOREIGN KEY (kursi_id)     REFERENCES kursi(id)     ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
--  DATA CONTOH
--  (akun admin dibuat lewat generateUser.php)
-- =====================================================

INSERT INTO studios (nama, tipe, baris, kolom) VALUES
  ('Studio 1', 'Regular',    6, 10),
  ('Studio 2', 'Premium',    5, 8),
  ('Studio 3', 'Gold Class', 4, 6);

-- Buat kursi otomatis (A1, A2, ... sesuai baris x kolom studio)
INSERT INTO kursi (studio_id, kode, baris_label, nomor, status)
SELECT s.id, CONCAT(CHAR(64 + r.n), c.n), CHAR(64 + r.n), c.n, 'aktif'
FROM studios s
JOIN (SELECT 1 n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6
      UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10 UNION SELECT 11 UNION SELECT 12
      UNION SELECT 13 UNION SELECT 14 UNION SELECT 15) r ON r.n <= s.baris
JOIN (SELECT 1 n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6
      UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10 UNION SELECT 11 UNION SELECT 12
      UNION SELECT 13 UNION SELECT 14 UNION SELECT 15 UNION SELECT 16 UNION SELECT 17
      UNION SELECT 18 UNION SELECT 19 UNION SELECT 20) c ON c.n <= s.kolom;

INSERT INTO films (id, judul, genre, durasi, rating_usia, sinopsis, sutradara, status) VALUES
(1, '3726 MDPL',
 'Petualangan, Drama, Romantis', 94, 'R13+',
 'Rangga dan Andini menjalani perjalanan menuju puncak Gunung Rinjani yang mempertemukan mereka dengan berbagai konflik dan perasaan.',
 'Fajar Bustomi', 'tayang'),

(2, 'Sara: Pulang Untuk Berdamai',
 'Drama', 99, 'D17+',
 'Sara kembali ke kampung halaman untuk menghadiri pemakaman ayahnya dan berusaha membangun kembali hubungan dengan ibunya.',
 'Ismail Basbeth', 'tayang'),

(3, 'Ebenezer: A Christmas Carol',
 'Drama, Fantasi, Horor', 115, 'R13+',
 'Seorang pria menjalani perjalanan supernatural menghadapi masa lalu, masa kini, dan masa depannya.',
 'Ti West', 'tayang'),

(4, 'Ghost Soldier',
 'Aksi, Kriminal, Thriller', 90, 'R13+',
 'Seorang mantan anggota pasukan khusus berusaha melindungi warga desa dari ancaman sebuah perusahaan besar.',
 'William Eubank', 'tayang'),

(5, 'Hajatan Setan',
 'Horor, Thriller, Drama', 99, 'D17+',
 'Sebuah hajatan menyimpan rahasia mengerikan yang membawa sebuah keluarga ke dalam peristiwa berbahaya.',
 'Eko Kristianto, Drias', 'tayang'),

(6, 'Avengers: Doomsday',
 'Aksi, Petualangan, Superhero, Fiksi Ilmiah', 150, 'R13+',
 'Para pahlawan dari berbagai semesta harus bersatu menghadapi ancaman besar dari Doctor Doom.',
 'Anthony Russo, Joe Russo', 'segera'),

(7, 'Dune: Part Three',
 'Fiksi Ilmiah, Petualangan', 150, 'R13+',
 'Paul Atreides menghadapi berbagai ancaman dan konspirasi selama masa pemerintahannya sebagai Kaisar.',
 'Denis Villeneuve', 'segera');

-- Jadwal contoh: dibuat relatif terhadap tanggal import
INSERT INTO jadwal (film_id, studio_id, tanggal, jam, harga) VALUES
(1, 1, CURDATE(),                  '13:00:00', 40000),
(1, 1, CURDATE() + INTERVAL 1 DAY, '19:00:00', 40000),
(2, 2, CURDATE(),                  '15:30:00', 55000),
(2, 3, CURDATE() + INTERVAL 1 DAY, '18:00:00', 90000),
(3, 1, CURDATE(),                  '16:00:00', 45000),
(3, 2, CURDATE() + INTERVAL 2 DAY, '20:00:00', 55000),
(4, 1, CURDATE() + INTERVAL 1 DAY, '21:00:00', 45000),
(4, 3, CURDATE(),                  '20:30:00', 90000),
(5, 2, CURDATE() + INTERVAL 1 DAY, '21:00:00', 55000),
(5, 1, CURDATE() + INTERVAL 2 DAY, '19:30:00', 45000);