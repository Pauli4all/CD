-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 27, 2026 at 11:39 AM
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
-- Database: `projects_works`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`, `email`, `full_name`, `created_at`) VALUES
(1, 'admin', '$2y$10$igY3O8RglosVrBjbF64V5OT3dScBypAzE.SxOCaF/z3/5xeT6q4Xe', 'admin@example.com', 'System Administrator', '2026-01-12 17:10:20');

-- --------------------------------------------------------

--
-- Table structure for table `lgas`
--

CREATE TABLE `lgas` (
  `id` int(11) NOT NULL,
  `state_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lgas`
--

INSERT INTO `lgas` (`id`, `state_id`, `name`, `created_at`) VALUES
(1, 1, 'Etsako West', '2026-01-12 17:10:20'),
(2, 1, 'Etsako East', '2026-01-12 17:10:20'),
(3, 1, 'Esan West', '2026-01-12 17:10:20'),
(4, 2, 'Ikeja', '2026-01-12 17:10:20'),
(5, 2, 'Lagos Island', '2026-01-12 17:10:20'),
(6, 3, 'Abuja Municipal', '2026-01-12 17:10:20'),
(7, 1, 'Akoko-Edo', '2026-01-16 05:52:35'),
(8, 1, 'Egor', '2026-01-16 05:52:35'),
(9, 1, 'Esan Central', '2026-01-16 05:52:35'),
(10, 1, 'Esan North-East', '2026-01-16 05:52:35'),
(11, 1, 'Esan South-East', '2026-01-16 05:52:35'),
(13, 1, 'Etsako Central', '2026-01-16 05:52:35'),
(16, 1, 'Igueben', '2026-01-16 05:52:35'),
(17, 1, 'Ikpoba-Okha', '2026-01-16 05:52:35'),
(18, 1, 'Oredo', '2026-01-16 05:52:35'),
(19, 1, 'Orhionmwon', '2026-01-16 05:52:35'),
(20, 1, 'Ovia North-East', '2026-01-16 05:52:35'),
(21, 1, 'Ovia South-West', '2026-01-16 05:52:35'),
(22, 1, 'Owan East', '2026-01-16 05:52:35'),
(23, 1, 'Owan West', '2026-01-16 05:52:35'),
(24, 1, 'Uhunmwonde', '2026-01-16 05:52:35');

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

CREATE TABLE `projects` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `state_id` int(11) NOT NULL,
  `lga_id` int(11) NOT NULL,
  `address` text DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `location_type` varchar(50) DEFAULT NULL,
  `contractor` varchar(255) DEFAULT NULL,
  `budget` decimal(15,2) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `expected_completion` date DEFAULT NULL,
  `status` enum('ongoing','completed','pending') DEFAULT 'pending',
  `progress` int(11) DEFAULT 0,
  `image_url` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `projects`
--

INSERT INTO `projects` (`id`, `title`, `description`, `state_id`, `lga_id`, `address`, `latitude`, `longitude`, `location_type`, `contractor`, `budget`, `start_date`, `expected_completion`, `status`, `progress`, `image_url`, `created_at`, `updated_at`) VALUES
(1, 'Auchi Modern Market', 'Construction of a modern market with 500 shops and parking facilities', 1, 1, 'Auchi', 7.06756000, 6.26360000, NULL, 'Raycon Construction Ltd', 0.00, '2023-05-01', '2024-08-01', 'ongoing', 65, 'project_1_1768556966.jpg', '2026-01-12 17:10:20', '2026-01-16 10:11:49'),
(2, 'Auchi Polytechnic Hostel Blocks', 'Construction of 4 new hostel blocks for students', 1, 1, 'Auchi', NULL, NULL, NULL, 'Benjaminex Nigeria Ltd', 180000000.00, '2023-03-01', '2024-02-01', 'ongoing', 45, NULL, '2026-01-12 17:10:20', '2026-01-13 09:01:46'),
(3, 'Etsako West Council Secretariat', 'New administrative building for local government operations', 1, 1, 'Auchi', NULL, NULL, NULL, 'State Govt Contractors', 350000000.00, '2022-11-01', '2023-12-01', 'completed', 100, NULL, '2026-01-12 17:10:20', '2026-01-13 09:01:50'),
(4, 'Security House', 'Security-Based House donated by Iyekhei Dynamic Youth Association in honor of Late Engr.  Aruna Momoh', 1, 1, 'Efua/Izobo Junction Auchi', 7.03938800, 6.26440000, NULL, 'Iyekhei Dynamic Youth Association', 0.00, '2022-11-13', '2023-04-23', 'completed', 100, 'project_4_1768544038.jpg', '2026-01-13 14:27:41', '2026-01-16 10:22:16'),
(5, 'Auchi Polytechnic Hostel Blocks', 'Construction of 4 new hostel blocks for students', 1, 1, 'Auchi', NULL, NULL, NULL, 'Benjaminex Nigeria Ltd', 180000000.00, '2023-03-01', '2024-02-01', 'ongoing', 45, NULL, '2026-01-12 17:10:20', '2026-01-13 09:01:46'),
(6, 'Auchi Polytechnic Hostel Blocks', 'Construction of 4 new hostel blocks for students', 1, 1, 'Auchi', NULL, NULL, NULL, 'Benjaminex Nigeria Ltd', 180000000.00, '2023-03-01', '2024-02-01', 'ongoing', 45, NULL, '2026-01-12 17:10:20', '2026-01-13 09:01:46'),
(7, 'Auchi Modern Market', 'Construction of a modern market with 500 shops and parking facilities', 1, 1, 'Auchi', NULL, NULL, NULL, 'Raycon Construction Ltd', 50000000.00, '2023-05-01', '2024-08-01', 'ongoing', 65, NULL, '2026-01-12 17:10:20', '2026-01-13 09:01:30');

-- --------------------------------------------------------

--
-- Table structure for table `states`
--

CREATE TABLE `states` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `states`
--

INSERT INTO `states` (`id`, `name`, `created_at`) VALUES
(1, 'Edo', '2026-01-12 17:10:20'),
(2, 'Lagos', '2026-01-12 17:10:20'),
(3, 'Abuja', '2026-01-12 17:10:20');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `lgas`
--
ALTER TABLE `lgas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `state_id` (`state_id`);

--
-- Indexes for table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`id`),
  ADD KEY `state_id` (`state_id`),
  ADD KEY `lga_id` (`lga_id`);

--
-- Indexes for table `states`
--
ALTER TABLE `states`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `lgas`
--
ALTER TABLE `lgas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `projects`
--
ALTER TABLE `projects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `states`
--
ALTER TABLE `states`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `lgas`
--
ALTER TABLE `lgas`
  ADD CONSTRAINT `lgas_ibfk_1` FOREIGN KEY (`state_id`) REFERENCES `states` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `projects`
--
ALTER TABLE `projects`
  ADD CONSTRAINT `projects_ibfk_1` FOREIGN KEY (`state_id`) REFERENCES `states` (`id`),
  ADD CONSTRAINT `projects_ibfk_2` FOREIGN KEY (`lga_id`) REFERENCES `lgas` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
