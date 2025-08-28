-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 19, 2025 at 05:58 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `spk_laptop`
--

-- --------------------------------------------------------

--
-- Table structure for table `alternatif`
--

CREATE TABLE `alternatif` (
  `id` int(11) NOT NULL,
  `nama_produk` varchar(255) NOT NULL,
  `jumlah_core` int(11) NOT NULL,
  `base_clock` float NOT NULL,
  `max_turbo` float NOT NULL,
  `tipe_gpu` varchar(50) NOT NULL,
  `memori_gpu` varchar(50) NOT NULL,
  `ukuran_ram` int(11) NOT NULL,
  `tipe_ram` varchar(20) DEFAULT NULL,
  `penyimpanan` varchar(50) NOT NULL,
  `ukuran_layar` float NOT NULL,
  `resolusi_layar` varchar(20) NOT NULL,
  `jenis_layar` varchar(20) NOT NULL,
  `baterai` float NOT NULL,
  `harga` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `alternatif`
--

INSERT INTO `alternatif` (`id`, `nama_produk`, `jumlah_core`, `base_clock`, `max_turbo`, `tipe_gpu`, `memori_gpu`, `ukuran_ram`, `tipe_ram`, `penyimpanan`, `ukuran_layar`, `resolusi_layar`, `jenis_layar`, `baterai`, `harga`) VALUES
(1, 'Acer Aspire Lite AL14-71P-53TG Intel Core i5 13500H', 12, 3.5, 4.7, 'Intel Iris Xe graphics', 'Integrated', 16, 'DDR5', '512 GB SSD', 14, 'FHD', 'IPS', 58, 9099000),
(2, 'HP 14 ep0018TU ep0019TU Intel Core i7-1355U', 10, 1.2, 5, 'Intel Iris Xe graphics', 'Integrated', 16, 'DDR4', '512 GB SSD', 14, 'FHD', 'IPS', 41, 11699000),
(3, 'Lenovo IdeaPad Slim 5 Pro 14ACN6 NRID NSID AMD Ryzen 7 5800U', 8, 3.8, 5.1, 'NVIDIA GeForce MX 450', '2 GB', 16, 'DDR4', '512 GB SSD', 14, 'QHD', 'IPS', 56, 13299000),
(4, 'HP Pavilion x360 14-ek1005TU Intel Core i5-1335U', 10, 1.3, 4.6, 'Intel Iris Xe graphics', 'Integrated', 16, 'DDR4', '512 GB SSD', 14, 'FHD', 'IPS', 43, 13499000),
(5, 'Acer Nitro 5 AN515-58-59X8 Intel Core i5-12500H', 12, 2.5, 4.5, 'NVIDIA GeForce RTX 3050', '4 GB', 8, 'DDR4', '512 GB SSD', 15.6, 'FHD', 'IPS', 57, 14299000),
(6, 'Asus Vivobook 14 A1404VA-VIPS751 VIPS752 Intel Core i7-1355U', 10, 1.2, 5, 'Intel Iris Xe graphics', 'Integrated', 8, 'DDR4', '512 GB SSD', 14, 'FHD', 'IPS', 45, 10849000),
(7, 'Advan Workplus Ryzen 5-6600H AMD Ryzen 5 6600H', 6, 3.3, 4.5, 'AMD Radeon Graphics', 'Integrated', 16, 'DDR5', '512 GB SSD', 14, 'FHD', 'IPS', 58, 7599000);

-- --------------------------------------------------------

--
-- Table structure for table `hasil`
--

CREATE TABLE `hasil` (
  `id` int(11) NOT NULL,
  `id_alternatif` int(11) NOT NULL,
  `skor` float NOT NULL,
  `peringkat` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hasil`
--

INSERT INTO `hasil` (`id`, `id_alternatif`, `skor`, `peringkat`) VALUES
(1, 1, 0, 1),
(2, 2, 0, 1),
(3, 3, 0, 1),
(4, 4, 0, 1),
(5, 5, 0, 1),
(6, 6, 0, 1),
(7, 7, 0, 1);

-- --------------------------------------------------------

--
-- Table structure for table `jawaban_rating`
--

CREATE TABLE `jawaban_rating` (
  `id` int(11) NOT NULL,
  `id_mahasiswa` int(11) DEFAULT NULL,
  `id_kriteria` int(11) DEFAULT NULL,
  `nilai` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kriteria`
--

CREATE TABLE `kriteria` (
  `id` int(11) NOT NULL,
  `nama` varchar(50) NOT NULL,
  `bobot_final` float DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kriteria`
--

INSERT INTO `kriteria` (`id`, `nama`, `bobot_final`) VALUES
(1, 'C1 - Jumlah Core', 1),
(2, 'C2 - Base Clock Speed', 1),
(3, 'C3 - Max Turbo Speed', 0.9),
(4, 'C4 - Tipe GPU', 0.7),
(5, 'C5 - Memori GPU', 0.07),
(6, 'C6 - Ukuran RAM', 0.07),
(7, 'C7 - Tipe RAM', 0.07),
(8, 'C8 - Penyimpanan', 0.14),
(9, 'C9 - Ukuran Layar', 0.03),
(10, 'C10 - Resolusi Layar', 0.03),
(11, 'C11 - Jenis Layar', 0.04),
(12, 'C12 - Baterai', 0.1),
(13, 'C13 - Harga', 0.1);

-- --------------------------------------------------------

--
-- Table structure for table `nilai`
--

CREATE TABLE `nilai` (
  `id` int(11) NOT NULL,
  `id_alternatif` int(11) NOT NULL,
  `C1` int(11) DEFAULT NULL,
  `C2` decimal(10,2) DEFAULT NULL,
  `C3` decimal(10,2) DEFAULT NULL,
  `C4` decimal(10,2) DEFAULT NULL,
  `C5` int(11) DEFAULT NULL,
  `C6` int(11) DEFAULT NULL,
  `C7` int(11) DEFAULT NULL,
  `C8` int(11) DEFAULT NULL,
  `C9` int(11) DEFAULT NULL,
  `C10` int(11) DEFAULT NULL,
  `C11` int(11) DEFAULT NULL,
  `C12` int(11) DEFAULT NULL,
  `C13` bigint(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `nilai`
--

INSERT INTO `nilai` (`id`, `id_alternatif`, `C1`, `C2`, `C3`, `C4`, `C5`, `C6`, `C7`, `C8`, `C9`, `C10`, `C11`, `C12`, `C13`) VALUES
(1, 1, 12, 3.50, 4.70, 1.00, 1, 16, 2, 2, 14, 2, 3, 58, 9099000),
(2, 2, 10, 1.20, 5.00, 1.00, 1, 16, 1, 2, 14, 2, 3, 41, 11699000),
(3, 3, 8, 3.80, 5.10, 2.00, 1, 16, 1, 2, 14, 3, 3, 56, 13299000),
(4, 4, 10, 1.30, 4.60, 1.00, 1, 16, 1, 2, 14, 2, 3, 43, 13499000),
(5, 5, 12, 2.50, 4.50, 3.00, 2, 8, 1, 2, 15, 2, 3, 57, 14299000),
(6, 6, 10, 1.20, 5.00, 1.00, 1, 8, 1, 2, 14, 2, 3, 45, 10849000),
(7, 7, 6, 3.30, 4.50, 2.00, 1, 16, 2, 2, 14, 2, 3, 58, 7599000);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`) VALUES
(1, 'MMM', 'maikelsanjaya24@gmail.com', '$2y$10$qCgHybKt6gfArDClRrAnKuSx/V8XOs3MSY8L2KfB7bIJKCokyyyfW', 'admin'),
(2, 'tttt', 'adityazoni08@gmail.com', '$2y$10$CnpcgJALsgIY0I6NF5GURe7Mw2itVuyg8hfpe.O.NCJFI.88ByMVa', 'user');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `alternatif`
--
ALTER TABLE `alternatif`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nama_produk` (`nama_produk`);

--
-- Indexes for table `hasil`
--
ALTER TABLE `hasil`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_alternatif` (`id_alternatif`);

--
-- Indexes for table `jawaban_rating`
--
ALTER TABLE `jawaban_rating`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_mahasiswa` (`id_mahasiswa`),
  ADD KEY `id_kriteria` (`id_kriteria`);

--
-- Indexes for table `kriteria`
--
ALTER TABLE `kriteria`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `nilai`
--
ALTER TABLE `nilai`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_alternatif` (`id_alternatif`);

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
-- AUTO_INCREMENT for table `alternatif`
--
ALTER TABLE `alternatif`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `hasil`
--
ALTER TABLE `hasil`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `jawaban_rating`
--
ALTER TABLE `jawaban_rating`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `kriteria`
--
ALTER TABLE `kriteria`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `nilai`
--
ALTER TABLE `nilai`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `hasil`
--
ALTER TABLE `hasil`
  ADD CONSTRAINT `hasil_ibfk_1` FOREIGN KEY (`id_alternatif`) REFERENCES `alternatif` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `jawaban_rating`
--
ALTER TABLE `jawaban_rating`
  ADD CONSTRAINT `jawaban_rating_ibfk_1` FOREIGN KEY (`id_mahasiswa`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `jawaban_rating_ibfk_2` FOREIGN KEY (`id_kriteria`) REFERENCES `kriteria` (`id`);

--
-- Constraints for table `nilai`
--
ALTER TABLE `nilai`
  ADD CONSTRAINT `nilai_ibfk_1` FOREIGN KEY (`id_alternatif`) REFERENCES `alternatif` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
