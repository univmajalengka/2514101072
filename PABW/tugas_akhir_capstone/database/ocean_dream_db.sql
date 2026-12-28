-- Skema database Ocean Dream Samudra Ancol untuk MySQL / MariaDB (XAMPP)
-- Harga paket dan jam pertunjukan di bawah ini adalah data contoh simulasi
-- yang dapat diubah langsung melalui halaman Panel Kelola (kelola.php).

CREATE DATABASE IF NOT EXISTS `ocean_dream_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `ocean_dream_db`;

CREATE TABLE IF NOT EXISTS `paket_wisata` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_paket` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(140) NOT NULL,
  `kategori` VARCHAR(60) NOT NULL,
  `deskripsi` TEXT NOT NULL,
  `fasilitas` TEXT NOT NULL,
  `harga_weekday` INT UNSIGNED NOT NULL,
  `harga_weekend` INT UNSIGNED NOT NULL,
  `min_pengunjung` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `durasi` VARCHAR(80) NOT NULL DEFAULT '1 Hari Kunjungan',
  `gambar` VARCHAR(255) NOT NULL DEFAULT 'images/gambar-03.jpg',
  `is_unggulan` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  `urutan` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_paket_slug` (`slug`),
  KEY `idx_paket_status_urutan` (`status`, `urutan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `jadwal_pertunjukan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_wahana` VARCHAR(120) NOT NULL,
  `kategori` VARCHAR(60) NOT NULL,
  `jam_weekday` VARCHAR(120) NOT NULL,
  `jam_weekend` VARCHAR(120) NOT NULL,
  `lokasi_area` VARCHAR(120) NOT NULL,
  `deskripsi` TEXT NOT NULL,
  `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  `urutan` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_jadwal_status_urutan` (`status`, `urutan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `reservasi` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_booking` VARCHAR(32) NOT NULL,
  `paket_id` INT UNSIGNED NULL,
  `nama_paket_snapshot` VARCHAR(120) NOT NULL,
  `nama_pengunjung` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `telepon` VARCHAR(30) NOT NULL,
  `tanggal_kunjungan` DATE NOT NULL,
  `tipe_hari` ENUM('weekday', 'weekend') NOT NULL,
  `jumlah_pengunjung` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `harga_satuan` INT UNSIGNED NOT NULL,
  `total_harga` BIGINT UNSIGNED NOT NULL,
  `catatan` VARCHAR(255) NOT NULL DEFAULT '',
  `status` ENUM('menunggu', 'dikonfirmasi', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'menunggu',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_kode_booking` (`kode_booking`),
  KEY `idx_reservasi_tanggal` (`tanggal_kunjungan`),
  KEY `idx_reservasi_status` (`status`),
  CONSTRAINT `fk_reservasi_paket`
    FOREIGN KEY (`paket_id`) REFERENCES `paket_wisata` (`id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `paket_wisata`
  (`nama_paket`, `slug`, `kategori`, `deskripsi`, `fasilitas`, `harga_weekday`, `harga_weekend`, `min_pengunjung`, `durasi`, `gambar`, `is_unggulan`, `status`, `urutan`)
VALUES
  (
    'Paket Reguler Samudra',
    'paket-reguler-samudra',
    'Jelajah',
    'Tiket kunjungan harian untuk menikmati seluruh pertunjukan satwa laut dan area akuarium Ocean Dream Samudra.',
    'Akses penuh kawasan Ocean Dream Samudra\nMenonton Dolphin Show dan Sea Lion Show sesuai jadwal\nKunjungan area kolam penguin dan akuarium utama',
    110000,
    140000,
    1,
    '1 Hari Kunjungan',
    'images/gambar-01.jpg',
    0,
    'aktif',
    1
  ),
  (
    'Paket Keluarga Bahari',
    'paket-keluarga-bahari',
    'Keluarga',
    'Pilihan hemat untuk kunjungan bersama keluarga agar bisa menikmati wahana edukasi satwa laut dalam satu rangkaian hari.',
    'Berlaku untuk kunjungan rombongan kecil keluarga\nAkses area kolam penguin, akuarium besar, dan pertunjukan satwa\nPrioritas informasi titik kumpul dan jadwal pertunjukan\nDokumentasi bebas di area foto kawasan Samudra',
    95000,
    125000,
    4,
    '1 Hari Kunjungan (Min. 4 Orang)',
    'images/gambar-03.jpg',
    1,
    'aktif',
    2
  ),
  (
    'Paket Edukasi Rombongan',
    'paket-edukasi-rombongan',
    'Edukasi',
    'Dirancang untuk sekolah, kampus, atau komunitas yang ingin mengikuti wisata belajar mengenai konservasi satwa air.',
    'Tarif khusus rombongan sekolah dan komunitas\nSesi pertunjukan edukatif lumba-lumba dan singa laut\nAkses Underwater Theater dan Animal Educational Show\nPanduan rute kunjungan edukasi kawasan Samudra',
    85000,
    110000,
    15,
    '1 Hari Kunjungan (Min. 15 Orang)',
    'images/gambar-06.jpg',
    0,
    'aktif',
    3
  ),
  (
    'Paket Jelajah dan Suvenir',
    'paket-jelajah-dan-suvenir',
    'Jelajah',
    'Menggabungkan tiket jelajah seluruh wahana dengan cenderamata boneka satwa laut dari toko suvenir kawasan Samudra.',
    'Akses penuh seluruh area pertunjukan dan akuarium\nWaktu jelajah bebas sepanjang jam operasional\nTermasuk 1 voucher penukaran suvenir boneka satwa laut pilihan',
    165000,
    195000,
    1,
    '1 Hari Kunjungan + Suvenir',
    'images/gambar-05.jpg',
    0,
    'aktif',
    4
  )
ON DUPLICATE KEY UPDATE
  `nama_paket` = VALUES(`nama_paket`);

INSERT INTO `jadwal_pertunjukan`
  (`nama_wahana`, `kategori`, `jam_weekday`, `jam_weekend`, `lokasi_area`, `deskripsi`, `status`, `urutan`)
SELECT * FROM (
  SELECT 'Dolphin Show' AS nama_wahana, 'Pertunjukan Satwa' AS kategori, '11:00, 14:30 WIB' AS jam_weekday, '10:30, 13:30, 16:00 WIB' AS jam_weekend, 'Pentas Lumba-lumba' AS lokasi_area, 'Pertunjukan edukasi yang memperkenalkan perilaku, kecerdasan, dan pelestarian lumba-lumba kepada pengunjung.' AS deskripsi, 'aktif' AS status, 1 AS urutan
  UNION ALL
  SELECT 'Sea Lion Show', 'Pertunjukan Satwa', '10:15, 13:45 WIB', '10:00, 13:00, 15:15 WIB', 'Panggung Singa Laut', 'Atraksi interaktif singa laut yang menampilkan ketangkasan serta penjelasan singkat mengenai habitat aslinya.', 'aktif', 2
  UNION ALL
  SELECT 'Underwater Theater', 'Teater Bawah Laut', '12:00, 15:15 WIB', '11:30, 14:15, 16:30 WIB', 'Gedung Teater Bawah Air', 'Pertunjukan bertema kehidupan bawah laut yang disaksikan langsung melalui dinding kaca akuarium berukuran besar.', 'aktif', 3
  UNION ALL
  SELECT 'Scorpion Pirates', 'Wahana Permainan', '13:00 WIB', '12:30, 15:45 WIB', 'Arena Petualangan', 'Wahana dan pertunjukan bertema petualangan laut yang menghadirkan aksi panggung dan efek air.', 'aktif', 4
  UNION ALL
  SELECT 'Animal Educational Show', 'Edukasi Satwa', '10:45, 14:00 WIB', '11:00, 14:45 WIB', 'Panggung Edukasi Samudra', 'Sesi edukasi terbuka mengenai beragam satwa air dan cara menjaga ekosistem pesisir untuk anak dan keluarga.', 'aktif', 5
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `jadwal_pertunjukan` LIMIT 1);
