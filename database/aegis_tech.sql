-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 27, 2026 at 01:23 AM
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
-- Database: `aegis_tech`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`, `description`, `status`, `created_at`) VALUES
(1, 'Gaming PC', 'High-performance desktop computers for gaming', 'active', '2026-11-07 01:21:58'),
(2, 'Office PC', 'Computers for office and everyday productivity', 'active', '2026-11-07 01:21:58'),
(3, 'Mini PC', 'Compact desktop computers', 'active', '2026-11-07 01:21:58'),
(4, 'All-in-One', 'Computers with integrated displays', 'active', '2026-11-07 01:21:58'),
(5, 'Work Laptop', 'Laptops for work and productivity', 'active', '2026-11-07 01:21:58'),
(6, 'Creator Laptop', 'Laptops for creative workloads', 'active', '2026-11-07 01:21:58'),
(7, 'A corp', 'head', 'active', '2026-11-10 03:56:44'),
(8, 'CPU', 'Computer processors', 'active', '2026-11-13 01:41:59'),
(9, 'GPU', 'Graphics cards and GPUs', 'active', '2026-11-13 01:42:10'),
(10, 'RAM', 'Computer memory modules', 'active', '2026-11-13 01:42:23'),
(11, 'Motherboard', 'Motherboards for desktop computers', 'active', '2026-11-13 01:42:31'),
(12, 'Storage', 'SSDs and hard drives', 'active', '2026-11-13 01:42:39'),
(13, 'Power Supply', 'Computer power supply units', 'active', '2026-11-13 01:42:52'),
(14, 'Monitor', 'Computer monitors and displays', 'active', '2026-11-13 01:43:03'),
(15, 'Keyboard', 'Wired and wireless keyboards', 'active', '2026-11-13 01:43:12'),
(16, 'Mouse', 'Computer mice and pointing devices', 'active', '2026-11-13 01:43:18'),
(17, 'Headset', 'Gaming and computer headsets', 'active', '2026-11-13 01:43:26'),
(18, 'Webcam', 'Webcams and video cameras', 'active', '2026-11-13 01:43:33');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `shipping_address` text NOT NULL,
  `total_amount` decimal(15,0) NOT NULL DEFAULT 0,
  `payment_method` varchar(50) NOT NULL DEFAULT 'Cash on Delivery',
  `order_status` enum('pending','processing','completed','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `item_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(150) NOT NULL,
  `unit_price` decimal(15,0) NOT NULL,
  `quantity` int(11) NOT NULL,
  `subtotal` decimal(15,0) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `product_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `sku` varchar(50) DEFAULT NULL,
  `product_name` varchar(150) NOT NULL,
  `brand` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `price` decimal(15,0) NOT NULL,
  `original_price` decimal(15,0) DEFAULT NULL,
  `stock_quantity` int(11) NOT NULL DEFAULT 0,
  `warranty` varchar(100) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive','deleted') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`product_id`, `category_id`, `sku`, `product_name`, `brand`, `description`, `price`, `original_price`, `stock_quantity`, `warranty`, `image`, `status`, `created_at`, `updated_at`) VALUES
(1, 7, 'AEG-Game-01', 'zena the cat', 'head', 'it a cat kinda', 999999, 2000000, 1, '1 year', 'assets/images/products/819de58f9fda312846046a2148177eeb.png', 'active', '2026-11-07 01:28:57', '2026-11-16 07:46:55'),
(2, 6, 'AAA', 'claw', 'asus', 'the claw he here because zena is here', 1000, 10000, 20, '1 year', 'assets/images/products/c53561ddad1d9851dbcc26245d771abc.png', 'deleted', '2026-11-08 01:51:46', '2026-11-08 02:02:07'),
(3, 1, 'AEG-GPC-001', 'Aegis Phantom Gaming PC', 'Aegis Tech', 'A high-performance gaming desktop designed for demanding games, streaming, and multitasking. Powered by an AMD Ryzen 7 processor and NVIDIA GeForce RTX graphics, featuring 32GB DDR5 memory, fast NVMe storage, and an RGB gaming case for an immersive gaming experience.', 38990000, 42990000, 5, '', 'assets/images/products/057c4762c48e0b85b758e15a1b65ff00.png', 'active', '2026-11-16 00:27:00', '2026-11-16 00:27:00'),
(4, 2, 'AEG-OFC-001', 'Dell OptiPlex Desktop', 'Dell', 'Reliable desktop computer designed for office work and everyday productivity.', 15990000, 17990000, 8, '1 year', 'assets/images/products/ac0f7116229d82b7f49e79ee25c8136b.png', 'active', '2026-11-16 00:59:15', '2026-11-16 00:59:15'),
(5, 3, 'AEG-MPC-001', 'Beelink SER8', 'Beelink', 'High-performance gaming desktop with RGB lighting for gaming and multitasking.', 18990000, 20990000, 6, '24 months', 'assets/images/products/dad1c97fc4a7eecfd38b186aa91d6cbd.png', 'active', '2026-11-16 01:02:16', '2026-11-16 01:02:16'),
(6, 8, 'AEG-CPU-001', 'AMD Ryzen 5 7600', 'AMD', 'Powerful AMD processor suitable for gaming and everyday computing.', 5490000, 5990000, 10, '', 'assets/images/products/63ee20e0b40d23de758a93ec7d5a0f68.png', 'active', '2026-11-16 01:03:42', '2026-11-16 01:03:42'),
(7, 11, 'AEG-MB-001', 'MSI MAG B650 Tomahawk', 'MSI', 'Reliable motherboard designed for AMD Ryzen desktop processors.', 5290000, 5790000, 6, '1 year', 'assets/images/products/152ebf79782347dd26dfbaebf9606a60.png', 'active', '2026-11-16 01:04:56', '2026-11-16 01:04:56');

-- --------------------------------------------------------

--
-- Table structure for table `product_specs`
--

CREATE TABLE `product_specs` (
  `spec_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `spec_name` varchar(100) NOT NULL,
  `spec_value` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_specs`
--

INSERT INTO `product_specs` (`spec_id`, `product_id`, `spec_name`, `spec_value`) VALUES
(1, 3, 'CPU', 'AMD Ryzen 7 7800X3D'),
(2, 4, 'CPU', 'Intel Core i5'),
(3, 5, 'RAM', '32GB DDR5');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `profile_image`, `role`, `status`, `created_at`, `updated_at`) VALUES
(1, 'hello 2', 'hieutm02409@gmail.com', '$2y$10$ldeR05VRRPTwvh9r3siqxu4JbQji0ZP65luvEEeihW/AOiFG6iMdS', 'uploads/profiles/user_1_ece30cc64c65d917.webp', 'user', 'active', '2026-11-04 08:23:23', '2026-11-06 00:14:15'),
(10, 'admin', 'admin@aegistech.com', '$2y$10$hhXSoF.akYcjpX0qke7hquGvTE9yS.TW8J9fl1jJof6/YJB22aaaG', NULL, 'admin', 'active', '2026-11-04 08:49:49', '2026-11-04 08:58:44'),
(11, 'guest', 'guest@aegistech.com', '$2y$10$IYOkRdRGXWlDY65Ta8Gi.Oeh4pzzu3WFdXAgCyDbz2ekL1SW39iM.', NULL, 'user', 'active', '2026-11-04 08:49:49', '2026-11-04 08:58:44'),
(12, 'deal', 'dada@gmail.com', '$2y$10$XYgjQTY0Fg3ohFZoMGwTG.kDx8iSCaumIu/fyX1dnvLgkI11iNELm', 'uploads/profiles/user_12_cd6af12b3e04da2f.jpg', 'user', 'active', '2026-11-22 14:35:51', '2026-11-22 14:38:12');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `fk_orders_user` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`item_id`),
  ADD KEY `fk_order_items_order` (`order_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD UNIQUE KEY `sku` (`sku`),
  ADD KEY `fk_products_category` (`category_id`);

--
-- Indexes for table `product_specs`
--
ALTER TABLE `product_specs`
  ADD PRIMARY KEY (`spec_id`),
  ADD KEY `fk_specs_product` (`product_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `product_specs`
--
ALTER TABLE `product_specs`
  MODIFY `spec_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON UPDATE CASCADE;

--
-- Constraints for table `product_specs`
--
ALTER TABLE `product_specs`
  ADD CONSTRAINT `fk_specs_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
