-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 15, 2025 at 09:26 AM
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
-- Database: `aluminum_erp`
--

-- --------------------------------------------------------

--
-- Table structure for table `records`
--

CREATE TABLE `records` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `section` varchar(100) NOT NULL,
  `target_section` varchar(100) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `excel_file` varchar(255) DEFAULT NULL,
  `pdf_file` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `records`
--

INSERT INTO `records` (`id`, `title`, `description`, `comment`, `status`, `section`, `target_section`, `image`, `excel_file`, `pdf_file`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 'from production to 2', 'from production to2', 'edit', 'مرفوض', 'production', 'sales', '684e62b539cdf.jpg', '684e62b53a9ed.xlsx', '684e62b53b490.pdf', 11, 15, '2025-06-15 09:05:41', '2025-06-15 10:20:22');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(50) NOT NULL,
  `section` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `section`, `created_at`) VALUES
(9, 'adminkiko74', '$2y$10$kgfKI.cTdkepUPKG/M.sSekDO9z1sw.G7Jz9irlBpJrpWV4v2E1GG', 'admin', 'admin', '2025-06-14 20:06:00'),
(10, 'adminhr', '$2y$10$Kx2PErTiwxQvLNl8ORM84u8t8qdSC3aFFjxnMVtwPwr8rG0T1JxcW', 'hr_admin', 'hr', '2025-06-14 20:07:21'),
(11, 'adminkiko', '$2y$10$MW7G0fakd/asyNrd4xhYauEkNCnaLhFQwzUSPW8aZE0DlEmGr4ojG', 'admin', NULL, '2025-06-14 20:08:40'),
(12, 'adminpro', '$2y$10$YPgpWNdLO1tko0hiBSpkueCjQmP6d01Yfjg7uEMrVUcAUvnqGrrdi', 'production_admin', 'production', '2025-06-15 06:07:15'),
(13, 'admininv', '$2y$10$JmPngrXR3/.gpeiFqlayRudN/rCEafDKbxpCPMbPXpGUYK3lcTam.', 'inventory_admin', 'inventory', '2025-06-15 06:57:40'),
(14, 'admininta', '$2y$10$ub8TmCVKYJ0f3i6v/54zcOBHpJewdlay4vMdL34LtToSdadWXes82', 'purchases_admin', 'purchases', '2025-06-15 06:58:31'),
(15, 'adminsale', '$2y$10$7mKY1ObxBHN1G307fU17QuOINlUWvup9xZIPjfYL44MpLBNO9re6C', 'sales_admin', 'sales', '2025-06-15 06:59:23'),
(16, 'adminacc', '$2y$10$Oj7tnN59yP5uCc0lUlZF4.b132lnlcgq8ipbc3zbfKZDgVQp7murC', 'accounting_admin', 'accounting', '2025-06-15 06:59:38');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `records`
--
ALTER TABLE `records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `records`
--
ALTER TABLE `records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `records`
--
ALTER TABLE `records`
  ADD CONSTRAINT `records_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `records_ibfk_2` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
