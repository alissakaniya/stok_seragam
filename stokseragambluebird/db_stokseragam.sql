-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 14, 2026 at 12:45 AM
-- Server version: 8.0.30
-- PHP Version: 8.3.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_stokseragam`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`, `created_at`) VALUES
(1, 'admin', '$2y$10$Z977Zhix6OSi6DC3iEB.x.H8l0mOVKK4bNlx0fNLRJUgg/t.teyHC', '2026-11-24 02:01:29');

-- --------------------------------------------------------

--
-- Table structure for table `items`
--

CREATE TABLE `items` (
  `id` int NOT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `stok` int NOT NULL DEFAULT '0',
  `ukuran` varchar(30) NOT NULL DEFAULT 'Belum ditentukan'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `items`
--

INSERT INTO `items` (`id`, `nama_barang`, `stok`, `ukuran`) VALUES
(1, 'Baju Batik', 20, 'Belum ditentukan'),
(2, 'Rompi', 0, 'Belum ditentukan'),
(3, 'Celana', 0, 'Belum ditentukan'),
(4, 'Baju Batik', 10, 'S'),
(5, 'Baju Batik', 23, 'M'),
(6, 'Baju Batik', 10, 'L'),
(7, 'Baju Batik', 15, 'XL'),
(8, 'Baju Batik', 14, 'XXL'),
(9, 'Rompi', 0, 'S'),
(10, 'Rompi', 0, 'M'),
(11, 'Rompi', 1, 'L'),
(12, 'Rompi', 0, 'XL'),
(13, 'Rompi', 0, 'XXL'),
(14, 'Celana', 18, '32'),
(15, 'Celana', 26, '34'),
(16, 'Celana', 20, '36'),
(17, 'Celana', 15, '38'),
(18, 'Celana', 11, '40'),
(19, 'Celana', 8, '42'),
(20, 'Celana', 7, '44'),
(21, 'Celana', 5, '46'),
(22, 'Celana', 5, '48');

-- --------------------------------------------------------

--
-- Table structure for table `stock_transactions`
--

CREATE TABLE `stock_transactions` (
  `id` int NOT NULL,
  `item_id` int NOT NULL,
  `jenis` enum('masuk','keluar') NOT NULL,
  `jumlah` int NOT NULL,
  `stok_sebelum` int NOT NULL,
  `stok_sesudah` int NOT NULL,
  `keterangan` text,
  `tanggal` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `stock_transactions`
--

INSERT INTO `stock_transactions` (`id`, `item_id`, `jenis`, `jumlah`, `stok_sebelum`, `stok_sesudah`, `keterangan`, `tanggal`) VALUES
(1, 1, 'masuk', 20, 0, 20, '', '2026-11-24 09:05:24'),
(2, 6, 'masuk', 12, 0, 12, 'Baju Batik ukuran L', '2026-11-24 13:36:48'),
(3, 4, 'masuk', 10, 0, 10, 'Baju Batik ukuran S', '2026-11-24 13:37:03'),
(4, 5, 'masuk', 25, 0, 25, 'Baju Batik ukuran M', '2026-11-24 13:37:25'),
(5, 7, 'masuk', 15, 0, 15, 'Baju Batik ukuran XL', '2026-11-24 13:37:46'),
(6, 8, 'masuk', 14, 0, 14, 'Baju Batik ukuran XXL', '2026-11-24 13:38:11'),
(7, 14, 'masuk', 20, 0, 20, 'Celana ukuran 32', '2026-11-24 13:39:02'),
(8, 15, 'masuk', 30, 0, 30, 'Celana ukuran 34', '2026-11-24 13:39:53'),
(9, 16, 'masuk', 20, 0, 20, 'Celana ukuran 36', '2026-11-24 13:40:15'),
(10, 17, 'masuk', 15, 0, 15, 'Celana ukuran 38', '2026-11-24 13:40:31'),
(11, 18, 'masuk', 13, 0, 13, 'Celana ukuran 40', '2026-11-24 13:40:43'),
(12, 19, 'masuk', 10, 0, 10, 'Celana ukuran 42', '2026-11-24 13:40:55'),
(13, 20, 'masuk', 7, 0, 7, 'Celana ukuran 44', '2026-11-24 13:41:07'),
(14, 21, 'masuk', 5, 0, 5, 'Celana ukuran 46', '2026-11-24 13:41:27'),
(15, 22, 'masuk', 5, 0, 5, 'Celana ukuran 48', '2026-11-24 13:41:38'),
(16, 5, 'keluar', 2, 25, 23, 'Baju Batik ukuran M', '2026-11-24 13:47:12'),
(17, 11, 'masuk', 1, 0, 1, 'Penyesuaian stok Rompi ukuran L', '2026-12-07 19:14:30'),
(18, 19, 'keluar', 2, 10, 8, 'Celana ukuran 42', '2026-12-07 19:36:49'),
(19, 15, 'keluar', 2, 30, 28, 'Celana ukuran 34', '2026-12-07 19:36:59'),
(20, 18, 'keluar', 2, 13, 11, 'Celana ukuran 40', '2026-12-07 19:37:07'),
(21, 14, 'keluar', 2, 20, 18, 'Celana ukuran 32', '2026-12-07 19:37:19'),
(22, 15, 'keluar', 2, 28, 26, 'Celana ukuran 34', '2026-12-07 19:37:40'),
(23, 6, 'keluar', 2, 12, 10, 'Baju Batik ukuran L', '2026-12-07 19:37:52');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `items`
--
ALTER TABLE `items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `stock_transactions`
--
ALTER TABLE `stock_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `item_id` (`item_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `items`
--
ALTER TABLE `items`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `stock_transactions`
--
ALTER TABLE `stock_transactions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `stock_transactions`
--
ALTER TABLE `stock_transactions`
  ADD CONSTRAINT `stock_transactions_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
