-- =====================================================
-- DATABASE: tirta_musi
-- Sistem Pengaduan Layanan Air Bersih Kota Palembang
-- Data demonstrasi aplikasi layanan pengaduan.
--
-- Cara impor:
--   mysql -u root -p < database.sql
-- atau impor lewat phpMyAdmin (tab Import).
--
-- AKUN DEMO (password semua akun: password)
--   Warga      : 10293847 (Budi Santoso), 10293848 (Siti Aminah),
--                10293849 (Riki), 10293850 (Dedi Kurniawan),
--                10293851 (Lia Anggraini)
--   Petugas    : andi (Andi Saputra), rina (Rina Marlina), robi (Robi Ramadan)
--   Koordinator: hendra (Hendra Wijaya)
-- =====================================================

DROP DATABASE IF EXISTS tirta_musi;
CREATE DATABASE tirta_musi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tirta_musi;

-- ---------- TABEL MASTER ----------

CREATE TABLE wilayah (
  id_wilayah INT AUTO_INCREMENT PRIMARY KEY,
  kode       VARCHAR(10)  NOT NULL UNIQUE,
  nama       VARCHAR(100) NOT NULL,
  aktif      TINYINT(1)   NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE kategori (
  id_kategori INT AUTO_INCREMENT PRIMARY KEY,
  kode        VARCHAR(10)  NOT NULL UNIQUE,
  nama        VARCHAR(100) NOT NULL,
  aktif       TINYINT(1)   NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- ---------- PENGGUNA (warga, petugas, koordinator) ----------

CREATE TABLE pengguna (
  id_pengguna   INT AUTO_INCREMENT PRIMARY KEY,
  akun          VARCHAR(20)  NOT NULL UNIQUE,   -- ID Rekening PDAM (warga) / username (staf)
  password      VARCHAR(255) NOT NULL,          -- hash password_hash()
  nama_simulasi VARCHAR(100) NOT NULL,
  peran         ENUM('warga','petugas','koordinator') NOT NULL,
  aktif         TINYINT(1)   NOT NULL DEFAULT 1,
  id_wilayah    INT NULL,                       -- hanya untuk warga
  alamat        VARCHAR(255) NULL,              -- hanya untuk warga
  FOREIGN KEY (id_wilayah) REFERENCES wilayah(id_wilayah)
) ENGINE=InnoDB;

-- ---------- PENGADUAN ----------

CREATE TABLE pengaduan (
  id_pengaduan  INT AUTO_INCREMENT PRIMARY KEY,
  nomor_aduan   VARCHAR(20) NOT NULL UNIQUE,    -- format ADU-YYYYMMDD-XXX
  id_warga      INT NOT NULL,
  id_kategori   INT NOT NULL,
  id_wilayah    INT NOT NULL,
  id_petugas    INT NULL,                       -- NULL = belum ditugaskan
  uraian        TEXT NOT NULL,
  status        ENUM('Diajukan','Diproses','Selesai','Ditolak') NOT NULL DEFAULT 'Diajukan',
  waktu_masuk   DATETIME NOT NULL,
  waktu_selesai DATETIME NULL,
  FOREIGN KEY (id_warga)    REFERENCES pengguna(id_pengguna),
  FOREIGN KEY (id_petugas)  REFERENCES pengguna(id_pengguna),
  FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori),
  FOREIGN KEY (id_wilayah)  REFERENCES wilayah(id_wilayah)
) ENGINE=InnoDB;

-- ---------- RIWAYAT TINDAK LANJUT ----------

CREATE TABLE tindak_lanjut (
  id_tindak_lanjut INT AUTO_INCREMENT PRIMARY KEY,
  id_pengaduan     INT NOT NULL,
  id_pengguna      INT NOT NULL,                -- pengguna yang mencatat (warga, petugas, atau koordinator)
  status           ENUM('Diajukan','Diproses','Selesai','Ditolak') NOT NULL,
  catatan          TEXT NOT NULL,
  waktu            DATETIME NOT NULL,
  FOREIGN KEY (id_pengaduan) REFERENCES pengaduan(id_pengaduan) ON DELETE CASCADE,
  FOREIGN KEY (id_pengguna)  REFERENCES pengguna(id_pengguna)
) ENGINE=InnoDB;

-- =====================================================
-- DATA AWAL
-- =====================================================

INSERT INTO wilayah (id_wilayah, kode, nama) VALUES
(1, 'WLY-01', 'Ilir Timur I'),
(2, 'WLY-02', 'Seberang Ulu I'),
(3, 'WLY-03', 'Sako'),
(4, 'WLY-04', 'Kemuning');

INSERT INTO kategori (id_kategori, kode, nama) VALUES
(1, 'KTG-01', 'Air Tidak Mengalir'),
(2, 'KTG-02', 'Air Keruh atau Berbau'),
(3, 'KTG-03', 'Dugaan Pipa Bocor');

-- Hash bcrypt untuk password "password"
SET @pw = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

INSERT INTO pengguna (id_pengguna, akun, password, nama_simulasi, peran, id_wilayah, alamat) VALUES
(1, '10293847', @pw, 'Budi Santoso',     'warga', 1, 'Jl. Letkol Iskandar No. 45, RT 02 RW 01'),
(2, '10293848', @pw, 'Siti Aminah',      'warga', 3, 'Jl. Siaran Blok C No. 08'),
(3, '10293849', @pw, 'Riki',             'warga', 1, 'Jl. Kapten A. Rivai No. 12, RT 04 RW 02'),
(4, '10293850', @pw, 'Dedi Kurniawan',   'warga', 2, 'Jl. Kolonel Atmo No. 21, RT 01 RW 03'),
(5, '10293851', @pw, 'Lia Anggraini',    'warga', 4, 'Jl. Kemuning Raya No. 10, RT 03 RW 05'),
(6, 'andi',     @pw, 'Andi Saputra',     'petugas',     NULL, NULL),
(7, 'rina',     @pw, 'Rina Marlina',     'petugas',     NULL, NULL),
(8, 'robi',     @pw, 'Robi Ramadan',     'petugas',     NULL, NULL),
(9, 'hendra',   @pw, 'Hendra Wijaya',    'koordinator', NULL, NULL);

INSERT INTO pengaduan (id_pengaduan, nomor_aduan, id_warga, id_kategori, id_wilayah, id_petugas, uraian, status, waktu_masuk, waktu_selesai) VALUES
(1,  'ADU-20261128-003', 1, 1, 1, NULL, 'Air keran di rumah mati total sejak pagi pukul 06.00 WIB, padahal meteran air tidak terkunci dan tagihan bulan ini sudah lunas.', 'Diajukan', '2026-11-28 14:30:00', NULL),
(2,  'ADU-20261127-002', 2, 3, 3, 6,    'Air merembes dari sambungan pipa di depan rumah sejak dua hari lalu.', 'Diproses', '2026-11-27 08:30:00', NULL),
(3,  'ADU-20261120-001', 3, 2, 1, 7,    'Air dari keran berwarna keruh dan berbau kurang sedap sejak tiga hari terakhir.', 'Selesai', '2026-11-20 08:00:00', '2026-11-22 15:15:00'),
(4,  'ADU-20261126-002', 1, 1, 1, 6,    'Aliran air di rumah mengecil drastis dan berhenti mengalir sejak subuh tadi, mohon segera diperbaiki.', 'Ditolak', '2026-11-26 09:15:00', NULL),
(5,  'ADU-20261125-004', 4, 2, 2, 7,    'Air keruh kecokelatan saat pagi hari, mohon diperiksa.', 'Diproses', '2026-11-25 10:20:00', NULL),
(6,  'ADU-20261124-005', 5, 1, 4, 8,    'Aliran air ke rumah kecil sejak dua hari terakhir.', 'Diproses', '2026-11-24 13:45:00', NULL),
(7,  'ADU-20261105-001', 1, 1, 1, 6,    'Keran di dapur tidak mengalir.', 'Selesai', '2026-11-05 09:00:00', '2026-11-07 10:00:00'),
(8,  'ADU-20261106-002', 2, 3, 3, 6,    'Pipa di belakang rumah bocor.', 'Selesai', '2026-11-06 10:00:00', '2026-11-09 11:00:00'),
(9,  'ADU-20261108-003', 3, 2, 1, 7,    'Air berbau tidak sedap.', 'Selesai', '2026-11-08 08:30:00', '2026-11-11 09:00:00'),
(10, 'ADU-20261110-004', 4, 1, 2, 7,    'Debit air sangat kecil.', 'Selesai', '2026-11-10 13:00:00', '2026-11-14 16:00:00'),
(11, 'ADU-20261112-005', 5, 3, 4, 8,    'Sambungan pipa di depan rumah bocor.', 'Selesai', '2026-11-12 07:45:00', '2026-11-13 12:00:00'),
(12, 'ADU-20261114-006', 1, 2, 1, 7,    'Air keruh setelah hujan.', 'Selesai', '2026-11-14 11:00:00', '2026-11-16 10:00:00'),
(13, 'ADU-20261117-007', 2, 1, 3, 6,    'Air tidak mengalir pada siang hari.', 'Selesai', '2026-11-17 09:30:00', '2026-11-20 09:30:00'),
(14, 'ADU-20261119-008', 4, 3, 2, 8,    'Dugaan pipa bocor di halaman rumah.', 'Ditolak', '2026-11-19 15:00:00', NULL),
(15, 'ADU-20261122-009', 5, 1, 4, NULL, 'Air tidak mengalir sejak kemarin malam.', 'Diajukan', '2026-11-22 10:00:00', NULL);

INSERT INTO tindak_lanjut (id_pengaduan, id_pengguna, status, catatan, waktu) VALUES
(2,  6, 'Diproses', 'Petugas sudah menuju lokasi untuk pemeriksaan sambungan pipa di depan rumah pelanggan.', '2026-11-28 09:00:00'),
(3,  7, 'Diproses', 'Pemeriksaan awal selesai, petugas sedang mengambil sampel air untuk diuji di lapangan.', '2026-11-20 11:20:00'),
(3,  7, 'Selesai',  'Ditemukan endapan pada tandon dan pipa pembagi. Tandon dibersihkan dan aliran air kembali jernih.', '2026-11-22 15:15:00'),
(4,  6, 'Ditolak',  'Alasan Penolakan: Lokasi pelanggan di Kecamatan Ilir Timur I sedang masuk jadwal pemeliharaan dan pengurasan bak distribusi utama pada tanggal 26 November 2026 pukul 05.00 - 15.00 WIB. Aliran air akan normal kembali setelah pengerjaan selesai.', '2026-11-26 10:05:00'),
(5,  7, 'Diproses', 'Petugas sedang melakukan pengecekan instalasi di lokasi pelanggan.', '2026-11-25 11:00:00'),
(6,  8, 'Diproses', 'Petugas sudah dijadwalkan ke lokasi untuk pengecekan meteran.', '2026-11-24 14:30:00'),
(7,  6, 'Diproses', 'Petugas menuju lokasi untuk pemeriksaan meteran dan katup distribusi.', '2026-11-05 14:00:00'),
(8,  6, 'Diproses', 'Petugas sudah di lokasi untuk pemeriksaan kebocoran pipa belakang rumah.', '2026-11-06 15:30:00'),
(9,  7, 'Diproses', 'Petugas memeriksa kualitas air dan melakukan pengurasan pipa di jaringan sekitar.', '2026-11-08 11:00:00'),
(10, 7, 'Diproses', 'Petugas mengecek tekanan pipa utama dan menyetel valve distribusi.', '2026-11-11 09:00:00'),
(11, 8, 'Diproses', 'Petugas menyiapkan klem perbaikan dan penggantian fitting sambungan pipa.', '2026-11-12 10:30:00'),
(12, 7, 'Diproses', 'Petugas melakukan pembilasan (flushing) pipa jaringan pasca hujan.', '2026-11-14 14:00:00'),
(13, 6, 'Diproses', 'Petugas memantau fluktuasi tekanan air pada jam puncak di lokasi pelanggan.', '2026-11-17 14:00:00'),
(14, 8, 'Ditolak',  'Alasan Penolakan: Aduan duplikat dengan laporan yang sedang ditangani.', '2026-11-19 16:10:00');

-- Catat status awal setiap aduan pada waktu pengajuan.
INSERT INTO tindak_lanjut (id_pengaduan, id_pengguna, status, catatan, waktu)
SELECT pg.id_pengaduan, pg.id_warga, 'Diajukan', 'Aduan diajukan oleh warga.', pg.waktu_masuk
FROM pengaduan pg
WHERE NOT EXISTS (
  SELECT 1
  FROM tindak_lanjut tl
  WHERE tl.id_pengaduan = pg.id_pengaduan
    AND tl.id_pengguna = pg.id_warga
    AND tl.status = 'Diajukan'
    AND tl.catatan = 'Aduan diajukan oleh warga.'
);

-- Catat riwayat penugasan untuk aduan yang sudah memiliki petugas.
INSERT INTO tindak_lanjut (id_pengaduan, id_pengguna, status, catatan, waktu)
SELECT pg.id_pengaduan, 9, 'Diajukan',
       CONCAT('Aduan ditugaskan kepada petugas ', p.nama_simulasi, '.'),
       DATE_ADD(pg.waktu_masuk, INTERVAL 15 MINUTE)
FROM pengaduan pg
JOIN pengguna p ON p.id_pengguna = pg.id_petugas
WHERE pg.id_petugas IS NOT NULL;

-- Tindak lanjut "Selesai" untuk aduan selesai lainnya (id 7 - 13)
INSERT INTO tindak_lanjut (id_pengaduan, id_pengguna, status, catatan, waktu)
SELECT id_pengaduan, id_petugas, 'Selesai', 'Penanganan lapangan telah selesai dan aliran air kembali normal.', waktu_selesai
FROM pengaduan
WHERE status = 'Selesai' AND id_pengaduan BETWEEN 7 AND 13;

