-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Apr 05, 2026 at 05:56 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ecotrade_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `archived_waste_items`
--

CREATE TABLE `archived_waste_items` (
  `id` int(11) NOT NULL,
  `original_item_id` int(11) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `category` varchar(255) NOT NULL,
  `price_per_kg` decimal(10,2) NOT NULL,
  `archived_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `junk_shops`
--

CREATE TABLE `junk_shops` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `address` varchar(255) NOT NULL,
  `phone` varchar(80) NOT NULL,
  `hours` varchar(120) NOT NULL,
  `status` varchar(80) NOT NULL DEFAULT 'Open',
  `lat` decimal(10,7) NOT NULL,
  `lng` decimal(10,7) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `junk_shops`
--

INSERT INTO `junk_shops` (`id`, `name`, `address`, `phone`, `hours`, `status`, `lat`, `lng`, `created_at`) VALUES
(1, 'arjiel', 'davao', '0907', '9-00:10:00PM', 'open', 7.0794000, 125.5450000, '2026-04-04 14:24:32');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `fullname`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'System Admin', 'admin@ecotrade.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '2026-04-02 04:21:26'),
(2, 'John Doe', 'user@ecotrade.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', '2026-04-02 04:21:26'),
(3, 'TestUser', 'test@gmail.com', '$2y$10$B8gg26LiQUoJigNWXvv6LOslv.OK/c4dN3yF70MDInBa/abZoCITC', 'user', '2026-04-02 05:48:36'),
(4, 'test admin', 'testadmin@gmail.com', '$2y$10$dyy38Ce19WLAKPWr/l34fecoLD9dWWp4QaxT8uagunUu0wzNWcp6e', 'admin', '2026-04-02 05:49:16');

-- --------------------------------------------------------

--
-- Table structure for table `waste_items`
--

CREATE TABLE `waste_items` (
  `id` int(11) NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `category` varchar(50) NOT NULL,
  `price_per_kg` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `waste_items`
--

INSERT INTO `waste_items` (`id`, `item_name`, `category`, `price_per_kg`, `created_at`) VALUES
(1, 'Plastic Bottles (PET)', 'Plastic', 12.00, '2026-04-02 03:56:37'),
(2, 'Corrugated Cardboard', 'Paper', 5.50, '2026-04-02 03:56:37'),
(5, 'CARDBOARD', 'PAPER', 1.00, '2026-04-02 14:58:28'),
(7, 'cardboard', 'paper', 1.00, '2026-04-03 04:30:37'),
(9, 'Metal', 'Metal', 5.00, '2026-04-03 04:34:00'),
(10, 'Plastic', 'Plastic', 5.00, '2026-04-04 14:14:21');

-- --------------------------------------------------------

--
-- Table structure for table `waste_transactions`
--

CREATE TABLE `waste_transactions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `user_name` varchar(255) NOT NULL,
  `junk_shop_id` int(11) DEFAULT NULL,
  `junk_shop_name` varchar(255) NOT NULL,
  `item_id` int(11) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `category` varchar(255) NOT NULL,
  `price_per_kg` decimal(10,2) NOT NULL,
  `quantity_kg` decimal(10,2) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` varchar(80) NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `waste_transactions`
--

INSERT INTO `waste_transactions` (`id`, `user_id`, `user_name`, `junk_shop_id`, `junk_shop_name`, `item_id`, `item_name`, `category`, `price_per_kg`, `quantity_kg`, `total_amount`, `status`, `created_at`) VALUES
(1, 3, 'TestUser', 1, 'arjiel', 9, 'Metal', 'Metal', 5.00, 1.00, 5.00, 'Accepted', '2026-04-04 14:38:28'),
(2, 3, 'TestUser', 1, 'arjiel', 9, 'Metal', 'Metal', 5.00, 1.00, 5.00, 'Rejected', '2026-04-04 14:46:18');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `archived_waste_items`
--
ALTER TABLE `archived_waste_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `junk_shops`
--
ALTER TABLE `junk_shops`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `waste_items`
--
ALTER TABLE `waste_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `waste_transactions`
--
ALTER TABLE `waste_transactions`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `archived_waste_items`
--
ALTER TABLE `archived_waste_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `junk_shops`
--
ALTER TABLE `junk_shops`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `waste_items`
--
ALTER TABLE `waste_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `waste_transactions`
--
ALTER TABLE `waste_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
