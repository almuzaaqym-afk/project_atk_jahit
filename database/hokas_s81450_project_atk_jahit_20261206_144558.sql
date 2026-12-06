-- MySQL dump 10.13  Distrib 8.4.13, for Linux (x86_64)
--
-- Host: localhost    Database: hokas_s81450_project_atk_jahit
-- ------------------------------------------------------
-- Server version	8.4.13

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `admin`
--

DROP TABLE IF EXISTS `admin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admin` (
  `id_admin` int NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `role` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'admin',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_admin`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin`
--

LOCK TABLES `admin` WRITE;
/*!40000 ALTER TABLE `admin` DISABLE KEYS */;
INSERT INTO `admin` VALUES (1,'Owner','admin@gmail.com','$2y$12$xcsEaxiaa1JktepCFadmperN3RoTdqJWpwxnFhcixDNwpFv6Edx9G','Owner','2026-09-24 07:08:31'),(10,'admin2','admin2@gmail.com','$2y$10$wQ0Ia3jOPhNFInc8optCrObzmRGpNZfXOxc/K459vZeqfSco79DJS','Asisten','2026-11-10 23:58:24');
/*!40000 ALTER TABLE `admin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `admin_log_aktivitas`
--

DROP TABLE IF EXISTS `admin_log_aktivitas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admin_log_aktivitas` (
  `id_log` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_admin` int DEFAULT NULL,
  `nama_admin` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `modul` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `aktivitas` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `detail` text COLLATE utf8mb4_unicode_ci,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_log`),
  KEY `idx_log_waktu` (`created_at`),
  KEY `idx_log_admin` (`id_admin`),
  KEY `idx_log_modul` (`modul`),
  KEY `idx_log_aktivitas` (`aktivitas`)
) ENGINE=InnoDB AUTO_INCREMENT=154 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin_log_aktivitas`
--

LOCK TABLES `admin_log_aktivitas` WRITE;
/*!40000 ALTER TABLE `admin_log_aktivitas` DISABLE KEYS */;
INSERT INTO `admin_log_aktivitas` VALUES (54,1,'Owner','produk','Tambah Produk','Menambahkan produk \"Benang Jahit\" (ID: 23). Jumlah varian: 17.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 19:04:05'),(55,1,'Owner','produk','Tambah Produk','Menambahkan produk \"Jarum Jahit\" (ID: 24). Produk tanpa varian.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 19:06:39'),(56,1,'Owner','produk','Tambah Produk','Menambahkan produk \"Kapur Jahit\" (ID: 25). Jumlah varian: 4.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 19:10:52'),(57,1,'Owner','produk','Edit Produk','Mengubah produk \"Benang Jahit\" menjadi \"Benang Jahit\" (ID: 23). Jumlah varian setelah diedit: 17.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 19:11:20'),(58,1,'Owner','produk','Tambah Produk','Menambahkan produk \"Gunting Benang\" (ID: 26). Produk tanpa varian.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 19:14:25'),(59,1,'Owner','produk','Tambah Produk','Menambahkan produk \"Gunting Bahan\" (ID: 27). Produk tanpa varian.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 19:15:46'),(60,1,'Owner','produk','Tambah Produk','Menambahkan produk \"Meteran Kain\" (ID: 28). Produk tanpa varian.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 19:18:03'),(61,1,'Owner','produk','Tambah Produk','Menambahkan produk \"Pendedel Benang\" (ID: 29). Produk tanpa varian.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 19:19:07'),(62,1,'Owner','produk','Tambah Produk','Menambahkan produk \"Jarum Pentul\" (ID: 30). Jumlah varian: 2.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 19:22:16'),(63,1,'Owner','produk','Tambah Produk','Menambahkan produk \"Rader Tracing Wheel / Alat Pola Jahit Gerigi & Bulat\" (ID: 31). Jumlah varian: 2.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 19:25:44'),(64,1,'Owner','produk','Tambah Produk','Menambahkan produk \"Pensil Kapur / Pensil Bahan\" (ID: 32). Jumlah varian: 6.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 19:32:20'),(65,1,'Owner','produk','Edit Produk','Mengubah produk \"Gunting Benang\" menjadi \"Gunting Benang\" (ID: 26). Produk tanpa varian.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:11:40'),(66,1,'Owner','produk','Edit Produk','Mengubah produk \"Kapur Jahit\" menjadi \"Kapur Jahit\" (ID: 25). Jumlah varian setelah diedit: 4.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:13:16'),(67,1,'Owner','produk','Tambah Produk','Menambahkan produk \"Pulpen JOYKO\" (ID: 33). Jumlah varian: 3.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:18:42'),(68,1,'Owner','produk','Tambah Produk','Menambahkan produk \"Pensil 2b JOYKO\" (ID: 34). Produk tanpa varian.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:21:17'),(69,1,'Owner','produk','Tambah Produk','Menambahkan produk \"Penghapus JOYKO\" (ID: 35). Produk tanpa varian.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:22:29'),(70,1,'Owner','produk','Tambah Produk','Menambahkan produk \"Penggaris 30cm BUTTERFLY\" (ID: 36). Produk tanpa varian.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:23:59'),(71,1,'Owner','produk','Tambah Produk','Menambahkan produk \"Buku Tulis Campus\" (ID: 37). Produk tanpa varian.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:26:02'),(72,1,'Owner','produk','Tambah Produk','Menambahkan produk \"JOYKO Gunting Scissors Stainless Steel SC-828~848\" (ID: 38). Jumlah varian: 3.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:29:43'),(73,1,'Owner','produk','Tambah Produk','Menambahkan produk \"Stapler JOYKO\" (ID: 39). Produk tanpa varian.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:31:51'),(74,1,'Owner','produk','Tambah Produk','Menambahkan produk \"JOYKO Staples Isi Stapler Refill Stapler\" (ID: 40). Jumlah varian: 2.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:35:29'),(75,1,'Owner','stok','Perbarui Stok Varian','Memperbarui stok varian produk \"Benang Jahit\" (ID: 23). Total stok varian aktif: 0 → 1000. Varian \"Hitam\" (ID: 4): stok 0 → 100; stok minimum 0 → 12; lokasi/rak - → -. | Varian \"Putih\" (ID: 5): stok 0 → 100; stok minimum 0 → 12; lokasi/rak - → -. | Varian \"Dongker / Navy\" (ID: 6): stok 0 → 100; stok minimum 0 → 12; lokasi/rak - → -. | Varian \"Merah Tua\" (ID: 7): stok 0 → 50; stok minimum 0 → 6; lokasi/rak - → -. | Varian \"Merah Terang\" (ID: 8): stok 0 → 50; stok minimum 0 → 6; lokasi/rak - → -. | Varian \"Coklat Tua\" (ID: 9): stok 0 → 50; stok minimum 0 → 6; lokasi/rak - → -. | Varian \"Coklat Muda\" (ID: 10): stok 0 → 50; stok minimum 0 → 6; lokasi/rak - → -. | Varian \"Kuning\" (ID: 11): stok 0 → 50; stok minimum 0 → 6; lokasi/rak - → -. | Varian \"Hijau Tua\" (ID: 12): stok 0 → 50; stok minimum 0 → 6; lokasi/rak - → -. | Varian \"Hijau Muda\" (ID: 13): stok 0 → 50; stok minimum 0 → 6; lokasi/rak - → -. | Varian \"Biru Muda\" (ID: 14): stok 0 → 50; stok minimum 0 → 6; lokasi/rak - → -. | Varian \"Cream\" (ID: 15): stok 0 → 50; stok minimum 0 → 6; lokasi/rak - → -. | Varian \"Pink\" (ID: 16): stok 0 → 50; stok minimum 0 → 6; lokasi/rak - → -. | Varian \"Ungu\" (ID: 17): stok 0 → 50; stok minimum 0 → 6; lokasi/rak - → -. | Varian \"Orange\" (ID: 18): stok 0 → 50; stok minimum 0 → 6; lokasi/rak - → -. | Varian \"Abu-abu Muda\" (ID: 19): stok 0 → 50; stok minimum 0 → 6; lokasi/rak - → -. | Varian \"Abu-abu Tua\" (ID: 20): stok 0 → 50; stok minimum 0 → 6; lokasi/rak - → -.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:45:47'),(76,1,'Owner','stok','Perbarui Stok','Produk \"Buku Tulis Campus\" (ID: 37). Stok: 0 → 12; stok minimum: 0 → 5; lokasi/rak: - → -.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:46:21'),(77,1,'Owner','stok','Perbarui Stok','Produk \"Gunting Bahan\" (ID: 27). Stok: 0 → 12; stok minimum: 0 → 5; lokasi/rak: - → -.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:46:37'),(78,1,'Owner','stok','Perbarui Stok','Produk \"Gunting Benang\" (ID: 26). Stok: 0 → 24; stok minimum: 0 → 6; lokasi/rak: - → -.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:46:46'),(79,1,'Owner','stok','Perbarui Stok','Produk \"Jarum Jahit\" (ID: 24). Stok: 0 → 24; stok minimum: 0 → 6; lokasi/rak: - → -.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:46:54'),(80,1,'Owner','stok','Perbarui Stok Varian','Memperbarui stok varian produk \"Jarum Pentul\" (ID: 30). Total stok varian aktif: 0 → 36. Varian \"Hitam\" (ID: 25): stok 0 → 12; stok minimum 0 → 5; lokasi/rak - → -. | Varian \"Warna-warni\" (ID: 26): stok 0 → 24; stok minimum 0 → 5; lokasi/rak - → -.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:47:15'),(81,1,'Owner','stok','Perbarui Stok Varian','Memperbarui stok varian produk \"JOYKO Gunting Scissors Stainless Steel SC-828~848\" (ID: 38). Total stok varian aktif: 0 → 26. Varian \"SC-828\" (ID: 38): stok 0 → 10; stok minimum 0 → 3; lokasi/rak - → -. | Varian \"SC-838\" (ID: 39): stok 0 → 8; stok minimum 0 → 3; lokasi/rak - → -. | Varian \"SC-848\" (ID: 40): stok 0 → 8; stok minimum 0 → 3; lokasi/rak - → -.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:47:45'),(82,1,'Owner','stok','Perbarui Stok Varian','Memperbarui stok varian produk \"JOYKO Staples Isi Stapler Refill Stapler\" (ID: 40). Total stok varian aktif: 0 → 48. Varian \"No. 10-1M\" (ID: 41): stok 0 → 24; stok minimum 0 → 5; lokasi/rak - → -. | Varian \"No. 10S\" (ID: 42): stok 0 → 24; stok minimum 0 → 5; lokasi/rak - → -.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:48:03'),(83,1,'Owner','stok','Perbarui Stok Varian','Memperbarui stok varian produk \"Kapur Jahit\" (ID: 25). Total stok varian aktif: 0 → 48. Varian \"Merah\" (ID: 21): stok 0 → 12; stok minimum 0 → 5; lokasi/rak - → -. | Varian \"Biru\" (ID: 22): stok 0 → 12; stok minimum 0 → 5; lokasi/rak - → -. | Varian \"Kuning\" (ID: 23): stok 0 → 12; stok minimum 0 → 5; lokasi/rak - → -. | Varian \"Putih\" (ID: 24): stok 0 → 12; stok minimum 0 → 5; lokasi/rak - → -.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:48:30'),(84,1,'Owner','stok','Perbarui Stok','Produk \"Meteran Kain\" (ID: 28). Stok: 0 → 24; stok minimum: 0 → 5; lokasi/rak: - → -.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:48:37'),(85,1,'Owner','stok','Perbarui Stok','Produk \"Pendedel Benang\" (ID: 29). Stok: 0 → 24; stok minimum: 0 → 5; lokasi/rak: - → -.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:48:45'),(86,1,'Owner','stok','Perbarui Stok','Produk \"Penggaris 30cm BUTTERFLY\" (ID: 36). Stok: 0 → 12; stok minimum: 0 → 3; lokasi/rak: - → -.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:48:52'),(87,1,'Owner','stok','Perbarui Stok','Produk \"Penghapus JOYKO\" (ID: 35). Stok: 0 → 24; stok minimum: 0 → 5; lokasi/rak: - → -.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:48:59'),(88,1,'Owner','stok','Perbarui Stok','Produk \"Pensil 2b JOYKO\" (ID: 34). Stok: 0 → 12; stok minimum: 0 → 3; lokasi/rak: - → -.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:49:06'),(89,1,'Owner','stok','Perbarui Stok Varian','Memperbarui stok varian produk \"Pensil Kapur / Pensil Bahan\" (ID: 32). Total stok varian aktif: 0 → 60. Varian \"Putih\" (ID: 29): stok 0 → 12; stok minimum 0 → 5; lokasi/rak - → -. | Varian \"Hitam\" (ID: 30): stok 0 → 12; stok minimum 0 → 5; lokasi/rak - → -. | Varian \"Biru\" (ID: 31): stok 0 → 12; stok minimum 0 → 5; lokasi/rak - → -. | Varian \"Hijau\" (ID: 32): stok 0 → 12; stok minimum 0 → 5; lokasi/rak - → -. | Varian \"Kuning\" (ID: 33): stok 0 → 12; stok minimum 0 → 0; lokasi/rak - → -.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:49:45'),(90,1,'Owner','stok','Perbarui Stok Varian','Memperbarui stok varian produk \"Pensil Kapur / Pensil Bahan\" (ID: 32). Total stok varian aktif: 60 → 72. Varian \"Kuning\" (ID: 33): stok 12 → 12; stok minimum 0 → 5; lokasi/rak - → -. | Varian \"Merah\" (ID: 34): stok 0 → 12; stok minimum 0 → 5; lokasi/rak - → -.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:50:07'),(91,1,'Owner','stok','Perbarui Stok Varian','Memperbarui stok varian produk \"Pulpen JOYKO\" (ID: 33). Total stok varian aktif: 0 → 36. Varian \"Hitam\" (ID: 35): stok 0 → 24; stok minimum 0 → 6; lokasi/rak - → -. | Varian \"Merah\" (ID: 37): stok 0 → 12; stok minimum 0 → 5; lokasi/rak - → -.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:50:24'),(92,1,'Owner','stok','Perbarui Stok Varian','Memperbarui stok varian produk \"Rader Tracing Wheel / Alat Pola Jahit Gerigi & Bulat\" (ID: 31). Total stok varian aktif: 0 → 24. Varian \"Gerigi\" (ID: 27): stok 0 → 12; stok minimum 0 → 5; lokasi/rak - → -. | Varian \"Bulat\" (ID: 28): stok 0 → 12; stok minimum 0 → 5; lokasi/rak - → -.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:50:37'),(93,1,'Owner','stok','Perbarui Stok','Produk \"Stapler JOYKO\" (ID: 39). Stok: 0 → 12; stok minimum: 0 → 5; lokasi/rak: - → -.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-10 20:50:45'),(94,1,'Owner','pesanan','Perbarui Status Pesanan','Mengubah status pesanan \"PS-20261110205334-42\" (ID pesanan: 23) dari \"Diproses\" menjadi \"Siap Diambil\".','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 06:27:17'),(95,1,'Owner','pesanan','Perbarui Status Pesanan','Mengubah status pesanan \"PS-20261110205334-42\" (ID pesanan: 23) dari \"Siap Diambil\" menjadi \"Selesai\".','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 06:27:21'),(96,1,'Owner','pesanan','Perbarui Status Pesanan','Mengubah status pesanan \"PS-20261111062641-93\" (ID pesanan: 24) dari \"Diproses\" menjadi \"Siap Diambil\".','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 06:33:30'),(97,1,'Owner','cs','Ambil Chat CS','Admin mengambil chat CS ID: 11, ID pelanggan: 7, status: Menunggu menjadi Dilayani.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 06:37:10'),(98,1,'Owner','voucher','Tambah Voucher','Menambahkan voucher ID: 5, kode: DISKON10KJLZ, nama: Diskon 10%, jenis diskon: Persen, nilai diskon: 10, status: Aktif.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 06:41:21'),(99,1,'Owner','produk','Tambah Produk','Menambahkan produk \"Tipe x cair\" (ID: 41). Produk tanpa varian.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 06:44:10'),(100,1,'Owner','produk','Edit Produk','Mengubah produk \"Tipe x cair\" menjadi \"Tipe x cair\" (ID: 41). Produk tanpa varian.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 06:45:11'),(101,1,'Owner','produk','Hapus Produk','Menghapus produk \"Tipe x cair\" (ID: 41).','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 06:45:21'),(102,1,'Owner','kategori','Tambah Kategori','Menambahkan kategori \"Bahan Menjahit\" (ID kategori: 9).','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 06:46:06'),(103,1,'Owner','kategori','Hapus Kategori','Menghapus kategori \"Bahan Menjahit\" (ID kategori: 9).','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 06:46:12'),(104,1,'Owner','stok','Perbarui Stok','Produk \"Buku Tulis Campus\" (ID: 37). Stok: 12 → 12; stok minimum: 5 → 5; lokasi/rak: - → -.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 06:47:12'),(105,1,'Owner','lokasi','Tambah Lokasi/Rak','Menambahkan lokasi/rak \"RAK ATK\" dengan kode rak Rak 001 (ID lokasi: 6).','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 06:48:10'),(106,1,'Owner','lokasi','Tambah Lokasi/Rak','Menambahkan lokasi/rak \"RAK Alat jahit\" dengan kode rak RAK 002 (ID lokasi: 7).','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 06:48:38'),(107,1,'Owner','lokasi','Tambah Lokasi/Rak','Menambahkan lokasi/rak \"Rak ATK\" dengan kode rak Rak 003 (ID lokasi: 8).','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 06:50:29'),(108,1,'Owner','supplier','Tambah Supplier','Menambahkan supplier \"CV Sumber JAYA\" (Kode: SUP001, ID: 5, Status: Aktif).','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 06:51:44'),(109,1,'Owner','supplier','Tambah Supplier','Menambahkan supplier \"SETIA JAYA ABADI\" (Kode: SUP002, ID: 6, Status: Aktif).','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 06:52:57'),(110,1,'Owner','pembelian','Tambah Pembelian','Membuat pembelian \"PB-20261111005353-8308\" (ID: 7, supplier: CV Sumber JAYA, tanggal: 2026-11-11, jumlah baris produk: 1, total: Rp 540.000,00, status: Draft).','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 06:53:53'),(111,1,'Owner','pembelian','Selesaikan Pembelian','Menyelesaikan pembelian \"PB-20261111005353-8308\" (ID: 7, status: Draft menjadi Selesai). Stok produk/varian telah diperbarui.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 06:53:59'),(112,1,'Owner','pembelian','Tambah Pembelian','Membuat pembelian \"PB-20261111005444-9832\" (ID: 8, supplier: SETIA JAYA ABADI, tanggal: 2026-11-11, jumlah baris produk: 1, total: Rp 250.000,00, status: Draft).','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 06:54:44'),(113,1,'Owner','pembelian','Selesaikan Pembelian','Menyelesaikan pembelian \"PB-20261111005444-9832\" (ID: 8, status: Draft menjadi Selesai). Stok produk/varian telah diperbarui.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-11 06:54:59'),(114,1,'Owner','banner','Tambah Banner','Menambahkan banner ID: 7, judul: PROMO AMBYAR, nama gambar: banner_20261120072115_520bf6a1.png, urutan: 1, status: Aktif.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-20 13:21:15'),(115,1,'Owner','banner','Edit Banner','Mengubah banner ID: 7. Judul: PROMO AMBYAR menjadi PROMO SPESIAL; status: Aktif menjadi Aktif; Gambar diganti dari banner_20261120072115_520bf6a1.png menjadi banner_20261120072305_f0c03022.png.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-20 13:23:05'),(116,1,'Owner','voucher','Tambah Voucher','Menambahkan voucher ID: 6, kode: DISKONR5C, nama: Diskon 100%, jenis diskon: Persen, nilai diskon: 100, status: Aktif.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-20 13:26:08'),(117,1,'Owner','banner','Tambah Banner','Menambahkan banner ID: 8, judul: PROMO AMBYAR, nama gambar: banner_20261120072802_5d34b383.png, urutan: 2, status: Aktif.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-20 13:28:02'),(118,1,'Owner','banner','Edit Banner','Mengubah banner ID: 8. Judul: PROMO AMBYAR menjadi PROMO AMBYAR; status: Aktif menjadi Tidak Aktif; Gambar tetap banner_20261120072802_5d34b383.png.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-20 13:30:02'),(119,1,'Owner','banner','Edit Banner','Mengubah banner ID: 8. Judul: PROMO AMBYAR menjadi PROMO AMBYAR; status: Tidak Aktif menjadi Aktif; Gambar tetap banner_20261120072802_5d34b383.png.','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','2026-11-20 13:30:16'),(120,1,'Owner','laporan','Ekspor Laporan PDF','Mengekspor LAPORAN STOK; jenis laporan: stok; Filter: Semua Produk | Data stok saat ini; nama file: laporan-stok-semua-2026-12-01.pdf.','10.20.45.1','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36','2026-12-01 11:30:04'),(121,1,'Owner','laporan','Ekspor Laporan PDF','Mengekspor LAPORAN PRODUK TERLARIS; jenis laporan: produk; Periode: 01-12-2026 s.d. 01-12-2026; nama file: laporan-produk-terlaris-2026-12-01-sd-2026-12-01.pdf.','10.20.45.1','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36','2026-12-01 11:30:57'),(122,1,'Owner','produk','Edit Produk','Mengubah produk \"Benang Jahit\" menjadi \"Benang Jahit\" (ID: 23). Jumlah varian setelah diedit: 17.','10.20.45.1','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36','2026-12-01 11:37:38'),(123,1,'Owner','produk','Edit Produk','Mengubah produk \"Benang Jahit\" menjadi \"Benang Jahit\" (ID: 23). Jumlah varian setelah diedit: 17.','10.20.45.1','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36','2026-12-01 11:47:21'),(124,1,'Owner','produk','Edit Produk','Mengubah produk \"Benang Jahit\" menjadi \"Benang Jahit\" (ID: 23). Jumlah varian setelah diedit: 17.','10.20.45.1','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36','2026-12-01 11:48:20'),(125,1,'Owner','banner','Edit Banner','Mengubah banner ID: 7. Judul: PROMO SPESIAL menjadi ㅤ; status: Aktif menjadi Aktif; Gambar diganti dari banner_20261120072305_f0c03022.png menjadi banner_20261201115254_25d5ef4b.jpg.','10.20.45.1','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36','2026-12-01 11:52:54'),(126,1,'Owner','banner','Edit Banner','Mengubah banner ID: 8. Judul: PROMO AMBYAR menjadi ㅤ; status: Aktif menjadi Aktif; Gambar diganti dari banner_20261120072802_5d34b383.png menjadi banner_20261201115327_292932e8.jpg.','10.20.45.1','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36','2026-12-01 11:53:27'),(127,1,'Owner','banner','Edit Banner','Mengubah banner ID: 8. Judul: ㅤ menjadi ㅤ; status: Aktif menjadi Aktif; Gambar tetap banner_20261201115327_292932e8.jpg.','10.20.45.1','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36','2026-12-01 11:54:13'),(128,1,'Owner','banner','Tambah Banner','Menambahkan banner ID: 9, judul: ㅤ, nama gambar: banner_20261201115520_443aef1e.jpg, urutan: 1, status: Aktif.','10.20.45.1','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36','2026-12-01 11:55:20'),(129,1,'Owner','banner','Edit Banner','Mengubah banner ID: 7. Judul: ㅤ menjadi ㅤ; status: Aktif menjadi Aktif; Gambar tetap banner_20261201115254_25d5ef4b.jpg.','10.20.45.1','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36','2026-12-01 11:55:30'),(130,1,'Owner','banner','Edit Banner','Mengubah banner ID: 8. Judul: ㅤ menjadi ㅤ; status: Aktif menjadi Tidak Aktif; Gambar tetap banner_20261201115327_292932e8.jpg.','10.20.45.1','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36','2026-12-01 11:57:27'),(131,1,'Owner','voucher','Edit Voucher','Mengubah voucher ID: 6. Kode: DISKONR5C menjadi KRVC; nama: Diskon 100% menjadi Diskon 80%; jenis diskon: Persen menjadi Persen; nilai diskon: 100.00 menjadi 80; status: Aktif menjadi Aktif.','10.20.45.1','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36','2026-12-01 11:59:01'),(132,1,'Owner','voucher','Edit Voucher','Mengubah voucher ID: 5. Kode: DISKON10KJLZ menjadi 1.1; nama: Diskon 10% menjadi Diskon 10%; jenis diskon: Persen menjadi Persen; nilai diskon: 10.00 menjadi 10; status: Aktif menjadi Aktif.','10.20.45.1','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36','2026-12-01 12:01:07'),(133,1,'Owner','produk','Edit Produk','Mengubah produk \"JOYKO Staples Isi Stapler Refill Stapler\" menjadi \"JOYKO Staples Isi Stapler Refill Stapler\" (ID: 40). Jumlah varian setelah diedit: 2.','10.20.45.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-01 12:50:08'),(134,1,'Owner','produk','Edit Produk','Mengubah produk \"Stapler JOYKO\" menjadi \"Stapler JOYKO\" (ID: 39). Produk tanpa varian.','10.20.45.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-01 12:51:10'),(135,1,'Owner','produk','Edit Produk','Mengubah produk \"JOYKO Gunting Scissors Stainless Steel SC-828~848\" menjadi \"JOYKO Gunting Scissors Stainless Steel SC-828~848\" (ID: 38). Jumlah varian setelah diedit: 3.','10.20.45.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-01 12:52:01'),(136,1,'Owner','produk','Edit Produk','Mengubah produk \"Buku Tulis Campus\" menjadi \"Buku Tulis Campus\" (ID: 37). Produk tanpa varian.','10.20.45.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-01 12:52:18'),(137,1,'Owner','produk','Edit Produk','Mengubah produk \"Penggaris 30cm BUTTERFLY\" menjadi \"Penggaris 30cm BUTTERFLY\" (ID: 36). Produk tanpa varian.','10.20.45.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-01 12:52:33'),(138,1,'Owner','produk','Edit Produk','Mengubah produk \"Penghapus JOYKO\" menjadi \"Penghapus JOYKO\" (ID: 35). Produk tanpa varian.','10.20.45.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-01 12:52:46'),(139,1,'Owner','produk','Edit Produk','Mengubah produk \"Pensil 2b JOYKO\" menjadi \"Pensil 2b JOYKO\" (ID: 34). Produk tanpa varian.','10.20.45.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-01 12:53:03'),(140,1,'Owner','produk','Edit Produk','Mengubah produk \"Pulpen JOYKO\" menjadi \"Pulpen JOYKO\" (ID: 33). Jumlah varian setelah diedit: 3.','10.20.45.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-01 12:53:41'),(141,1,'Owner','produk','Edit Produk','Mengubah produk \"Pensil Kapur / Pensil Bahan\" menjadi \"Pensil Kapur / Pensil Bahan\" (ID: 32). Jumlah varian setelah diedit: 6.','10.20.45.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-01 12:54:47'),(142,1,'Owner','produk','Edit Produk','Mengubah produk \"Rader Tracing Wheel / Alat Pola Jahit Gerigi & Bulat\" menjadi \"Rader Tracing Wheel / Alat Pola Jahit Gerigi & Bulat\" (ID: 31). Jumlah varian setelah diedit: 2.','10.20.45.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-01 12:55:21'),(143,1,'Owner','produk','Edit Produk','Mengubah produk \"Jarum Pentul\" menjadi \"Jarum Pentul\" (ID: 30). Jumlah varian setelah diedit: 2.','10.20.45.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-01 12:56:17'),(144,1,'Owner','produk','Edit Produk','Mengubah produk \"Pendedel Benang\" menjadi \"Pendedel Benang\" (ID: 29). Produk tanpa varian.','10.20.45.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-01 12:56:33'),(145,1,'Owner','produk','Edit Produk','Mengubah produk \"Meteran Kain\" menjadi \"Meteran Kain\" (ID: 28). Produk tanpa varian.','10.20.45.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-01 12:57:12'),(146,1,'Owner','produk','Edit Produk','Mengubah produk \"Gunting Bahan\" menjadi \"Gunting Bahan\" (ID: 27). Produk tanpa varian.','10.20.45.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-01 12:57:26'),(147,1,'Owner','produk','Edit Produk','Mengubah produk \"Gunting Benang\" menjadi \"Gunting Benang\" (ID: 26). Produk tanpa varian.','10.20.45.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-01 12:57:42'),(148,1,'Owner','produk','Edit Produk','Mengubah produk \"Kapur Jahit\" menjadi \"Kapur Jahit\" (ID: 25). Jumlah varian setelah diedit: 4.','10.20.45.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-01 12:58:56'),(149,1,'Owner','produk','Edit Produk','Mengubah produk \"Jarum Jahit\" menjadi \"Jarum Jahit\" (ID: 24). Produk tanpa varian.','10.20.45.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','2026-12-01 12:59:20'),(150,1,'Owner','pesanan','Perbarui Status Pesanan','Pesanan PS-20261206174254-94 diubah dari Diproses menjadi Siap Diambil.','10.20.45.1','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36','2026-12-06 10:49:02'),(151,1,'Owner','pesanan','Perbarui Status Pesanan','Pesanan PS-20261206174254-94 diubah dari Siap Diambil menjadi Selesai.','10.20.45.1','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36','2026-12-06 10:49:07'),(152,1,'Owner','pesanan','Perbarui Status Pesanan','Pesanan PS-20261206174350-22 diubah dari Diproses menjadi Siap Diambil.','10.20.45.1','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36','2026-12-06 10:49:22'),(153,1,'Owner','produk','Edit Produk','Mengubah produk \"Buku Tulis Campus\" menjadi \"Buku Tulis Campus\" (ID: 37). Produk tanpa varian.','10.20.45.1','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36','2026-12-06 11:35:00');
/*!40000 ALTER TABLE `admin_log_aktivitas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `artikel`
--

DROP TABLE IF EXISTS `artikel`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `artikel` (
  `id_artikel` int NOT NULL AUTO_INCREMENT,
  `judul` varchar(200) NOT NULL,
  `ringkasan` text,
  `isi` longtext NOT NULL,
  `thumbnail` varchar(255) DEFAULT NULL,
  `status` enum('Draft','Terbit') NOT NULL DEFAULT 'Draft',
  `tanggal_terbit` datetime DEFAULT NULL,
  `id_admin` int DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_artikel`),
  KEY `idx_artikel_publikasi` (`status`,`tanggal_terbit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `artikel`
--

LOCK TABLES `artikel` WRITE;
/*!40000 ALTER TABLE `artikel` DISABLE KEYS */;
/*!40000 ALTER TABLE `artikel` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `banner`
--

DROP TABLE IF EXISTS `banner`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `banner` (
  `id_banner` int NOT NULL AUTO_INCREMENT,
  `judul` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `deskripsi` text COLLATE utf8mb4_general_ci,
  `gambar` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `teks_tombol` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `link_tombol` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `urutan` int NOT NULL DEFAULT '0',
  `status` enum('Aktif','Tidak Aktif') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Aktif',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_banner`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `banner`
--

LOCK TABLES `banner` WRITE;
/*!40000 ALTER TABLE `banner` DISABLE KEYS */;
INSERT INTO `banner` VALUES (7,'ㅤ','','banner_20261201115254_25d5ef4b.jpg','Belanja Sekarang','/project_atk_jahit/pelanggan/pages/katalog.php',3,'Aktif','2026-11-20 06:21:15','2026-12-01 11:55:30'),(8,'ㅤ','','banner_20261201115327_292932e8.jpg','Belanja Sekarang','/project_atk_jahit/pelanggan/pages/katalog.php',2,'Tidak Aktif','2026-11-20 06:28:02','2026-12-01 11:57:27'),(9,'ㅤ','','banner_20261201115520_443aef1e.jpg','Ayo Belanja','/project_atk_jahit/pelanggan/login.php',1,'Aktif','2026-12-01 11:55:20','2026-12-01 11:55:20');
/*!40000 ALTER TABLE `banner` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chat_message`
--

DROP TABLE IF EXISTS `chat_message`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `chat_message` (
  `id_message` int NOT NULL AUTO_INCREMENT,
  `id_chat` int NOT NULL,
  `pengirim` enum('Pelanggan','Admin') COLLATE utf8mb4_general_ci NOT NULL,
  `id_pengirim` int NOT NULL,
  `pesan` text COLLATE utf8mb4_general_ci NOT NULL,
  `gambar` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_message`),
  KEY `fk_message_chat` (`id_chat`),
  CONSTRAINT `fk_message_chat` FOREIGN KEY (`id_chat`) REFERENCES `chat_session` (`id_chat`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chat_message`
--

LOCK TABLES `chat_message` WRITE;
/*!40000 ALTER TABLE `chat_message` DISABLE KEYS */;
INSERT INTO `chat_message` VALUES (29,9,'Pelanggan',7,'Halo',NULL,'2026-11-10 13:55:22'),(30,9,'Admin',1,'Hai kak, ada yang bisa kami bantu?',NULL,'2026-11-10 13:56:03'),(31,10,'Pelanggan',7,'Halo',NULL,'2026-11-10 23:34:13'),(32,10,'Admin',1,'Hai kak ada yang bisa kami bantu?',NULL,'2026-11-10 23:34:37');
/*!40000 ALTER TABLE `chat_message` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chat_session`
--

DROP TABLE IF EXISTS `chat_session`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `chat_session` (
  `id_chat` int NOT NULL AUTO_INCREMENT,
  `id_pesanan` int NOT NULL,
  `id_pelanggan` int NOT NULL,
  `status_chat` enum('Aktif','Selesai') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Aktif',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ended_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_chat`),
  UNIQUE KEY `unique_chat_pesanan` (`id_pesanan`),
  KEY `fk_chat_pelanggan` (`id_pelanggan`),
  CONSTRAINT `fk_chat_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON DELETE CASCADE,
  CONSTRAINT `fk_chat_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chat_session`
--

LOCK TABLES `chat_session` WRITE;
/*!40000 ALTER TABLE `chat_session` DISABLE KEYS */;
INSERT INTO `chat_session` VALUES (9,23,7,'Aktif','2026-11-10 13:54:39',NULL),(10,24,7,'Aktif','2026-11-10 23:34:07',NULL);
/*!40000 ALTER TABLE `chat_session` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cs_chat`
--

DROP TABLE IF EXISTS `cs_chat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cs_chat` (
  `id_chat` int NOT NULL AUTO_INCREMENT,
  `id_pelanggan` int NOT NULL,
  `status_chat` enum('Menunggu','Dilayani','Selesai') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Menunggu',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ended_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_chat`),
  KEY `fk_cs_chat_pelanggan` (`id_pelanggan`),
  CONSTRAINT `fk_cs_chat_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cs_chat`
--

LOCK TABLES `cs_chat` WRITE;
/*!40000 ALTER TABLE `cs_chat` DISABLE KEYS */;
INSERT INTO `cs_chat` VALUES (11,7,'Dilayani','2026-11-10 23:36:55',NULL);
/*!40000 ALTER TABLE `cs_chat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cs_message`
--

DROP TABLE IF EXISTS `cs_message`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cs_message` (
  `id_message` int NOT NULL AUTO_INCREMENT,
  `id_chat` int NOT NULL,
  `pengirim` enum('Pelanggan','Admin') COLLATE utf8mb4_general_ci NOT NULL,
  `id_pengirim` int NOT NULL,
  `pesan` text COLLATE utf8mb4_general_ci NOT NULL,
  `gambar` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_message`),
  KEY `fk_cs_message_chat` (`id_chat`),
  CONSTRAINT `fk_cs_message_chat` FOREIGN KEY (`id_chat`) REFERENCES `cs_chat` (`id_chat`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cs_message`
--

LOCK TABLES `cs_message` WRITE;
/*!40000 ALTER TABLE `cs_message` DISABLE KEYS */;
INSERT INTO `cs_message` VALUES (36,11,'Pelanggan',7,'halo kak',NULL,'2026-11-10 23:37:20'),(37,11,'Admin',1,'Iya kak apakah ada yang bisa kami bantu?',NULL,'2026-11-10 23:37:37');
/*!40000 ALTER TABLE `cs_message` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `detail_pembelian`
--

DROP TABLE IF EXISTS `detail_pembelian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `detail_pembelian` (
  `id_detail` int NOT NULL AUTO_INCREMENT,
  `id_pembelian` int NOT NULL,
  `id_produk` int NOT NULL,
  `id_varian` int DEFAULT NULL,
  `jumlah` int NOT NULL,
  `harga_beli` decimal(15,2) NOT NULL DEFAULT '0.00',
  `subtotal` decimal(15,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`id_detail`),
  KEY `fk_detail_pembelian` (`id_pembelian`),
  KEY `fk_detail_produk` (`id_produk`),
  CONSTRAINT `fk_detail_pembelian` FOREIGN KEY (`id_pembelian`) REFERENCES `pembelian` (`id_pembelian`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detail_pembelian`
--

LOCK TABLES `detail_pembelian` WRITE;
/*!40000 ALTER TABLE `detail_pembelian` DISABLE KEYS */;
INSERT INTO `detail_pembelian` VALUES (8,7,33,35,120,4500.00,540000.00),(9,8,24,NULL,50,5000.00,250000.00);
/*!40000 ALTER TABLE `detail_pembelian` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `detail_pesanan`
--

DROP TABLE IF EXISTS `detail_pesanan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `detail_pesanan` (
  `id_detail` int NOT NULL AUTO_INCREMENT,
  `id_pesanan` int NOT NULL,
  `id_produk` int NOT NULL,
  `id_varian` int DEFAULT NULL,
  `nama_varian` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `jumlah` int NOT NULL,
  `harga` decimal(15,2) NOT NULL DEFAULT '0.00',
  `subtotal` decimal(15,2) NOT NULL DEFAULT '0.00',
  `catatan_produk` varchar(500) COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`id_detail`),
  KEY `fk_detail_pesanan` (`id_pesanan`),
  KEY `fk_detail_pesanan_produk` (`id_produk`),
  CONSTRAINT `fk_detail_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_pesanan_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detail_pesanan`
--

LOCK TABLES `detail_pesanan` WRITE;
/*!40000 ALTER TABLE `detail_pesanan` DISABLE KEYS */;
INSERT INTO `detail_pesanan` VALUES (30,23,30,25,'Hitam',1,5000.00,5000.00,NULL),(31,24,39,NULL,NULL,1,14000.00,14000.00,NULL),(32,25,25,22,'Biru',2,3000.00,6000.00,NULL),(33,26,39,NULL,NULL,1,14000.00,14000.00,NULL),(34,27,39,NULL,NULL,1,14000.00,14000.00,NULL),(35,28,37,NULL,NULL,1,7500.00,7500.00,NULL),(36,29,23,4,'Hitam',10,3000.00,30000.00,NULL),(37,30,23,5,'Putih',10,3000.00,30000.00,NULL),(38,31,31,27,'Gerigi',3,7500.00,22500.00,NULL),(39,32,39,NULL,NULL,1,14000.00,14000.00,''),(40,33,37,NULL,NULL,1,7500.00,7500.00,'yang 1 desain'),(41,34,39,NULL,NULL,1,14000.00,14000.00,'');
/*!40000 ALTER TABLE `detail_pesanan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `favorit`
--

DROP TABLE IF EXISTS `favorit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `favorit` (
  `id_favorit` int NOT NULL AUTO_INCREMENT,
  `id_pelanggan` int NOT NULL,
  `id_produk` int NOT NULL,
  `tanggal_ditambahkan` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_favorit`),
  UNIQUE KEY `unik_favorit` (`id_pelanggan`,`id_produk`),
  KEY `fk_favorit_produk` (`id_produk`),
  CONSTRAINT `fk_favorit_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_favorit_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `favorit`
--

LOCK TABLES `favorit` WRITE;
/*!40000 ALTER TABLE `favorit` DISABLE KEYS */;
INSERT INTO `favorit` VALUES (23,7,30,'2026-11-10 13:52:08'),(26,7,23,'2026-12-01 11:49:16'),(27,7,40,'2026-12-01 12:50:30'),(28,7,39,'2026-12-01 12:50:41');
/*!40000 ALTER TABLE `favorit` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kategori`
--

DROP TABLE IF EXISTS `kategori`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `kategori` (
  `id_kategori` int NOT NULL AUTO_INCREMENT,
  `nama_kategori` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`id_kategori`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kategori`
--

LOCK TABLES `kategori` WRITE;
/*!40000 ALTER TABLE `kategori` DISABLE KEYS */;
INSERT INTO `kategori` VALUES (1,'ATK'),(2,'Alat Jahit');
/*!40000 ALTER TABLE `kategori` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `keranjang`
--

DROP TABLE IF EXISTS `keranjang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `keranjang` (
  `id_keranjang` int NOT NULL AUTO_INCREMENT,
  `id_pelanggan` int NOT NULL,
  `id_produk` int NOT NULL,
  `id_varian` int DEFAULT NULL,
  `jumlah` int NOT NULL DEFAULT '1',
  `tanggal_ditambahkan` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_keranjang`),
  KEY `fk_keranjang_pelanggan` (`id_pelanggan`),
  KEY `fk_keranjang_produk` (`id_produk`),
  CONSTRAINT `fk_keranjang_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_keranjang_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keranjang`
--

LOCK TABLES `keranjang` WRITE;
/*!40000 ALTER TABLE `keranjang` DISABLE KEYS */;
/*!40000 ALTER TABLE `keranjang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lokasi_rak`
--

DROP TABLE IF EXISTS `lokasi_rak`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lokasi_rak` (
  `id_lokasi` int NOT NULL AUTO_INCREMENT,
  `kode_rak` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `nama_lokasi` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `keterangan` text COLLATE utf8mb4_general_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_lokasi`),
  UNIQUE KEY `kode_rak` (`kode_rak`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lokasi_rak`
--

LOCK TABLES `lokasi_rak` WRITE;
/*!40000 ALTER TABLE `lokasi_rak` DISABLE KEYS */;
INSERT INTO `lokasi_rak` VALUES (6,'Rak 001','RAK ATK','Rak baris 1','2026-11-10 23:48:10'),(7,'RAK 002','RAK Alat jahit','Rak Baris 1','2026-11-10 23:48:38'),(8,'Rak 003','Rak ATK','Rak baris 3','2026-11-10 23:50:29');
/*!40000 ALTER TABLE `lokasi_rak` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_token`
--

DROP TABLE IF EXISTS `password_reset_token`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_token` (
  `id_reset` int NOT NULL AUTO_INCREMENT,
  `id_pelanggan` int NOT NULL,
  `token` varchar(128) COLLATE utf8mb4_general_ci NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_reset`),
  UNIQUE KEY `unik_reset_token` (`token`),
  KEY `idx_reset_pelanggan` (`id_pelanggan`),
  CONSTRAINT `fk_reset_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_token`
--

LOCK TABLES `password_reset_token` WRITE;
/*!40000 ALTER TABLE `password_reset_token` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_token` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pelanggan`
--

DROP TABLE IF EXISTS `pelanggan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pelanggan` (
  `id_pelanggan` int NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `foto_profil` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pelanggan`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pelanggan`
--

LOCK TABLES `pelanggan` WRITE;
/*!40000 ALTER TABLE `pelanggan` DISABLE KEYS */;
INSERT INTO `pelanggan` VALUES (7,'pelanggan','pelanggan@gmail.com',NULL,'$2y$10$RnX9jMfzFoBbXw6VeucjfO9uCviOtDSOyfQ.QNrmdUsBu8/sSaWHu','2026-11-10 11:51:06'),(8,'revo','revoye@gmail.com',NULL,'$2y$12$e29OMlNZfk2K9YemeGeGAuhO6Jr0UrWEhHdEa9yLmWdcjy8y70Nim','2026-12-06 10:41:23');
/*!40000 ALTER TABLE `pelanggan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pembayaran_xendit`
--

DROP TABLE IF EXISTS `pembayaran_xendit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pembayaran_xendit` (
  `id_pembayaran` int unsigned NOT NULL AUTO_INCREMENT,
  `id_pesanan` int NOT NULL,
  `reference_id` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `xendit_payment_request_id` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `qr_string` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `payment_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PENDING',
  `expires_at` datetime DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `callback_payload` longtext COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pembayaran`),
  UNIQUE KEY `uq_pembayaran_xendit_reference` (`reference_id`),
  UNIQUE KEY `uq_pembayaran_xendit_request` (`xendit_payment_request_id`),
  KEY `idx_pembayaran_xendit_pesanan` (`id_pesanan`),
  CONSTRAINT `fk_pembayaran_xendit_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pembayaran_xendit`
--

LOCK TABLES `pembayaran_xendit` WRITE;
/*!40000 ALTER TABLE `pembayaran_xendit` DISABLE KEYS */;
INSERT INTO `pembayaran_xendit` VALUES (1,27,'PS-20261201155314-17','pr-47e06ee4-0024-4544-af9e-ea9349cce511','some-random-qr-string',14000.00,'SUCCEEDED','2026-12-01 16:23:14','2026-12-01 08:54:01','{\"created\":\"2026-12-01T08:54:00.891Z\",\"business_id\":\"6b0d544f5d03737d27d10fc0\",\"event\":\"payment.capture\",\"api_version\":\"v3\",\"data\":{\"payment_id\":\"py-c953d19e-0088-40e7-aa54-0a65326ba457\",\"business_id\":\"6b0d544f5d03737d27d10fc0\",\"reference_id\":\"PS-20261201155314-17\",\"payment_request_id\":\"pr-47e06ee4-0024-4544-af9e-ea9349cce511\",\"type\":\"PAY\",\"country\":\"ID\",\"currency\":\"IDR\",\"request_amount\":14000,\"capture_method\":\"AUTOMATIC\",\"channel_code\":\"QRIS\",\"status\":\"SUCCEEDED\",\"captures\":[{\"capture_id\":\"cptr-c953d19e-0088-40e7-aa54-0a65326ba457\",\"capture_timestamp\":\"2026-12-01T08:54:00.372Z\",\"capture_amount\":14000}],\"payment_details\":{\"receipt_id\":\"1796115238888\",\"issuer_name\":\"DANA\",\"payer_name\":\"TEST\"},\"created\":\"2026-12-01T08:53:58.888Z\",\"updated\":\"2026-12-01T08:53:58.888Z\"}}','2026-12-01 08:53:16','2026-12-01 08:54:01'),(2,28,'PS-20261201155337-34','pr-2b9b64c3-00d5-44e7-a209-1bd6b1fc2284','some-random-qr-string',7500.00,'SUCCEEDED','2026-12-01 16:23:37','2026-12-01 08:53:44','{\"created\":\"2026-12-01T08:53:43.970Z\",\"business_id\":\"6b0d544f5d03737d27d10fc0\",\"event\":\"payment.capture\",\"api_version\":\"v3\",\"data\":{\"payment_id\":\"py-e7136b2c-4010-4829-8eb8-40cad5c70206\",\"business_id\":\"6b0d544f5d03737d27d10fc0\",\"reference_id\":\"PS-20261201155337-34\",\"payment_request_id\":\"pr-2b9b64c3-00d5-44e7-a209-1bd6b1fc2284\",\"type\":\"PAY\",\"country\":\"ID\",\"currency\":\"IDR\",\"request_amount\":7500,\"capture_method\":\"AUTOMATIC\",\"channel_code\":\"QRIS\",\"status\":\"SUCCEEDED\",\"captures\":[{\"capture_id\":\"cptr-e7136b2c-4010-4829-8eb8-40cad5c70206\",\"capture_timestamp\":\"2026-12-01T08:53:43.453Z\",\"capture_amount\":7500}],\"payment_details\":{\"receipt_id\":\"1796115221980\",\"issuer_name\":\"DANA\",\"payer_name\":\"TEST\"},\"created\":\"2026-12-01T08:53:41.980Z\",\"updated\":\"2026-12-01T08:53:41.980Z\"}}','2026-12-01 08:53:38','2026-12-01 08:53:44'),(3,29,'PS-20261201184956-33','pr-b9694493-ce98-4251-bf60-ffd3cfb69937','some-random-qr-string',30000.00,'SUCCEEDED','2026-12-01 19:19:56','2026-12-01 11:51:03','{\"created\":\"2026-12-01T11:51:03.093Z\",\"business_id\":\"6b0d544f5d03737d27d10fc0\",\"event\":\"payment.capture\",\"api_version\":\"v3\",\"data\":{\"payment_id\":\"py-4bbf09d1-5564-4b7d-bddc-16fd7547c643\",\"business_id\":\"6b0d544f5d03737d27d10fc0\",\"reference_id\":\"PS-20261201184956-33\",\"payment_request_id\":\"pr-b9694493-ce98-4251-bf60-ffd3cfb69937\",\"type\":\"PAY\",\"country\":\"ID\",\"currency\":\"IDR\",\"request_amount\":30000,\"capture_method\":\"AUTOMATIC\",\"channel_code\":\"QRIS\",\"status\":\"SUCCEEDED\",\"captures\":[{\"capture_id\":\"cptr-4bbf09d1-5564-4b7d-bddc-16fd7547c643\",\"capture_timestamp\":\"2026-12-01T11:51:02.563Z\",\"capture_amount\":30000}],\"payment_details\":{\"receipt_id\":\"1796125860995\",\"issuer_name\":\"DANA\",\"payer_name\":\"TEST\"},\"created\":\"2026-12-01T11:51:00.995Z\",\"updated\":\"2026-12-01T11:51:00.995Z\"}}','2026-12-01 11:49:57','2026-12-01 11:51:03'),(4,30,'PS-20261201185029-99','pr-a51556e4-c3ca-473c-8688-90ec79ce5378','some-random-qr-string',30000.00,'SUCCEEDED','2026-12-01 19:20:29','2026-12-01 11:50:36','{\"created\":\"2026-12-01T11:50:35.985Z\",\"business_id\":\"6b0d544f5d03737d27d10fc0\",\"event\":\"payment.capture\",\"api_version\":\"v3\",\"data\":{\"payment_id\":\"py-f3cfd32d-c990-40c5-b998-2567ff8c98a2\",\"business_id\":\"6b0d544f5d03737d27d10fc0\",\"reference_id\":\"PS-20261201185029-99\",\"payment_request_id\":\"pr-a51556e4-c3ca-473c-8688-90ec79ce5378\",\"type\":\"PAY\",\"country\":\"ID\",\"currency\":\"IDR\",\"request_amount\":30000,\"capture_method\":\"AUTOMATIC\",\"channel_code\":\"QRIS\",\"status\":\"SUCCEEDED\",\"captures\":[{\"capture_id\":\"cptr-f3cfd32d-c990-40c5-b998-2567ff8c98a2\",\"capture_timestamp\":\"2026-12-01T11:50:35.399Z\",\"capture_amount\":30000}],\"payment_details\":{\"receipt_id\":\"1796125833762\",\"issuer_name\":\"DANA\",\"payer_name\":\"TEST\"},\"created\":\"2026-12-01T11:50:33.762Z\",\"updated\":\"2026-12-01T11:50:33.762Z\"}}','2026-12-01 11:50:30','2026-12-01 11:50:36'),(5,31,'PS-20261201200057-33','pr-3d626236-de1d-44e6-9b93-66433f0eaa71','some-random-qr-string',4500.00,'SUCCEEDED','2026-12-01 20:30:58','2026-12-01 13:03:33','{\"created\":\"2026-12-01T13:03:32.379Z\",\"business_id\":\"6b0d544f5d03737d27d10fc0\",\"event\":\"payment.capture\",\"api_version\":\"v3\",\"data\":{\"payment_id\":\"py-3bd75e7d-eacc-4b44-94de-c9041cf17323\",\"business_id\":\"6b0d544f5d03737d27d10fc0\",\"reference_id\":\"PS-20261201200057-33\",\"payment_request_id\":\"pr-3d626236-de1d-44e6-9b93-66433f0eaa71\",\"type\":\"PAY\",\"country\":\"ID\",\"currency\":\"IDR\",\"request_amount\":4500,\"capture_method\":\"AUTOMATIC\",\"channel_code\":\"QRIS\",\"status\":\"SUCCEEDED\",\"captures\":[{\"capture_id\":\"cptr-3bd75e7d-eacc-4b44-94de-c9041cf17323\",\"capture_timestamp\":\"2026-12-01T13:03:31.770Z\",\"capture_amount\":4500}],\"payment_details\":{\"receipt_id\":\"1796130210050\",\"issuer_name\":\"DANA\",\"payer_name\":\"TEST\"},\"created\":\"2026-12-01T13:03:30.050Z\",\"updated\":\"2026-12-01T13:03:30.050Z\"}}','2026-12-01 13:00:59','2026-12-01 13:03:33'),(6,32,'PS-20261206174254-94','pr-2a464894-5330-4193-9840-2f5d7eb221ac','some-random-qr-string',14000.00,'SUCCEEDED','2026-12-06 18:12:54','2026-12-06 10:43:03','{\"created\":\"2026-12-06T10:43:02.961Z\",\"business_id\":\"6b0d544f5d03737d27d10fc0\",\"event\":\"payment.capture\",\"api_version\":\"v3\",\"data\":{\"payment_id\":\"py-e9f3ba3c-9d2f-430f-9c5e-665ba614c348\",\"business_id\":\"6b0d544f5d03737d27d10fc0\",\"reference_id\":\"PS-20261206174254-94\",\"payment_request_id\":\"pr-2a464894-5330-4193-9840-2f5d7eb221ac\",\"type\":\"PAY\",\"country\":\"ID\",\"currency\":\"IDR\",\"request_amount\":14000,\"capture_method\":\"AUTOMATIC\",\"channel_code\":\"QRIS\",\"status\":\"SUCCEEDED\",\"captures\":[{\"capture_id\":\"cptr-e9f3ba3c-9d2f-430f-9c5e-665ba614c348\",\"capture_timestamp\":\"2026-12-06T10:43:02.414Z\",\"capture_amount\":14000}],\"payment_details\":{\"receipt_id\":\"1796553780751\",\"issuer_name\":\"DANA\",\"payer_name\":\"TEST\"},\"created\":\"2026-12-06T10:43:00.751Z\",\"updated\":\"2026-12-06T10:43:00.751Z\"}}','2026-12-06 10:42:55','2026-12-06 10:43:03'),(7,34,'PS-20261206180113-92','pr-f5075451-c2b7-42d2-a18d-4ff160d10a00','some-random-qr-string',22000.00,'SUCCEEDED','2026-12-06 18:31:13','2026-12-06 11:01:22','{\"created\":\"2026-12-06T11:01:21.892Z\",\"business_id\":\"6b0d544f5d03737d27d10fc0\",\"event\":\"payment.capture\",\"api_version\":\"v3\",\"data\":{\"payment_id\":\"py-aed8ef4b-9880-481b-92e5-cc0740798979\",\"business_id\":\"6b0d544f5d03737d27d10fc0\",\"reference_id\":\"PS-20261206180113-92\",\"payment_request_id\":\"pr-f5075451-c2b7-42d2-a18d-4ff160d10a00\",\"type\":\"PAY\",\"country\":\"ID\",\"currency\":\"IDR\",\"request_amount\":22000,\"capture_method\":\"AUTOMATIC\",\"channel_code\":\"QRIS\",\"status\":\"SUCCEEDED\",\"captures\":[{\"capture_id\":\"cptr-aed8ef4b-9880-481b-92e5-cc0740798979\",\"capture_timestamp\":\"2026-12-06T11:01:21.286Z\",\"capture_amount\":22000}],\"payment_details\":{\"receipt_id\":\"1796554879654\",\"issuer_name\":\"DANA\",\"payer_name\":\"TEST\"},\"created\":\"2026-12-06T11:01:19.654Z\",\"updated\":\"2026-12-06T11:01:19.654Z\"}}','2026-12-06 11:01:14','2026-12-06 11:01:22');
/*!40000 ALTER TABLE `pembayaran_xendit` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pembelian`
--

DROP TABLE IF EXISTS `pembelian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pembelian` (
  `id_pembelian` int NOT NULL AUTO_INCREMENT,
  `nomor_pembelian` varchar(30) COLLATE utf8mb4_general_ci NOT NULL,
  `id_supplier` int NOT NULL,
  `tanggal_pembelian` date NOT NULL,
  `total_harga` decimal(15,2) NOT NULL DEFAULT '0.00',
  `status` enum('Draft','Selesai','Dibatalkan') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Draft',
  `keterangan` text COLLATE utf8mb4_general_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pembelian`),
  UNIQUE KEY `nomor_pembelian` (`nomor_pembelian`),
  KEY `fk_pembelian_supplier` (`id_supplier`),
  CONSTRAINT `fk_pembelian_supplier` FOREIGN KEY (`id_supplier`) REFERENCES `supplier` (`id_supplier`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pembelian`
--

LOCK TABLES `pembelian` WRITE;
/*!40000 ALTER TABLE `pembelian` DISABLE KEYS */;
INSERT INTO `pembelian` VALUES (7,'PB-20261111005353-8308',5,'2026-11-11',540000.00,'Selesai','Pembelian Atk','2026-11-10 23:53:53','2026-11-10 23:53:59'),(8,'PB-20261111005444-9832',6,'2026-11-11',250000.00,'Selesai','Pembelian Alat jahit','2026-11-10 23:54:44','2026-11-10 23:54:59');
/*!40000 ALTER TABLE `pembelian` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pengajuan_retur`
--

DROP TABLE IF EXISTS `pengajuan_retur`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pengajuan_retur` (
  `id_retur` int NOT NULL AUTO_INCREMENT,
  `id_pesanan` int NOT NULL,
  `id_pelanggan` int NOT NULL,
  `alasan` text NOT NULL,
  `keterangan` text,
  `status` varchar(50) NOT NULL DEFAULT 'Menunggu Review',
  `metode_pengembalian` varchar(20) DEFAULT NULL,
  `instruksi_pengembalian` text,
  `nomor_resi` varchar(100) DEFAULT NULL,
  `catatan_admin` text,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `metode_dipilih_pada` datetime DEFAULT NULL,
  `nomor_resi_dikirim_pada` datetime DEFAULT NULL,
  `barang_diterima_pada` datetime DEFAULT NULL,
  PRIMARY KEY (`id_retur`),
  KEY `idx_retur_pelanggan` (`id_pelanggan`),
  KEY `idx_retur_pesanan` (`id_pesanan`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pengajuan_retur`
--

LOCK TABLES `pengajuan_retur` WRITE;
/*!40000 ALTER TABLE `pengajuan_retur` DISABLE KEYS */;
INSERT INTO `pengajuan_retur` VALUES (1,32,8,'Produk rusak','produknya rusak padahal baru','Disetujui',NULL,NULL,NULL,'baik nanti akan kami ganti','2026-12-06 10:58:26','2026-12-06 10:58:49',NULL,NULL,NULL);
/*!40000 ALTER TABLE `pengajuan_retur` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pengajuan_retur_detail`
--

DROP TABLE IF EXISTS `pengajuan_retur_detail`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pengajuan_retur_detail` (
  `id_detail_retur` int NOT NULL AUTO_INCREMENT,
  `id_retur` int NOT NULL,
  `id_detail_pesanan` int NOT NULL,
  `jumlah` int NOT NULL,
  `alasan_item` varchar(255) DEFAULT NULL,
  `stok_dikembalikan` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id_detail_retur`),
  KEY `idx_rma_header` (`id_retur`),
  KEY `idx_rma_item` (`id_detail_pesanan`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pengajuan_retur_detail`
--

LOCK TABLES `pengajuan_retur_detail` WRITE;
/*!40000 ALTER TABLE `pengajuan_retur_detail` DISABLE KEYS */;
INSERT INTO `pengajuan_retur_detail` VALUES (1,1,39,1,'Produk rusak',0);
/*!40000 ALTER TABLE `pengajuan_retur_detail` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pengaturan_toko`
--

DROP TABLE IF EXISTS `pengaturan_toko`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pengaturan_toko` (
  `id_pengaturan` int NOT NULL AUTO_INCREMENT,
  `nama_toko` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `logo` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `alamat` text COLLATE utf8mb4_general_ci,
  `telepon` varchar(30) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `email` varchar(150) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `jam_operasional` varchar(150) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `whatsapp` varchar(30) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `google_maps` text COLLATE utf8mb4_general_ci,
  `deskripsi` text COLLATE utf8mb4_general_ci,
  `qris` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `pickup` tinyint(1) NOT NULL DEFAULT '1',
  `notifikasi` tinyint(1) NOT NULL DEFAULT '1',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pengaturan`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pengaturan_toko`
--

LOCK TABLES `pengaturan_toko` WRITE;
/*!40000 ALTER TABLE `pengaturan_toko` DISABLE KEYS */;
INSERT INTO `pengaturan_toko` VALUES (1,'Toko ATK & Alat Jahit','assets/images/settings/logo_toko_1791203978.png','Gg. Aliyas, RT.1/RW.9 No.58 ,\r\nKp. Tengah, Kec. Kramat Jati,\r\nKota Jakarta Timur, DKI Jakarta 13540','085813522811','atkjahit@gmail.com','Senin - Minggu, 08.00 - 21.00 WIB','6285813522811','https://maps.app.goo.gl/7yc149eBuWwRPp24A','Toko ATK & Alat Jahit menyediakan berbagai kebutuhan alat tulis kantor dan perlengkapan menjahit.','assets/images/settings/qris_1791203903.png',1,1,'2026-10-05 12:39:38');
/*!40000 ALTER TABLE `pengaturan_toko` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pesanan`
--

DROP TABLE IF EXISTS `pesanan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pesanan` (
  `id_pesanan` int NOT NULL AUTO_INCREMENT,
  `nomor_pesanan` varchar(30) COLLATE utf8mb4_general_ci NOT NULL,
  `id_pelanggan` int NOT NULL,
  `id_voucher` int DEFAULT NULL,
  `kode_voucher` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `diskon_voucher` decimal(12,2) NOT NULL DEFAULT '0.00',
  `tanggal_pesanan` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `total_harga` decimal(15,2) NOT NULL DEFAULT '0.00',
  `status_pesanan` enum('Menunggu Pembayaran','Menunggu Verifikasi','Diproses','Siap Diambil','Selesai','Dibatalkan') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Menunggu Pembayaran',
  `bukti_pembayaran` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `catatan` text COLLATE utf8mb4_general_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `metode_pengiriman` varchar(20) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Pickup',
  `metode_pembayaran` varchar(20) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'QRIS',
  `kelurahan_pengiriman` varchar(80) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `alamat_pengiriman` text COLLATE utf8mb4_general_ci,
  `ongkir` decimal(12,2) NOT NULL DEFAULT '0.00',
  `batas_ambil` datetime DEFAULT NULL,
  `status_pembayaran` varchar(24) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Menunggu Pembayaran',
  `status_pengiriman` varchar(40) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Menunggu Diambil',
  `nomor_resi` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tanggal_dikirim` datetime DEFAULT NULL,
  `tanggal_selesai` datetime DEFAULT NULL,
  PRIMARY KEY (`id_pesanan`),
  UNIQUE KEY `nomor_pesanan` (`nomor_pesanan`),
  KEY `fk_pesanan_pelanggan` (`id_pelanggan`),
  CONSTRAINT `fk_pesanan_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pesanan`
--

LOCK TABLES `pesanan` WRITE;
/*!40000 ALTER TABLE `pesanan` DISABLE KEYS */;
INSERT INTO `pesanan` VALUES (23,'PS-20261110205334-42',7,NULL,NULL,0.00,'2026-11-10 20:53:34',5000.00,'Selesai',NULL,'Pembayaran QRIS berhasil dikonfirmasi secara otomatis.','2026-11-10 13:53:34','2026-12-06 10:37:04','Pickup','QRIS',NULL,NULL,0.00,NULL,'Lunas','Terkirim',NULL,NULL,NULL),(24,'PS-20261111062641-93',7,NULL,NULL,0.00,'2026-11-11 06:26:41',14000.00,'Siap Diambil',NULL,'Pembayaran QRIS berhasil dikonfirmasi secara otomatis.','2026-11-10 23:26:41','2026-12-06 10:37:04','Pickup','QRIS',NULL,NULL,0.00,NULL,'Lunas','Siap Diambil',NULL,NULL,NULL),(25,'PS-20261111062834-44',7,NULL,NULL,0.00,'2026-11-11 06:28:34',6000.00,'Diproses',NULL,'Pembayaran QRIS berhasil dikonfirmasi secara otomatis.','2026-11-10 23:28:34','2026-12-06 10:37:04','Pickup','QRIS',NULL,NULL,0.00,NULL,'Lunas','Menunggu Diambil',NULL,NULL,NULL),(26,'PS-20261120141518-65',7,NULL,NULL,0.00,'2026-11-20 14:15:18',14000.00,'Diproses',NULL,'Pembayaran QRIS berhasil dikonfirmasi secara otomatis.','2026-11-20 07:15:18','2026-12-06 10:37:04','Pickup','QRIS',NULL,NULL,0.00,NULL,'Lunas','Menunggu Diambil',NULL,NULL,NULL),(27,'PS-20261201155314-17',7,NULL,NULL,0.00,'2026-12-01 08:53:14',14000.00,'Diproses',NULL,'Menunggu pembayaran QRIS melalui Xendit Sandbox. Pembayaran QRIS Xendit berhasil dikonfirmasi.','2026-12-01 08:53:14','2026-12-06 10:37:04','Pickup','QRIS',NULL,NULL,0.00,NULL,'Lunas','Menunggu Diambil',NULL,NULL,NULL),(28,'PS-20261201155337-34',7,NULL,NULL,0.00,'2026-12-01 08:53:37',7500.00,'Diproses',NULL,'Menunggu pembayaran QRIS melalui Xendit Sandbox. Pembayaran QRIS Xendit berhasil dikonfirmasi.','2026-12-01 08:53:37','2026-12-06 10:37:04','Pickup','QRIS',NULL,NULL,0.00,NULL,'Lunas','Menunggu Diambil',NULL,NULL,NULL),(29,'PS-20261201184956-33',7,NULL,NULL,0.00,'2026-12-01 11:49:56',30000.00,'Diproses',NULL,'Menunggu pembayaran QRIS melalui Xendit Sandbox. Pembayaran QRIS Xendit berhasil dikonfirmasi.','2026-12-01 11:49:56','2026-12-06 10:37:04','Pickup','QRIS',NULL,NULL,0.00,NULL,'Lunas','Menunggu Diambil',NULL,NULL,NULL),(30,'PS-20261201185029-99',7,NULL,NULL,0.00,'2026-12-01 11:50:29',30000.00,'Diproses',NULL,'Menunggu pembayaran QRIS melalui Xendit Sandbox. Pembayaran QRIS Xendit berhasil dikonfirmasi.','2026-12-01 11:50:29','2026-12-06 10:37:04','Pickup','QRIS',NULL,NULL,0.00,NULL,'Lunas','Menunggu Diambil',NULL,NULL,NULL),(31,'PS-20261201200057-33',7,6,'KRVC',18000.00,'2026-12-01 13:00:57',4500.00,'Diproses',NULL,'Menunggu pembayaran QRIS melalui Xendit Sandbox. Voucher KRVC akan digunakan setelah pembayaran berhasil. Pembayaran QRIS Xendit berhasil dikonfirmasi.','2026-12-01 13:00:57','2026-12-06 10:37:04','Pickup','QRIS',NULL,NULL,0.00,NULL,'Lunas','Menunggu Diambil',NULL,NULL,NULL),(32,'PS-20261206174254-94',8,NULL,NULL,0.00,'2026-12-06 10:42:54',14000.00,'Selesai',NULL,'Menunggu pembayaran QRIS melalui Xendit. Pembayaran QRIS Xendit berhasil dikonfirmasi.','2026-12-06 10:42:54','2026-12-06 10:49:07','Pickup','QRIS',NULL,NULL,0.00,NULL,'Lunas','Selesai',NULL,NULL,'2026-12-06 10:49:07'),(33,'PS-20261206174350-22',8,NULL,NULL,0.00,'2026-12-06 10:43:50',7500.00,'Siap Diambil',NULL,'Pesanan COD Pickup. Pembayaran dilakukan saat pengambilan pada hari pemesanan.','2026-12-06 10:43:50','2026-12-06 10:49:22','Pickup','COD',NULL,NULL,0.00,'2026-12-07 00:00:00','Belum Dibayar','Siap Diambil',NULL,NULL,NULL),(34,'PS-20261206180113-92',7,NULL,NULL,0.00,'2026-12-06 11:01:13',22000.00,'Diproses',NULL,'Menunggu pembayaran QRIS melalui Xendit. Pembayaran QRIS Xendit berhasil dikonfirmasi.','2026-12-06 11:01:13','2026-12-06 11:34:05','Kurir','QRIS','Kramat Jati','jalan jalan',8000.00,NULL,'Lunas','Siap Dikirim','blablabla ye',NULL,NULL);
/*!40000 ALTER TABLE `pesanan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `produk`
--

DROP TABLE IF EXISTS `produk`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `produk` (
  `id_produk` int NOT NULL AUTO_INCREMENT,
  `id_kategori` int DEFAULT NULL,
  `nama_produk` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `deskripsi` text COLLATE utf8mb4_general_ci,
  `harga` decimal(12,2) NOT NULL DEFAULT '0.00',
  `stok` int NOT NULL DEFAULT '0',
  `stok_minimum` int NOT NULL DEFAULT '5',
  `gambar` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `lokasi_rak` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_produk`),
  KEY `fk_produk_kategori` (`id_kategori`),
  CONSTRAINT `fk_produk_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `produk`
--

LOCK TABLES `produk` WRITE;
/*!40000 ALTER TABLE `produk` DISABLE KEYS */;
INSERT INTO `produk` VALUES (23,2,'Benang Jahit','BENANG JAHIT EXTRA 500 YARDS\r\n\r\nHarga Tertera adalah harga per 1 pcs \r\n\r\n\r\nMaterial : Polyester\r\nSatu Warna Tidak Boleh Campur\r\n\r\nREADY BANYAK WARNA DAN LENGKAP\r\n\r\n\r\nBenang jahit berkualitas yang halus dan elastis merk EXTRA yang sudah terkenal di kalangan penjahit rumahan, tailor, konveksi dan garment.\r\n\r\n\r\n\r\nBerat Bersih : 200 gram',0.00,980,120,'produk_6b0eb181e3e709.66648262.jpg',NULL,'2026-11-10 12:04:05'),(24,2,'Jarum Jahit','Jarum Jahit Tangan Set Wadah Bundar\r\nNetto: 50 gram\r\n- Warna Random sesuai stok\r\n- Harga per set',5000.00,74,6,'produk_6b0ec4a812e581.91732525.webp',NULL,'2026-11-10 12:06:39'),(25,2,'Kapur Jahit','Kapur Penanda Bahan/Tailor Chalk\r\n\r\nBerfungsi untuk menandai bahan (untuk pola atau penanda)\r\n\r\nMerk : Leo\r\n\r\nHARGA SATUAN\r\n\r\nTersedia dalam 4 pilihan warna :\r\n- Putih (White)\r\n- Kuning (Yellow)\r\n- Biru (Blue) \r\n- Merah (Red)',0.00,46,0,'produk_6b0ec490cc31c8.11536635.jpg',NULL,'2026-11-10 12:10:52'),(26,2,'Gunting Benang','SPESIFIKASI:\r\n\r\n➡ DIMENSI : 10,5x2,3cm\r\n\r\n➡ BAHAN : Stainless Steel\r\n\r\n➡ BERAT : 12g\r\n\r\n➡ DAFTAR AKSESORIS : 1X Gunting Benang Jahit\r\n\r\nWARNA DI KIRIM RANDOM SESUAI STOK YANG TERSEDIA',4500.00,24,6,'produk_6b0ec446dfc626.54903266.webp',NULL,'2026-11-10 12:14:25'),(27,2,'Gunting Bahan','Tajam, Tahan Karat, Tahan Lama\r\n\r\nMaterial bilah menggunakan baja tahan karat grade 2Cr13, yaitu stainless steel dengan kandungan kromium tinggi yang dikenal tahan terhadap karat dan korosi. Grade ini umum digunakan pada alat potong profesional karena mampu menjaga ketajaman lebih lama dibanding stainless steel standar.\r\n\r\nPotongan Lebih Rata dan Akurat\r\n\r\n\r\nSalah satu keunggulan utama gunting bahan ini adalah desain bilah dan handle yang sejajar datar dengan permukaan meja potong saat digunakan. Ketika bilah bawah meluncur rata di atas meja, kain tetap terbentang sempurna selama proses pemotongan. Hasilnya, pola potongan jauh lebih akurat dan garis lurus lebih konsisten.',50000.00,12,5,'produk_6b0ec436ceb7c6.66238275.webp',NULL,'2026-11-10 12:15:46'),(28,2,'Meteran Kain','Merk : Butterlfy\r\n\r\nMaterial: Plastik\r\n\r\nUkuran: 150cm / 60 inch\r\n\r\nLebar Meteran 1,3cm\r\n\r\nOriginal Butterfly\r\n\r\n\r\n\r\nWarna Random\r\n\r\nSangat berguna untuk pekerjaan tata busana, tailor ataupun industri pakaian, untuk mengukur bahan yang akan dipotong ,dijahit maupun mengukur badan.',2500.00,24,5,'produk_6b0ec428bda618.64447172.webp',NULL,'2026-11-10 12:18:03'),(29,2,'Pendedel Benang','PENDEDEL BENANG  WARNA WARNI\r\n\r\n\r\n\r\n● PENDEDEL BENANG KUALITAS BAGUS\r\n\r\n● MEMUDAHKAN MEMBUKA JAHITAN YANG SALAH DENGAN CEPAT\r\n\r\n● UJUNG TAJAM MEMUDAHKAN MENEMBUS SERAT KAIN\r\n\r\n● DESAIN ERGONOMIS DENGAN GAGANG NYAMAN DIGENGGAM\r\n\r\n● DILENGKAPI PENUTUP UNTUK KEAMANAN DAN HIGIENIS\r\n\r\n● RINGAN DAN MUDAH DIBAWA KEMANA SAJA\r\n\r\n\r\n\r\n● HARGA UNTUK 1 PCS\r\n\r\n● WARNA  RANDOM SESUAI STOK\r\n\r\n● UKURAN PENDEDEL 7CM,  DENGAN TUTUP 9CM',5000.00,24,5,'produk_6b0ec4016b66e1.67435402.webp',NULL,'2026-11-10 12:19:07'),(30,2,'Jarum Pentul','JARUM PENTUL ANTI KARAT \r\n\r\nSTAINLESS STILL, ANTI TUMPUL \r\n\r\n✔️MERK HAODIE DRESSMAKER PINS \r\n\r\n✔️HARGA UNTUK 1BOX MIKA \r\n\r\n✔️1 DUS ISI 20BOX MIKA\r\n\r\n✔️BERAT 22GRAM',0.00,35,0,'produk_6b0ec3f17c0bc5.19951424.webp',NULL,'2026-11-10 12:22:16'),(31,2,'Rader Tracing Wheel / Alat Pola Jahit Gerigi & Bulat','ader Tracing Wheel / Alat Pola Jahit Gerigi & Botak \r\n\r\nAlat Yang Berfungsi Untuk Memberikan Tanda ( Trace ) Di Bahan Atau Pola Jahit Yang Akan Dijahit Atau Dipotong\r\n\r\nWARNA RANDOM SESUAI STOK',0.00,21,10,'produk_6b0ec3b9d9bb28.07560921.webp',NULL,'2026-11-10 12:25:44'),(32,2,'Pensil Kapur / Pensil Bahan','Pensil Bahan / Pensil Kain / Pensil Kaca / Pencil Glass / Pensil Kapur \r\n\r\nHARGA TERTERA UNTUK 1 BIJI PENSIL!',0.00,72,0,'produk_6b0ec3975076a9.61318474.webp',NULL,'2026-11-10 12:32:20'),(33,1,'Pulpen JOYKO','OYKO Gel Pen Pulpen Pena GP-265NT Q3 Gel 0.5 mm\r\n\r\n\r\n\r\n>Product Size ( Ukuran Produk ) : Panjang 14.8 cm x Diameter 1 cm\r\n\r\n>Tip : 0.5 mm ( Needle Tip, Mata Pena Jarum )\r\n\r\n>Warna Tinta ( Ink Colors ) : Black ( Hitam ), Biru ( Blue ), Red ( Merah )\r\n\r\n>Smooth Writing\r\n\r\n>Soft Grip\r\n\r\n>Retractable\r\n\r\n>Harga 1 Pcs',0.00,156,0,'produk_6b0ec355a7b406.20048108.webp',NULL,'2026-11-10 13:18:42'),(34,1,'Pensil 2b JOYKO','Pensil 2B Joyko P-88\r\n\r\n\r\n\r\nkualitas bagus \r\n\r\nIsi pensil tebal dan Kuat, Lembut untuk menulis.\r\n\r\nHarga perBUAH = 1 PCS / Ecer / Satuan',4500.00,12,3,'produk_6b0ec32f89d037.86511061.webp',NULL,'2026-11-10 13:21:17'),(35,1,'Penghapus JOYKO','JOYKO Eraser Penghapus ER-105\r\n\r\n>Ukuran Produk : Panjang 4 cm x Lebar 2 cm x Tinggi 1 cm\r\n\r\n>Warna : Hitam\r\n\r\n>Super Clean Erasing ( Menghapus dengan sangat bersih )\r\n\r\n>Dust Free ( Tidak meninggalkan kotoran )\r\n\r\n>HARGA 1 PC',2500.00,24,5,'produk_6b0ec31e574fa4.19067725.webp',NULL,'2026-11-10 13:22:28'),(36,1,'Penggaris 30cm BUTTERFLY','Penggaris Plastik 30 Cm Transparan Merk Butterfly / PB EDUKASI ANAK – PBNB\r\n\r\n\r\n- Harga 1 Pcs\r\n\r\n- Ukuran : 30 cm\r\n\r\n- Bahan : Mika Transparan / Plastik',3500.00,12,3,'produk_6b0ec311d7b367.93628285.webp',NULL,'2026-11-10 13:23:59'),(37,1,'Buku Tulis Campus','[ 1 Buku ] Buku Tulis Campus Greebel 50 Lembar ( 1PCS ) CAMPUS BOXY B5 50-1R\r\n\r\nSpesifikasi Produk:\r\n\r\n> Harga 1 PCS (satu buah buku).\r\n\r\n> Ukuran buku B5 | Panjang 25 cm | Lebar 17,5 cm\r\n\r\n> Isi 50 lembar\r\n\r\n> Kertas 65 GSM berkualitas dengan ketebalan ideal, membantu mencegah tinta tembus agar hasil tulisan lebih rapi\r\n\r\n> Isi kertas bergaris\r\n\r\n> Tersedia dalam cover warna merah motif kotak-kotak',7500.00,10,5,'produk_6b0ec302d52854.13742076.webp','Rak 001','2026-11-10 13:26:02'),(38,1,'JOYKO Gunting Scissors Stainless Steel SC-828~848','JOYKO Gunting Scissors Stainless Steel SC-828~848\r\n\r\n>Product Size ( Ukuran Produk ) :\r\n\r\n-SC-828 : Panjang 12 cm x Tinggi 6.2 cm\r\n\r\n-SC-838 : Panjang 15.9 cm x Tinggi 5.7 cm\r\n\r\n-SC-848 : Panjang 20.9 cm x Tinggi 7.7 cm\r\n\r\n>Color ( Warna ) : Black ( Hitam )\r\n\r\n>Blade Material ( Bahan Pisau ) : Stainless Steel ( Baja Tahan Karat )\r\n\r\n>Strong and Sharp ( Kuat dan Tajam )\r\n\r\n>Hardened and Tempered\r\n\r\n>Untuk Sekolah, Kantor, dan Rumah\r\n\r\n>Harga 1 Pc',0.00,26,0,'produk_6b0ec2f1668169.02762667.webp',NULL,'2026-11-10 13:29:43'),(39,1,'Stapler JOYKO','JOYKO Stapler Stepler Jepretan HD-10\r\n\r\n\r\n>Product Size ( Ukuran Produk ) : Panjang 9 cm x Lebar 4.2 cm\r\n\r\n*WARNA DIKIRIM RANDOM SESUAI DENGAN PERSEDIAAN YANG ADA\r\n\r\n>Isi Stepler : Staples No. 10\r\n\r\n>Harga 1 Pc',14000.00,7,5,'produk_6b0ec2be94ce27.37318188.webp',NULL,'2026-11-10 13:31:51'),(40,1,'JOYKO Staples Isi Stapler Refill Stapler','JOYKO Staples Isi Stapler Refill Stapler No. 10 1 Box 1000 Pcs\r\n\r\n\r\n>Product Size ( Ukuran Produk ) :\r\n\r\n-No.10-1M : Panjang 10 x Lebar 5 mm\r\n\r\n-No.10S : Panjang 10 x Lebar 4.5 mm\r\n\r\n>Sharp Point ( Ujung Tajam dan Kuat )\r\n\r\n>Super Strong ( Super Kuat )\r\n\r\n>Dapat digunakan untuk Stapler JOYKO HD-10, HD-10CL, HD-10D, HD-10M, HD-10MP, HD-10SN, ST-9 ( dan lainnya yang menggunakan isi no. 10 )\r\n\r\n>Harga 1 Box Isi 1000 Pcs',0.00,48,0,'produk_6b0ec280d9d9d6.35050981.webp',NULL,'2026-11-10 13:35:29');
/*!40000 ALTER TABLE `produk` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `produk_varian`
--

DROP TABLE IF EXISTS `produk_varian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `produk_varian` (
  `id_varian` int NOT NULL AUTO_INCREMENT,
  `id_produk` int NOT NULL,
  `nama_varian` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `harga` decimal(12,2) NOT NULL DEFAULT '0.00',
  `stok` int NOT NULL DEFAULT '0',
  `stok_minimum` int NOT NULL DEFAULT '0',
  `lokasi_rak` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` enum('Aktif','Tidak Aktif') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Aktif',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_varian`),
  UNIQUE KEY `unik_produk_varian` (`id_produk`,`nama_varian`),
  CONSTRAINT `fk_produk_varian_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=43 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `produk_varian`
--

LOCK TABLES `produk_varian` WRITE;
/*!40000 ALTER TABLE `produk_varian` DISABLE KEYS */;
INSERT INTO `produk_varian` VALUES (4,23,'Hitam',3000.00,90,12,NULL,'Aktif','2026-11-10 12:04:05','2026-12-01 11:49:56'),(5,23,'Putih',3000.00,90,12,NULL,'Aktif','2026-11-10 12:04:05','2026-12-01 11:50:29'),(6,23,'Dongker / Navy',3000.00,100,12,NULL,'Aktif','2026-11-10 12:04:05','2026-11-10 13:45:47'),(7,23,'Merah Tua',3000.00,50,6,NULL,'Aktif','2026-11-10 12:04:05','2026-11-10 13:45:47'),(8,23,'Merah Terang',3000.00,50,6,NULL,'Aktif','2026-11-10 12:04:05','2026-11-10 13:45:47'),(9,23,'Coklat Tua',3000.00,50,6,NULL,'Aktif','2026-11-10 12:04:05','2026-11-10 13:45:47'),(10,23,'Coklat Muda',3000.00,50,6,NULL,'Aktif','2026-11-10 12:04:05','2026-11-10 13:45:47'),(11,23,'Kuning',3000.00,50,6,NULL,'Aktif','2026-11-10 12:04:05','2026-11-10 13:45:47'),(12,23,'Hijau Tua',3000.00,50,6,NULL,'Aktif','2026-11-10 12:04:05','2026-11-10 13:45:47'),(13,23,'Hijau Muda',3000.00,50,6,NULL,'Aktif','2026-11-10 12:04:05','2026-11-10 13:45:47'),(14,23,'Biru Muda',3000.00,50,6,NULL,'Aktif','2026-11-10 12:04:05','2026-11-10 13:45:47'),(15,23,'Cream',3000.00,50,6,NULL,'Aktif','2026-11-10 12:04:05','2026-11-10 13:45:47'),(16,23,'Pink',3000.00,50,6,NULL,'Aktif','2026-11-10 12:04:05','2026-11-10 13:45:47'),(17,23,'Ungu',3000.00,50,6,NULL,'Aktif','2026-11-10 12:04:05','2026-11-10 13:45:47'),(18,23,'Orange',3000.00,50,6,NULL,'Aktif','2026-11-10 12:04:05','2026-11-10 13:45:47'),(19,23,'Abu-abu Muda',3000.00,50,6,NULL,'Aktif','2026-11-10 12:04:05','2026-11-10 13:45:47'),(20,23,'Abu-abu Tua',3000.00,50,6,NULL,'Aktif','2026-11-10 12:04:05','2026-11-10 13:45:47'),(21,25,'Merah',3000.00,12,5,NULL,'Aktif','2026-11-10 12:10:52','2026-11-10 13:48:30'),(22,25,'Biru',3000.00,10,5,NULL,'Aktif','2026-11-10 12:10:52','2026-11-10 23:28:34'),(23,25,'Kuning',3000.00,12,5,NULL,'Aktif','2026-11-10 12:10:52','2026-11-10 13:48:30'),(24,25,'Putih',3000.00,12,5,NULL,'Aktif','2026-11-10 12:10:52','2026-11-10 13:48:30'),(25,30,'Hitam',5000.00,11,5,NULL,'Aktif','2026-11-10 12:22:16','2026-11-10 13:53:34'),(26,30,'Warna-warni',5000.00,24,5,NULL,'Aktif','2026-11-10 12:22:16','2026-11-10 13:47:15'),(27,31,'Gerigi',7500.00,9,5,NULL,'Aktif','2026-11-10 12:25:44','2026-12-01 13:00:57'),(28,31,'Bulat',7500.00,12,5,NULL,'Aktif','2026-11-10 12:25:44','2026-11-10 13:50:37'),(29,32,'Putih',4500.00,12,5,NULL,'Aktif','2026-11-10 12:32:20','2026-11-10 13:49:45'),(30,32,'Hitam',4500.00,12,5,NULL,'Aktif','2026-11-10 12:32:20','2026-11-10 13:49:45'),(31,32,'Biru',4500.00,12,5,NULL,'Aktif','2026-11-10 12:32:20','2026-11-10 13:49:45'),(32,32,'Hijau',4500.00,12,5,NULL,'Aktif','2026-11-10 12:32:20','2026-11-10 13:49:45'),(33,32,'Kuning',4500.00,12,5,NULL,'Aktif','2026-11-10 12:32:20','2026-11-10 13:50:07'),(34,32,'Merah',4500.00,12,5,NULL,'Aktif','2026-11-10 12:32:20','2026-11-10 13:50:07'),(35,33,'Hitam',4500.00,144,6,NULL,'Aktif','2026-11-10 13:18:42','2026-11-10 23:53:59'),(36,33,'Biru',4500.00,0,0,NULL,'Aktif','2026-11-10 13:18:42','2026-11-10 13:18:42'),(37,33,'Merah',4500.00,12,5,NULL,'Aktif','2026-11-10 13:18:42','2026-11-10 13:50:24'),(38,38,'SC-828',7000.00,10,3,NULL,'Aktif','2026-11-10 13:29:43','2026-11-10 13:47:45'),(39,38,'SC-838',11000.00,8,3,NULL,'Aktif','2026-11-10 13:29:43','2026-11-10 13:47:45'),(40,38,'SC-848',16500.00,8,3,NULL,'Aktif','2026-11-10 13:29:43','2026-11-10 13:47:45'),(41,40,'No. 10-1M',2500.00,24,5,NULL,'Aktif','2026-11-10 13:35:29','2026-11-10 13:48:03'),(42,40,'No. 10S',3000.00,24,5,NULL,'Aktif','2026-11-10 13:35:29','2026-11-10 13:48:03');
/*!40000 ALTER TABLE `produk_varian` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `produk_varian_gambar`
--

DROP TABLE IF EXISTS `produk_varian_gambar`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `produk_varian_gambar` (
  `id_gambar_varian` int NOT NULL AUTO_INCREMENT,
  `id_varian` int NOT NULL,
  `nama_gambar` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `urutan` int NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_gambar_varian`),
  KEY `idx_varian_gambar` (`id_varian`),
  CONSTRAINT `fk_gambar_produk_varian` FOREIGN KEY (`id_varian`) REFERENCES `produk_varian` (`id_varian`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=83 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `produk_varian_gambar`
--

LOCK TABLES `produk_varian_gambar` WRITE;
/*!40000 ALTER TABLE `produk_varian_gambar` DISABLE KEYS */;
INSERT INTO `produk_varian_gambar` VALUES (43,4,'varian_6b0eb181e76d63.64197801.jpg',1,'2026-12-01 11:37:37'),(44,5,'varian_6b0eb181ea1c88.46368785.jpg',1,'2026-12-01 11:37:37'),(45,6,'varian_6b0eb3c913f660.83063792.jpg',1,'2026-12-01 11:47:21'),(46,7,'varian_6b0eb3c9169507.59016544.jpg',1,'2026-12-01 11:47:21'),(47,8,'varian_6b0eb3c91d20d9.00183281.jpg',1,'2026-12-01 11:47:21'),(48,9,'varian_6b0eb3c92019d3.39412471.jpg',1,'2026-12-01 11:47:21'),(49,10,'varian_6b0eb3c9258715.16859864.jpg',1,'2026-12-01 11:47:21'),(50,11,'varian_6b0eb3c9284b33.08551618.jpg',1,'2026-12-01 11:47:21'),(51,12,'varian_6b0eb3c92bba61.74906303.jpg',1,'2026-12-01 11:47:21'),(52,13,'varian_6b0eb3c9345f10.03920830.jpg',1,'2026-12-01 11:47:21'),(53,14,'varian_6b0eb3c93916a8.80979724.jpg',1,'2026-12-01 11:47:21'),(54,15,'varian_6b0eb3c93ce698.05228420.jpg',1,'2026-12-01 11:47:21'),(55,16,'varian_6b0eb3c93fa012.26948520.jpg',1,'2026-12-01 11:47:21'),(56,17,'varian_6b0eb3c942f3b0.51560431.jpg',1,'2026-12-01 11:47:21'),(58,19,'varian_6b0eb3c95183a5.16715087.jpg',1,'2026-12-01 11:47:21'),(59,20,'varian_6b0eb3c9543b83.97795844.jpg',1,'2026-12-01 11:47:21'),(60,18,'varian_6b0eb404ab1702.97894317.jpg',1,'2026-12-01 11:48:20'),(61,41,'varian_6b0ec280df8f32.41607080.webp',1,'2026-12-01 12:50:08'),(62,42,'varian_6b0ec280e2a0b6.34468896.webp',1,'2026-12-01 12:50:08'),(63,38,'varian_6b0ec2f16ed116.84692184.webp',1,'2026-12-01 12:52:01'),(64,39,'varian_6b0ec2f17478b6.78481009.webp',1,'2026-12-01 12:52:01'),(65,40,'varian_6b0ec2f17ff3f0.68951280.webp',1,'2026-12-01 12:52:01'),(66,35,'varian_6b0ec355ab68f3.29471067.webp',1,'2026-12-01 12:53:41'),(67,36,'varian_6b0ec355af46c2.40083992.webp',1,'2026-12-01 12:53:41'),(68,37,'varian_6b0ec355b1ad11.28309153.webp',1,'2026-12-01 12:53:41'),(69,29,'varian_6b0ec3975463c7.09292313.webp',1,'2026-12-01 12:54:47'),(70,30,'varian_6b0ec39757b567.74104663.webp',1,'2026-12-01 12:54:47'),(71,31,'varian_6b0ec3975add51.56452036.webp',1,'2026-12-01 12:54:47'),(72,32,'varian_6b0ec3975e3d30.98516196.webp',1,'2026-12-01 12:54:47'),(73,33,'varian_6b0ec397666236.59461132.webp',1,'2026-12-01 12:54:47'),(74,34,'varian_6b0ec39769bec4.31968598.webp',1,'2026-12-01 12:54:47'),(75,27,'varian_6b0ec3b9dcafe0.85708202.webp',1,'2026-12-01 12:55:21'),(76,28,'varian_6b0ec3b9e05db6.65205901.webp',1,'2026-12-01 12:55:21'),(77,25,'varian_6b0ec3f1806911.86618675.webp',1,'2026-12-01 12:56:17'),(78,26,'varian_6b0ec3f186e587.18595181.webp',1,'2026-12-01 12:56:17'),(79,21,'varian_6b0ec490cf7f62.15305207.webp',1,'2026-12-01 12:58:56'),(80,22,'varian_6b0ec490d3b9f6.21562790.webp',1,'2026-12-01 12:58:56'),(81,23,'varian_6b0ec490e164e8.58415352.webp',1,'2026-12-01 12:58:56'),(82,24,'varian_6b0ec490e492f5.48399465.webp',1,'2026-12-01 12:58:56');
/*!40000 ALTER TABLE `produk_varian_gambar` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `supplier`
--

DROP TABLE IF EXISTS `supplier`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `supplier` (
  `id_supplier` int NOT NULL AUTO_INCREMENT,
  `kode_supplier` varchar(30) COLLATE utf8mb4_general_ci NOT NULL,
  `nama_supplier` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `nama_kontak` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `telepon` varchar(30) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `alamat` text COLLATE utf8mb4_general_ci,
  `keterangan` text COLLATE utf8mb4_general_ci,
  `status` enum('Aktif','Tidak Aktif') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Aktif',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_supplier`),
  UNIQUE KEY `kode_supplier` (`kode_supplier`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `supplier`
--

LOCK TABLES `supplier` WRITE;
/*!40000 ALTER TABLE `supplier` DISABLE KEYS */;
INSERT INTO `supplier` VALUES (5,'SUP001','CV Sumber JAYA','Susanti','089238249233','Sumberjaya@gmail.com','Jalan Raya Kebagusan','TOKO ATK LENGKAP','Aktif','2026-11-10 23:51:44','2026-11-10 23:51:44'),(6,'SUP002','SETIA JAYA ABADI','Dena','089238271423','setiajaya@gmail.com','jalan jatinegara','Peralatan JAHIT','Aktif','2026-11-10 23:52:57','2026-11-10 23:52:57');
/*!40000 ALTER TABLE `supplier` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tarif_pengiriman_kelurahan`
--

DROP TABLE IF EXISTS `tarif_pengiriman_kelurahan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tarif_pengiriman_kelurahan` (
  `id_tarif` int NOT NULL AUTO_INCREMENT,
  `kelurahan` varchar(80) NOT NULL,
  `tarif` decimal(12,2) NOT NULL DEFAULT '0.00',
  `aktif` tinyint(1) NOT NULL DEFAULT '0',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_tarif`),
  UNIQUE KEY `kelurahan` (`kelurahan`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tarif_pengiriman_kelurahan`
--

LOCK TABLES `tarif_pengiriman_kelurahan` WRITE;
/*!40000 ALTER TABLE `tarif_pengiriman_kelurahan` DISABLE KEYS */;
INSERT INTO `tarif_pengiriman_kelurahan` VALUES (1,'Kramat Jati',8000.00,1,'2026-12-06 10:56:47'),(2,'Batu Ampar',7000.00,1,'2026-12-06 10:56:47'),(3,'Balekambang',9000.00,1,'2026-12-06 10:56:47'),(4,'Kampung Tengah',4000.00,1,'2026-12-06 10:56:47'),(5,'Cililitan',10500.00,1,'2026-12-06 10:56:47'),(6,'Cawang',15000.00,1,'2026-12-06 10:56:47');
/*!40000 ALTER TABLE `tarif_pengiriman_kelurahan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ulasan`
--

DROP TABLE IF EXISTS `ulasan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ulasan` (
  `id_ulasan` int NOT NULL AUTO_INCREMENT,
  `id_produk` int NOT NULL,
  `id_pelanggan` int NOT NULL,
  `id_pesanan` int DEFAULT NULL,
  `rating` tinyint NOT NULL,
  `komentar` text COLLATE utf8mb4_general_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_ulasan`),
  UNIQUE KEY `unique_ulasan_produk_pelanggan_pesanan` (`id_produk`,`id_pelanggan`,`id_pesanan`),
  KEY `fk_ulasan_pelanggan` (`id_pelanggan`),
  KEY `fk_ulasan_pesanan` (`id_pesanan`),
  CONSTRAINT `fk_ulasan_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON DELETE CASCADE,
  CONSTRAINT `fk_ulasan_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE SET NULL,
  CONSTRAINT `fk_ulasan_produk` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ulasan`
--

LOCK TABLES `ulasan` WRITE;
/*!40000 ALTER TABLE `ulasan` DISABLE KEYS */;
/*!40000 ALTER TABLE `ulasan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `voucher`
--

DROP TABLE IF EXISTS `voucher`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `voucher` (
  `id_voucher` int NOT NULL AUTO_INCREMENT,
  `kode_voucher` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `nama_voucher` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `jenis_diskon` enum('Persen','Nominal') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Persen',
  `nilai_diskon` decimal(12,2) NOT NULL DEFAULT '0.00',
  `minimal_belanja` decimal(12,2) NOT NULL DEFAULT '0.00',
  `maksimal_diskon` decimal(12,2) DEFAULT NULL,
  `tanggal_mulai` datetime NOT NULL,
  `tanggal_berakhir` datetime NOT NULL,
  `kuota` int NOT NULL DEFAULT '0',
  `jumlah_digunakan` int NOT NULL DEFAULT '0',
  `status` enum('Aktif','Tidak Aktif') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Aktif',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_voucher`),
  UNIQUE KEY `kode_voucher` (`kode_voucher`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `voucher`
--

LOCK TABLES `voucher` WRITE;
/*!40000 ALTER TABLE `voucher` DISABLE KEYS */;
INSERT INTO `voucher` VALUES (5,'1.1','Diskon 10%','Persen',10.00,0.00,NULL,'2026-12-31 23:59:00','2027-01-01 23:59:00',100,0,'Aktif','2026-11-10 23:41:21','2026-12-01 12:01:07'),(6,'KRVC','Diskon 80%','Persen',80.00,0.00,NULL,'2026-11-20 13:25:00','2027-11-30 13:25:00',0,1,'Aktif','2026-11-20 06:26:08','2026-12-01 13:03:33');
/*!40000 ALTER TABLE `voucher` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-06 11:45:57
