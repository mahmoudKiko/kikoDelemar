-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 11, 2025 at 02:04 AM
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
-- Table structure for table `board_decisions`
--

CREATE TABLE `board_decisions` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `board_decisions`
--

INSERT INTO `board_decisions` (`id`, `title`, `content`, `created_at`) VALUES
(27, 'اجازه', 'اجازه', '2025-06-25 14:34:34'),
(79, 'Why do we use it?', 'It is a long established fact that a reader will be distracted by the readable content of a page when looking at its layout. The point of using Lorem Ipsum is that it has a more-or-less normal distribution of letters, as opposed to using \'Content here, content here\', making it look like readable English. Many desktop publishing packages and web page editors now use Lorem Ipsum as their default model text, and a search for \'lorem ipsum\' will uncover many web sites still in their infancy. Various versions have evolved over the years, sometimes by accident, sometimes on purpose (injected humour and the like).', '2025-07-10 14:13:15'),
(80, '📝 قرار مجلس إدارة', 'شركة دلمار للألمنيوم\n\nرقم القرار: 12/2025\nتاريخ القرار: 10 يوليو 2025\n\nالموضوع: اعتماد الهيكل التنظيمي الجديد لقسم الإنتاج\n\nنص القرار:\n\nاجتمع مجلس إدارة شركة دلمار للألمنيوم بتاريخ 10 يوليو 2025، وتمت مناقشة مقترح الإدارة التنفيذية المتعلق بإعادة هيكلة قسم الإنتاج بهدف رفع كفاءة التشغيل وتحسين جودة المنتج النهائي.\n\nوبعد الاطلاع على تفاصيل المقترح ومداولات أعضاء المجلس، تقرر ما يلي:\n\nاعتماد الهيكل التنظيمي الجديد لقسم الإنتاج كما هو موضح في الملحق رقم (1).\n\nتعيين المهندس/محمود مديرًا عامًا لقسم الإنتاج.\n\nتشكيل لجنة داخلية لمتابعة تنفيذ الهيكل الجديد وتقديم تقرير دوري لمجلس الإدارة.\n\nيبدأ تنفيذ القرار اعتبارًا من 1 سبتمبر 2025.\n\nيُكلف قسم الموارد البشرية بالتنسيق مع الإدارة الفنية لاتخاذ ما يلزم لتنفيذ هذا القرار.\n\nوالله ولي التوفيق،،\n\nرئيس مجلس الإدارة\nالمهندس/محمود\nشركة دلمار للألمنيوم', '2025-07-10 15:01:43'),
(81, 'kkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkk', 'kkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkk', '2025-07-11 02:04:46'),
(82, 'kiko', 'kiko', '2025-07-11 02:11:33'),
(83, 'tesat', 'test', '2025-07-11 02:52:28'),
(84, 'test22222', 'test2', '2025-07-11 02:53:28');

-- --------------------------------------------------------

--
-- Table structure for table `global_notifications`
--

CREATE TABLE `global_notifications` (
  `id` int(11) NOT NULL,
  `message` text NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `global_notifications`
--

INSERT INTO `global_notifications` (`id`, `message`, `created_at`) VALUES
(74, ' تم إضافة قرار جديد: test2', '2025-07-11 02:53:28');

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
(38, 'pending', 'pending', NULL, 'pending', 'inventory', '', NULL, NULL, NULL, 11, 11, '2025-06-20 18:14:04', '2025-06-20 18:14:04'),
(62, 'SL', 'LFD', NULL, 'pending', 'hr', '', NULL, NULL, NULL, 11, 11, '2025-06-29 09:01:12', '2025-06-29 09:01:12'),
(63, 'DS', 'kiko', '', 'completed', 'hr', '', NULL, NULL, NULL, 11, 11, '2025-06-29 09:02:01', '2025-06-30 08:45:24'),
(64, 'DS', '555', '', 'pending', 'hr', '', NULL, 'f00a8432296fab83.xlsx', NULL, 11, 11, '2025-06-29 09:02:11', '2025-06-30 12:21:44'),
(71, 'sa', 'as', NULL, 'pending', 'hr', '', NULL, NULL, NULL, 11, 11, '2025-07-01 10:33:54', '2025-07-01 10:33:54'),
(72, 'sa', 'asda', NULL, 'pending', 'hr', '', NULL, NULL, NULL, 11, 11, '2025-07-01 10:33:57', '2025-07-01 10:33:57'),
(73, 'safas', 'gfdfd', NULL, 'pending', 'hr', '', NULL, NULL, NULL, 11, 11, '2025-07-01 10:34:01', '2025-07-01 10:34:01'),
(74, 'fsd', 'fsd', NULL, 'pending', 'hr', '', NULL, NULL, NULL, 11, 11, '2025-07-01 10:34:04', '2025-07-01 10:34:04'),
(75, 'fd', 'dfsds', NULL, 'pending', 'hr', '', NULL, NULL, NULL, 11, 11, '2025-07-01 10:35:00', '2025-07-01 10:35:00'),
(79, '5', '5', NULL, 'pending', 'kiko', '', NULL, NULL, NULL, 11, 11, '2025-07-06 13:58:46', '2025-07-06 13:58:46'),
(81, 'جطكصس', 'ؤسء', NULL, 'pending', 'accounting', '', '686e346bad71a.jpg', NULL, NULL, 11, 11, '2025-07-09 12:20:43', '2025-07-09 12:20:43'),
(82, 'كك', 'زم', NULL, 'pending', 'accounting', '', '686e35499bc4b.jpg', NULL, NULL, 11, 11, '2025-07-09 12:24:25', '2025-07-09 12:24:25'),
(83, 'ك', 'مز', NULL, 'completed', 'accounting', '', NULL, NULL, NULL, 11, 11, '2025-07-09 12:26:04', '2025-07-09 12:26:04'),
(84, 'ىثص', 'صسكنء', NULL, 'pending', 'accounting', '', NULL, '686e36393850b.xlsx', NULL, 11, 11, '2025-07-09 12:28:25', '2025-07-09 12:28:25'),
(85, 'يبثؤشسؤيء', 'بؤيء', NULL, 'pending', 'accounting', '', NULL, NULL, '686e366a75c14.pdf', 11, 11, '2025-07-09 12:29:14', '2025-07-09 12:29:14'),
(86, 'KIKO', 'KIKO', NULL, 'completed', 'accounting', 'hr', '686e384eaa538.jpg', '686e384eac865.xlsx', '686e384eae488.pdf', 11, 11, '2025-07-09 12:37:18', '2025-07-09 12:37:18'),
(87, 'ldcx', 'ds,x', NULL, 'pending', 'accounting', '', NULL, NULL, NULL, 11, 11, '2025-07-09 12:37:37', '2025-07-09 12:37:37'),
(90, 'س', 'ي', NULL, 'pending', 'accounting', '', NULL, NULL, NULL, 11, 11, '2025-07-09 12:46:18', '2025-07-09 12:46:18'),
(91, 'a', 'd', NULL, 'pending', 'accounting', '', NULL, NULL, NULL, 11, 11, '2025-07-09 12:51:03', '2025-07-09 12:51:03'),
(92, 'sas', 'sax', NULL, 'pending', 'accounting', '', NULL, NULL, NULL, 11, 11, '2025-07-09 12:51:21', '2025-07-09 12:51:21'),
(93, 'wdsx', 'dsc', NULL, 'pending', 'accounting', '', NULL, NULL, NULL, 11, 11, '2025-07-09 12:52:59', '2025-07-09 12:52:59'),
(94, ',,,,ads', 'sa', NULL, 'pending', 'accounting', '', NULL, NULL, NULL, 11, 11, '2025-07-09 12:53:11', '2025-07-09 12:53:11'),
(95, 'حيس', 'س', NULL, 'pending', 'accounting', '', NULL, NULL, NULL, 11, 11, '2025-07-09 12:55:11', '2025-07-09 12:55:11'),
(96, 'نت', 'تن', NULL, 'pending', 'accounting', '', NULL, NULL, NULL, 11, 11, '2025-07-09 12:55:30', '2025-07-09 12:55:30'),
(97, 'منهتةحخكم', 'ضصاتونزظ', NULL, 'pending', 'accounting', '', NULL, NULL, NULL, 11, 11, '2025-07-09 12:55:40', '2025-07-09 12:55:40'),
(98, 'متنتمذ', 'تنمز', NULL, 'pending', 'accounting', '', NULL, NULL, NULL, 11, 11, '2025-07-09 12:56:03', '2025-07-09 12:56:03'),
(99, 'بيزنؤءة', '~ْ\r\nيؤ ', NULL, 'pending', 'accounting', '', NULL, NULL, NULL, 11, 11, '2025-07-09 12:57:02', '2025-07-09 12:57:02'),
(100, 'شسءئ', 'صسيصؤسيء', NULL, 'pending', 'accounting', '', NULL, NULL, NULL, 11, 11, '2025-07-09 12:58:11', '2025-07-09 12:58:11'),
(101, 'تن', 'نمز', NULL, 'pending', 'accounting', '', NULL, NULL, NULL, 11, 11, '2025-07-09 12:58:23', '2025-07-09 12:58:23'),
(103, 'الحسابات الى ال اتش ار', 'الحسابات الى ال اتش ار', NULL, 'completed', 'accounting', 'hr', '686e48f3ab9db.jpg', '686e48f3ae309.xlsx', '686e48f3af542.pdf', 11, 11, '2025-07-09 13:48:19', '2025-07-09 13:48:19'),
(104, 'من التش ار الى الحسابات', 'من التش ار الى الحسابات', '', 'rejected', 'hr', 'accounting', '5a91bd8fcd30184e.jpg', NULL, 'dac9221933165a5b.pdf', 11, 11, '2025-07-09 13:50:30', '2025-07-09 14:48:49');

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
(16, 'adminacc', '$2y$10$Oj7tnN59yP5uCc0lUlZF4.b132lnlcgq8ipbc3zbfKZDgVQp7murC', 'accounting_admin', 'accounting', '2025-06-15 06:59:38'),
(17, 'adminkiko3', '$2y$10$1OeZSncNEQ6SrCC607T2EeW2nuIYWbsVi0FeG7.Oxz6Yjr93LIu2K', 'admin', 'admin', '2025-06-16 07:41:08'),
(18, 'emphr', '$2y$10$rL1SixNe1gIsnU9f8ZZom.5syCDBtTDbqpEJZifJ.MJp1D424HdWC', 'hr', 'hr', '2025-06-16 09:23:02'),
(19, 'kkkk', '$2y$10$EZFj6F6t1RDqdNhB5gO9fu/n0EPMETBoZxAeppZ07c.XwghwXD0OG', 'admin', NULL, '2025-06-17 08:35:04'),
(20, 'adminkiko55', '$2y$10$yDmFS0NqnIRXqSpf5mPNv.cktcUX8JmGejBhedy63eg26bpZsEJqy', 'employee', NULL, '2025-06-18 18:14:57'),
(21, 'adminkiko4', '$2y$10$cdxjh/y5YiXlHVyVUQkbYOg.Es5CDRxTxSlxYU2ds/tAnrzvLVCbm', 'admin', NULL, '2025-06-19 10:12:37'),
(23, 'emp', '$2y$10$YayQRWFK5tD5pGL8JjRptu8Qpzzq5aDuJ9uzYoO9qIfb6oJ/G8L8W', 'employee', NULL, '2025-07-08 06:39:42'),
(24, 'mahmoud@delemar.com', '$2y$10$aLodgURDzMFFX6KP5Cm/fu0/xj/hHh.K9zcUOVkf7KtMMEcRoKt0S', 'hr', 'hr', '2025-07-10 12:34:07');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `board_decisions`
--
ALTER TABLE `board_decisions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `global_notifications`
--
ALTER TABLE `global_notifications`
  ADD PRIMARY KEY (`id`);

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
-- AUTO_INCREMENT for table `board_decisions`
--
ALTER TABLE `board_decisions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=85;

--
-- AUTO_INCREMENT for table `global_notifications`
--
ALTER TABLE `global_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=75;

--
-- AUTO_INCREMENT for table `records`
--
ALTER TABLE `records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=106;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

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
