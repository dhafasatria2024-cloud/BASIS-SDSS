-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 04, 2026 at 07:07 PM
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
-- Database: `basis`
--

-- --------------------------------------------------------

--
-- Table structure for table `akun_pengguna`
--

CREATE TABLE `akun_pengguna` (
  `nama` varchar(100) NOT NULL,
  `nim_nip` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('pengguna','admin') NOT NULL,
  `status_keanggotaan` enum('mahasiswa','dosen') NOT NULL,
  `id_akun` int(11) NOT NULL,
  `status_verifikasi` enum('menunggu','terverifikasi') NOT NULL DEFAULT 'terverifikasi'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `akun_pengguna`
--

INSERT INTO `akun_pengguna` (`nama`, `nim_nip`, `email`, `password`, `role`, `status_keanggotaan`, `id_akun`, `status_verifikasi`) VALUES
('Dhafa Satria', '24051430031', 'dhafa@gmail.com', '$2y$10$GnNllhU1Xvf5ObrZ7.ymieHiVo.YB033AWUPVQCWaB3OzoQQIuD1G', 'admin', 'mahasiswa', 6, 'terverifikasi'),
('Avistra Wildan', '24051430075', 'avistra@gmail.com', '$2y$10$3ynO4irCir1zpHd0tfiC4OH86iqxV/TNoloosVp2aKj6fCiTPaPiW', 'admin', 'mahasiswa', 7, 'terverifikasi'),
('Dhafa', '31', 'dhafa123@gmail.com', '$2y$10$wRFlVOV.0KAiY8oGg9K3I.TpEuXRrJkMbqI3prmTxsBTjnAHbWTsq', 'pengguna', 'mahasiswa', 8, 'terverifikasi');

-- --------------------------------------------------------

--
-- Table structure for table `berkas_data`
--

CREATE TABLE `berkas_data` (
  `id_berkas` int(11) NOT NULL,
  `format` varchar(10) NOT NULL,
  `nama_berkas` varchar(100) NOT NULL,
  `ukuran` int(11) NOT NULL,
  `path_file` varchar(255) NOT NULL,
  `id_dataset` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `berkas_data`
--

INSERT INTO `berkas_data` (`id_berkas`, `format`, `nama_berkas`, `ukuran`, `path_file`, `id_dataset`) VALUES
(3, 'XLSX', 'trial.xlsx', 18180, 'uploads/1796404420_trial.xlsx', 7);

-- --------------------------------------------------------

--
-- Table structure for table `dataset`
--

CREATE TABLE `dataset` (
  `id_dataset` int(11) NOT NULL,
  `judul` varchar(100) NOT NULL,
  `deskripsi` varchar(255) NOT NULL,
  `status` enum('menunggu','disetujui','ditolak') NOT NULL,
  `tanggal_unggah` date NOT NULL,
  `id_akun` int(11) NOT NULL,
  `id_kategori` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dataset`
--

INSERT INTO `dataset` (`id_dataset`, `judul`, `deskripsi`, `status`, `tanggal_unggah`, `id_akun`, `id_kategori`) VALUES
(7, 'Contoh', 'Contoh', 'disetujui', '2026-12-04', 8, 5);

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL,
  `deskripsi` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `deskripsi`) VALUES
(5, 'Ergonomi', 'Data antropometri, postur kerja, beban fisik, dan lingkungan kerja'),
(6, 'Kualitas', 'Data inspeksi produk, cacat produksi, dan pengendalian kualitas'),
(7, 'Produksi', 'Data waktu siklus, kapasitas lini, dan penjadwalan produksi'),
(8, 'Logistik', 'Data persediaan gudang, rute distribusi, dan rantai pasok'),
(9, 'Kesehatan', 'Contoh');

-- --------------------------------------------------------

--
-- Table structure for table `tinjauan`
--

CREATE TABLE `tinjauan` (
  `id_tinjauan` int(11) NOT NULL,
  `keputusan` enum('disetujui','ditolak') NOT NULL,
  `catatan` varchar(255) NOT NULL,
  `tanggal_tinjau` date NOT NULL,
  `id_dataset` int(11) NOT NULL,
  `id_akun` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tinjauan`
--

INSERT INTO `tinjauan` (`id_tinjauan`, `keputusan`, `catatan`, `tanggal_tinjau`, `id_dataset`, `id_akun`) VALUES
(3, 'disetujui', 'Mantap', '2026-12-04', 7, 6);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `akun_pengguna`
--
ALTER TABLE `akun_pengguna`
  ADD PRIMARY KEY (`id_akun`),
  ADD UNIQUE KEY `nim_nip` (`nim_nip`);

--
-- Indexes for table `berkas_data`
--
ALTER TABLE `berkas_data`
  ADD PRIMARY KEY (`id_berkas`),
  ADD UNIQUE KEY `id_dataset` (`id_dataset`),
  ADD UNIQUE KEY `id_berkas` (`id_berkas`),
  ADD UNIQUE KEY `id_berkas_2` (`id_berkas`);

--
-- Indexes for table `dataset`
--
ALTER TABLE `dataset`
  ADD PRIMARY KEY (`id_dataset`),
  ADD UNIQUE KEY `id_akun` (`id_akun`),
  ADD UNIQUE KEY `id_kategori` (`id_kategori`),
  ADD KEY `id_akun_2` (`id_akun`,`id_kategori`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indexes for table `tinjauan`
--
ALTER TABLE `tinjauan`
  ADD PRIMARY KEY (`id_tinjauan`),
  ADD UNIQUE KEY `id_dataset` (`id_dataset`),
  ADD UNIQUE KEY `id_akun` (`id_akun`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `akun_pengguna`
--
ALTER TABLE `akun_pengguna`
  MODIFY `id_akun` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `berkas_data`
--
ALTER TABLE `berkas_data`
  MODIFY `id_berkas` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `dataset`
--
ALTER TABLE `dataset`
  MODIFY `id_dataset` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `tinjauan`
--
ALTER TABLE `tinjauan`
  MODIFY `id_tinjauan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `berkas_data`
--
ALTER TABLE `berkas_data`
  ADD CONSTRAINT `berkas_data_ibfk_1` FOREIGN KEY (`id_dataset`) REFERENCES `dataset` (`id_dataset`) ON DELETE CASCADE;

--
-- Constraints for table `dataset`
--
ALTER TABLE `dataset`
  ADD CONSTRAINT `dataset_ibfk_1` FOREIGN KEY (`id_akun`) REFERENCES `akun_pengguna` (`id_akun`) ON DELETE CASCADE,
  ADD CONSTRAINT `dataset_ibfk_2` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON DELETE CASCADE;

--
-- Constraints for table `tinjauan`
--
ALTER TABLE `tinjauan`
  ADD CONSTRAINT `tinjauan_ibfk_1` FOREIGN KEY (`id_dataset`) REFERENCES `dataset` (`id_dataset`) ON DELETE CASCADE,
  ADD CONSTRAINT `tinjauan_ibfk_2` FOREIGN KEY (`id_akun`) REFERENCES `akun_pengguna` (`id_akun`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
