-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 25, 2026 at 06:13 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `fixnow_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `aktivitas_admin`
--

CREATE TABLE `aktivitas_admin` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `aktivitas` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chat`
--

CREATE TABLE `chat` (
  `id` int(11) NOT NULL,
  `tiket_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `pesan` text DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chat`
--

INSERT INTO `chat` (`id`, `tiket_id`, `sender_id`, `pesan`, `foto`, `created_at`) VALUES
(1, 1, 13, 'halo', NULL, '2026-06-25 07:28:37'),
(2, 7, 13, 'bang', NULL, '2026-06-25 14:08:04');

-- --------------------------------------------------------

--
-- Table structure for table `chat_service`
--

CREATE TABLE `chat_service` (
  `id` int(11) NOT NULL,
  `tiket_id` int(11) NOT NULL,
  `pengirim_id` int(11) NOT NULL,
  `pesan` text NOT NULL,
  `waktu` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chat_service`
--

INSERT INTO `chat_service` (`id`, `tiket_id`, `pengirim_id`, `pesan`, `waktu`) VALUES
(1, 1, 10, 'mm', '2026-06-25 06:05:41'),
(3, 7, 10, 'halo', '2026-06-25 14:51:11'),
(4, 1, 13, 'halo', '2026-06-25 14:58:25'),
(5, 7, 13, 'bang', '2026-06-25 14:58:25'),
(7, 7, 13, 'halo abang ganteng ', '2026-06-25 14:59:23'),
(8, 7, 10, 'halo abangg', '2026-06-25 14:59:50'),
(9, 7, 13, 'bang mau order', '2026-06-25 15:38:24'),
(10, 7, 10, 'shiap mas', '2026-06-25 15:39:06'),
(11, 8, 13, 'halo abang ganteng ', '2026-06-25 15:56:35'),
(12, 8, 10, 'shiap mas', '2026-06-25 15:57:58'),
(13, 8, 13, 'halo abang ganteng ', '2026-06-25 16:07:38'),
(14, 8, 10, 'shiap mas', '2026-06-25 16:08:29');

-- --------------------------------------------------------

--
-- Table structure for table `detail_sparepart_service`
--

CREATE TABLE `detail_sparepart_service` (
  `id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `sparepart_id` int(11) NOT NULL,
  `qty` int(11) DEFAULT 1,
  `harga` decimal(12,2) DEFAULT 0.00,
  `subtotal` decimal(12,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `estimasi`
--

CREATE TABLE `estimasi` (
  `id` int(11) NOT NULL,
  `tiket_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `biaya_estimasi` decimal(12,2) NOT NULL,
  `catatan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `laporan_keuangan`
--

CREATE TABLE `laporan_keuangan` (
  `id` int(11) NOT NULL,
  `tiket_id` int(11) NOT NULL,
  `harga_sparepart` int(11) DEFAULT 0,
  `harga_jasa` int(11) DEFAULT 0,
  `total_bayar` int(11) DEFAULT 0,
  `tanggal_transaksi` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `laporan_keuangan`
--

INSERT INTO `laporan_keuangan` (`id`, `tiket_id`, `harga_sparepart`, `harga_jasa`, `total_bayar`, `tanggal_transaksi`) VALUES
(1, 5, 500000, 200000, 700000, '2026-06-25 16:20:06');

-- --------------------------------------------------------

--
-- Table structure for table `log_aktivitas`
--

CREATE TABLE `log_aktivitas` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `aktivitas` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `judul` varchar(255) DEFAULT NULL,
  `pesan` text DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pengambilan_hp`
--

CREATE TABLE `pengambilan_hp` (
  `id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `nama_penerima` varchar(100) NOT NULL,
  `no_hp_penerima` varchar(20) DEFAULT NULL,
  `tanggal_ambil` datetime NOT NULL,
  `status_pembayaran` enum('belum_lunas','lunas') DEFAULT 'belum_lunas',
  `catatan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pengaturan`
--

CREATE TABLE `pengaturan` (
  `id` int(11) NOT NULL,
  `nama_toko` varchar(100) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `telepon` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rating`
--

CREATE TABLE `rating` (
  `id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` int(11) DEFAULT NULL CHECK (`rating` between 1 and 5),
  `ulasan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `service`
--

CREATE TABLE `service` (
  `id` int(11) NOT NULL,
  `tiket_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `kerusakan` text NOT NULL,
  `tindakan` text DEFAULT NULL,
  `biaya_jasa` decimal(12,2) DEFAULT 0.00,
  `biaya_sparepart` decimal(12,2) DEFAULT 0.00,
  `total_biaya` decimal(12,2) DEFAULT 0.00,
  `tanggal_masuk` date NOT NULL,
  `tanggal_keluar` date DEFAULT NULL,
  `status` enum('antrian','proses','selesai','diambil') DEFAULT 'antrian',
  `is_locked` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `service_history`
--

CREATE TABLE `service_history` (
  `id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `super_admin_id` int(11) NOT NULL,
  `aksi` enum('edit','hapus') NOT NULL,
  `data_lama` longtext DEFAULT NULL,
  `data_baru` longtext DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sparepart`
--

CREATE TABLE `sparepart` (
  `id` int(11) NOT NULL,
  `nama_sparepart` varchar(100) NOT NULL,
  `kategori` varchar(100) DEFAULT NULL,
  `stok` int(11) DEFAULT 0,
  `harga_beli` decimal(12,2) DEFAULT 0.00,
  `harga_jual` decimal(12,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tiket_service`
--

CREATE TABLE `tiket_service` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `merk_hp` varchar(100) NOT NULL,
  `tipe_hp` varchar(100) NOT NULL,
  `imei` varchar(30) DEFAULT NULL,
  `keluhan` text NOT NULL,
  `foto_kerusakan` varchar(255) DEFAULT NULL,
  `status` enum('menunggu','dicek','menunggu_persetujuan','diperbaiki','selesai','diambil','ditolak') DEFAULT 'menunggu',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `tanggal_masuk` date DEFAULT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `nomor_nota` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tiket_service`
--

INSERT INTO `tiket_service` (`id`, `user_id`, `merk_hp`, `tipe_hp`, `imei`, `keluhan`, `foto_kerusakan`, `status`, `created_at`, `tanggal_masuk`, `tanggal_selesai`, `nomor_nota`) VALUES
(1, 13, 'inpinix', 'note50', NULL, 'lcd', '1782358959_download (1).png', 'ditolak', '2026-06-25 03:42:39', NULL, NULL, NULL),
(2, 13, 'samsung', 's21', '09876543234567890', '[Kontak Hubungi: 082334973337] rusak karena air lcd', '1782375512_289.jpg', 'ditolak', '2026-06-25 08:18:32', NULL, NULL, NULL),
(3, 13, 'oppo', 'reno11', '12345678', '[Kontak Hubungi: 08234546234] lcd', '1782376139_184.jpg', 'ditolak', '2026-06-25 08:28:59', NULL, NULL, NULL),
(4, 13, 'iphone', 'ip 14', '13124355678', '[Kontak Hubungi: 09878766545] lcd', '1782376311_907.jpg', 'ditolak', '2026-06-25 08:31:51', NULL, NULL, NULL),
(5, 13, 'samsung', 's21', '13124355678', '[Kontak Hubungi: 082334973337] lcd', '1782376821_707.jpg', 'selesai', '2026-06-25 08:40:21', NULL, NULL, NULL),
(6, 13, 'samsung', 's24', '09876543567', '[Kontak Hubungi: 082345789987] lcd', '1782383206_575.png', 'ditolak', '2026-06-25 10:26:46', NULL, NULL, NULL),
(7, 13, 'iphone ', '15', '09876543567', '[Kontak Hubungi: 082345789987] lcd', '1782383235_233.png', 'diperbaiki', '2026-06-25 10:27:15', NULL, NULL, NULL),
(8, 13, 'iphone ', '15', '09876543567', '[Kontak Hubungi: 082345789987] lcd', '1782402782_327.png', 'menunggu', '2026-06-25 15:53:02', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tracking_service`
--

CREATE TABLE `tracking_service` (
  `id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `status` varchar(100) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `alamat` text DEFAULT NULL,
  `role` enum('pelanggan','admin','super_admin') DEFAULT 'pelanggan',
  `foto_profil` varchar(255) DEFAULT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama_lengkap`, `email`, `password`, `no_hp`, `alamat`, `role`, `foto_profil`, `status`, `created_at`, `updated_at`) VALUES
(10, 'Admin FixNow', 'admin@fixnow.com', '$2y$10$oRD0bUeW1lxe4ki.Nm18eeM4k3jUGv6FBmNRsx5vAVAJZbfjlUm4C', '081234567890', NULL, 'admin', NULL, 'aktif', '2026-06-25 03:17:50', '2026-06-25 03:28:40'),
(11, 'Super Admin', 'superadmin@fixnow.com', '$2y$10$4OebEtYbiYjqarzbTKBOjOX/7xwWDs3G8.cygr8QXyKq81Fazk0eS', '081234567891', NULL, 'super_admin', NULL, 'aktif', '2026-06-25 03:17:50', '2026-06-25 03:29:38'),
(13, 'jeki', 'jeki@gmail.com', '$2y$10$ZH2R.oXoGLxTE4Y.OHurQeMoIFjLxEncSpVTkE4AOOKyRmAHduPsu', '08234567654', 'kutisari gg 2', 'pelanggan', NULL, 'aktif', '2026-06-25 03:40:58', '2026-06-25 03:40:58');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `aktivitas_admin`
--
ALTER TABLE `aktivitas_admin`
  ADD PRIMARY KEY (`id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indexes for table `chat`
--
ALTER TABLE `chat`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tiket_id` (`tiket_id`),
  ADD KEY `sender_id` (`sender_id`);

--
-- Indexes for table `chat_service`
--
ALTER TABLE `chat_service`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tiket_id` (`tiket_id`),
  ADD KEY `pengirim_id` (`pengirim_id`);

--
-- Indexes for table `detail_sparepart_service`
--
ALTER TABLE `detail_sparepart_service`
  ADD PRIMARY KEY (`id`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `sparepart_id` (`sparepart_id`);

--
-- Indexes for table `estimasi`
--
ALTER TABLE `estimasi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tiket_id` (`tiket_id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indexes for table `laporan_keuangan`
--
ALTER TABLE `laporan_keuangan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tiket_id` (`tiket_id`);

--
-- Indexes for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `pengambilan_hp`
--
ALTER TABLE `pengambilan_hp`
  ADD PRIMARY KEY (`id`),
  ADD KEY `service_id` (`service_id`);

--
-- Indexes for table `pengaturan`
--
ALTER TABLE `pengaturan`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `rating`
--
ALTER TABLE `rating`
  ADD PRIMARY KEY (`id`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `service`
--
ALTER TABLE `service`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tiket_id` (`tiket_id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indexes for table `service_history`
--
ALTER TABLE `service_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `super_admin_id` (`super_admin_id`);

--
-- Indexes for table `sparepart`
--
ALTER TABLE `sparepart`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tiket_service`
--
ALTER TABLE `tiket_service`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `tracking_service`
--
ALTER TABLE `tracking_service`
  ADD PRIMARY KEY (`id`),
  ADD KEY `service_id` (`service_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `aktivitas_admin`
--
ALTER TABLE `aktivitas_admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chat`
--
ALTER TABLE `chat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `chat_service`
--
ALTER TABLE `chat_service`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `detail_sparepart_service`
--
ALTER TABLE `detail_sparepart_service`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `estimasi`
--
ALTER TABLE `estimasi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `laporan_keuangan`
--
ALTER TABLE `laporan_keuangan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pengambilan_hp`
--
ALTER TABLE `pengambilan_hp`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pengaturan`
--
ALTER TABLE `pengaturan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rating`
--
ALTER TABLE `rating`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `service`
--
ALTER TABLE `service`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `service_history`
--
ALTER TABLE `service_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sparepart`
--
ALTER TABLE `sparepart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tiket_service`
--
ALTER TABLE `tiket_service`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `tracking_service`
--
ALTER TABLE `tracking_service`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `aktivitas_admin`
--
ALTER TABLE `aktivitas_admin`
  ADD CONSTRAINT `aktivitas_admin_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `chat`
--
ALTER TABLE `chat`
  ADD CONSTRAINT `chat_ibfk_1` FOREIGN KEY (`tiket_id`) REFERENCES `tiket_service` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chat_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chat_service`
--
ALTER TABLE `chat_service`
  ADD CONSTRAINT `chat_service_ibfk_1` FOREIGN KEY (`tiket_id`) REFERENCES `tiket_service` (`id`),
  ADD CONSTRAINT `chat_service_ibfk_2` FOREIGN KEY (`pengirim_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `detail_sparepart_service`
--
ALTER TABLE `detail_sparepart_service`
  ADD CONSTRAINT `detail_sparepart_service_ibfk_1` FOREIGN KEY (`service_id`) REFERENCES `service` (`id`),
  ADD CONSTRAINT `detail_sparepart_service_ibfk_2` FOREIGN KEY (`sparepart_id`) REFERENCES `sparepart` (`id`);

--
-- Constraints for table `estimasi`
--
ALTER TABLE `estimasi`
  ADD CONSTRAINT `estimasi_ibfk_1` FOREIGN KEY (`tiket_id`) REFERENCES `tiket_service` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `estimasi_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `laporan_keuangan`
--
ALTER TABLE `laporan_keuangan`
  ADD CONSTRAINT `laporan_keuangan_ibfk_1` FOREIGN KEY (`tiket_id`) REFERENCES `tiket_service` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD CONSTRAINT `log_aktivitas_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD CONSTRAINT `notifikasi_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `pengambilan_hp`
--
ALTER TABLE `pengambilan_hp`
  ADD CONSTRAINT `pengambilan_hp_ibfk_1` FOREIGN KEY (`service_id`) REFERENCES `service` (`id`);

--
-- Constraints for table `rating`
--
ALTER TABLE `rating`
  ADD CONSTRAINT `rating_ibfk_1` FOREIGN KEY (`service_id`) REFERENCES `service` (`id`),
  ADD CONSTRAINT `rating_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `service`
--
ALTER TABLE `service`
  ADD CONSTRAINT `service_ibfk_1` FOREIGN KEY (`tiket_id`) REFERENCES `tiket_service` (`id`),
  ADD CONSTRAINT `service_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `service_history`
--
ALTER TABLE `service_history`
  ADD CONSTRAINT `service_history_ibfk_1` FOREIGN KEY (`service_id`) REFERENCES `service` (`id`),
  ADD CONSTRAINT `service_history_ibfk_2` FOREIGN KEY (`super_admin_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `tiket_service`
--
ALTER TABLE `tiket_service`
  ADD CONSTRAINT `tiket_service_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tracking_service`
--
ALTER TABLE `tracking_service`
  ADD CONSTRAINT `tracking_service_ibfk_1` FOREIGN KEY (`service_id`) REFERENCES `service` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
