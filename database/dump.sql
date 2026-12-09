-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               8.0.45 - MySQL Community Server - GPL
-- Server OS:                    Win64
-- HeidiSQL Version:             12.1.0.6537
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Dumping database structure for db_logbook_magang
DROP DATABASE IF EXISTS `db_logbook_magang`;
CREATE DATABASE IF NOT EXISTS `db_logbook_magang` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `db_logbook_magang`;

-- Dumping structure for table db_logbook_magang.logbook_kegiatan
DROP TABLE IF EXISTS `logbook_kegiatan`;
CREATE TABLE IF NOT EXISTS `logbook_kegiatan` (
  `id` int NOT NULL AUTO_INCREMENT,
  `mahasiswa_id` int NOT NULL,
  `mentor_id` int DEFAULT NULL,
  `tanggal_kegiatan` date NOT NULL,
  `judul_aktivitas` varchar(150) NOT NULL,
  `deskripsi_pekerjaan` text NOT NULL,
  `kategori_kompetensi` varchar(80) NOT NULL,
  `durasi_jam` int NOT NULL,
  `status_validasi` enum('pending','disetujui_mentor','revisi','terverifikasi_dosen') NOT NULL DEFAULT 'pending',
  `catatan_reviewer` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status_validasi`),
  KEY `idx_tanggal` (`tanggal_kegiatan`),
  KEY `fk_logbook_mahasiswa` (`mahasiswa_id`),
  KEY `fk_logbook_mentor` (`mentor_id`),
  CONSTRAINT `fk_logbook_mahasiswa` FOREIGN KEY (`mahasiswa_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_logbook_mentor` FOREIGN KEY (`mentor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table db_logbook_magang.logbook_kegiatan: ~2 rows (approximately)
INSERT INTO `logbook_kegiatan` (`id`, `mahasiswa_id`, `mentor_id`, `tanggal_kegiatan`, `judul_aktivitas`, `deskripsi_pekerjaan`, `kategori_kompetensi`, `durasi_jam`, `status_validasi`, `catatan_reviewer`, `created_at`, `updated_at`) VALUES
	(1, 1, 2, '2026-12-07', 'Perancangan Skema Database Shift', 'Membuat ERD dan relasi foreign key modul absensi produksi', 'Database Engineering', 8, 'terverifikasi_dosen', 'Dokumentasi ERD sudah sesuai standar.', '2026-12-09 03:52:06', '2026-12-09 03:52:06'),
	(2, 1, 2, '2026-12-08', 'Integrasi REST API Modul Produksi', 'Menghubungkan endpoint GET dan POST menggunakan Retrofit', 'Mobile Development', 7, 'disetujui_mentor', 'Lanjutkan ke pengujian error handling.', '2026-12-09 03:52:06', '2026-12-09 03:52:06');

-- Dumping structure for table db_logbook_magang.users
DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `nim_nip` varchar(30) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('mahasiswa','mentor','dosen') NOT NULL DEFAULT 'mahasiswa',
  `instansi_mitra` varchar(120) DEFAULT NULL,
  `api_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nim_nip` (`nim_nip`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table db_logbook_magang.users: ~3 rows (approximately)
INSERT INTO `users` (`id`, `nama`, `nim_nip`, `email`, `password_hash`, `role`, `instansi_mitra`, `api_token`, `created_at`) VALUES
	(1, 'Gilang Pratama', '202404001', 'gilang@mhs.pei.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mahasiswa', 'PT Indo-Rama Synthetics Tbk', 'c6dbf4bbfb4dd4ea7e15a641c31cb04254d9a957e380aa1327cb595840dff2ee', '2026-12-09 03:52:06'),
	(2, 'Budi Santoso, S.T.', 'MTR-202601', 'budi.mentor@indorama.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mentor', 'PT Indo-Rama Synthetics Tbk', NULL, '2026-12-09 03:52:06'),
	(3, 'Musawarman, S.Kom., M.M.S.I.', '0412128205', 'dosen@pei.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'dosen', 'Politeknik Enjinering Indorama', NULL, '2026-12-09 03:52:06');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
